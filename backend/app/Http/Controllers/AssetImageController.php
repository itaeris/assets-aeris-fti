<?php

namespace App\Http\Controllers;

use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\AssetImage;
use App\Services\MediaStorage;
use Illuminate\Http\Request;

class AssetImageController extends Controller
{
    public function store(Request $request, Asset $asset, MediaStorage $media)
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'Pilih minimal satu gambar.',
            'images.*.image' => 'File harus berupa gambar.',
            'images.*.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $media->storeAssetImages($asset, $data['images']);

        return new AssetResource($asset->fresh()->load(['activities', 'images']));
    }

    public function show(Asset $asset, AssetImage $image, MediaStorage $media)
    {
        abort_unless($image->asset_id === $asset->id, 404);

        return $media->response($image->menu, $image->filename);
    }

    public function update(Request $request, Asset $asset, AssetImage $image)
    {
        abort_unless($image->asset_id === $asset->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ], [
            'name.required' => 'Nama file wajib diisi.',
        ]);

        $image->update(['original_name' => $this->normalizedName($data['name'], $image->original_name)]);

        return new AssetResource($asset->fresh()->load(['activities', 'images']));
    }

    public function destroy(Asset $asset, AssetImage $image, MediaStorage $media)
    {
        abort_unless($image->asset_id === $asset->id, 404);
        $media->deleteAssetImage($image);

        return new AssetResource($asset->fresh()->load(['activities', 'images']));
    }

    private function normalizedName(string $name, string $current): string
    {
        $name = trim($name);
        $extension = pathinfo($current, PATHINFO_EXTENSION);

        if ($extension !== '' && ! str_ends_with(strtolower($name), '.'.strtolower($extension))) {
            $name .= '.'.$extension;
        }

        return $name;
    }
}
