<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetImage;
use App\Models\Part;
use App\Models\PartImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaStorage
{
    public function root(): string
    {
        return rtrim((string) config('filesystems.asset_storage'), '/');
    }

    public function menuForAsset(Asset $asset): string
    {
        return $asset->placement === 'stock' ? 'stock-laptop' : 'hardware-asset';
    }

    public function storeAssetImages(Asset $asset, array $files): void
    {
        $menu = $this->menuForAsset($asset);
        $order = (int) $asset->images()->max('sort_order');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->storeFile($file, $menu);
            $asset->images()->create([
                ...$stored,
                'sort_order' => ++$order,
            ]);
        }
    }

    public function storePartImages(Part $part, array $files): void
    {
        $order = (int) $part->images()->max('sort_order');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $stored = $this->storeFile($file, 'part-stock');
            $part->images()->create([
                ...$stored,
                'sort_order' => ++$order,
            ]);
        }
    }

    public function syncAssetMenu(Asset $asset): void
    {
        $menu = $this->menuForAsset($asset);

        foreach ($asset->images as $image) {
            if ($image->menu === $menu) {
                continue;
            }

            $from = $this->path($image->menu, $image->filename);
            $to = $this->path($menu, $image->filename);
            File::ensureDirectoryExists(dirname($to));

            if (File::exists($from)) {
                File::move($from, $to);
            }

            $image->update(['menu' => $menu]);
        }
    }

    public function deleteAssetImage(AssetImage $image): void
    {
        $path = $this->path($image->menu, $image->filename);
        if (File::exists($path)) {
            File::delete($path);
        }

        $image->delete();
    }

    public function deletePartImage(PartImage $image): void
    {
        $path = $this->path($image->menu, $image->filename);
        if (File::exists($path)) {
            File::delete($path);
        }

        $image->delete();
    }

    public function response(string $menu, string $filename): BinaryFileResponse
    {
        $path = $this->path($menu, $filename);
        abort_unless(File::exists($path), 404, 'Gambar tidak ditemukan.');

        return response()->file($path);
    }

    /**
     * @return array{menu: string, filename: string, original_name: string}
     */
    private function storeFile(UploadedFile $file, string $menu): array
    {
        $directory = $this->path($menu);
        File::ensureDirectoryExists($directory);
        abort_unless(is_dir($directory) && is_writable($directory), 500, 'Folder penyimpanan gambar tidak bisa ditulis.');

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $file->move($directory, $filename);
        abort_unless(is_file($directory.'/'.$filename), 500, 'Gambar gagal disimpan ke server.');

        return [
            'menu' => $menu,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
        ];
    }

    private function path(string $menu, ?string $filename = null): string
    {
        $path = $this->root().'/'.$menu;

        return $filename ? $path.'/'.$filename : $path;
    }
}
