<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PartImage;
use App\Services\MediaStorage;
use Illuminate\Http\Request;

class PartImageController extends Controller
{
    public function store(Request $request, Part $part, MediaStorage $media)
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'Pilih minimal satu gambar.',
            'images.*.image' => 'File harus berupa gambar.',
            'images.*.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $media->storePartImages($part, $data['images']);

        return response()->json($this->payload($part->fresh()->load('images')));
    }

    public function show(Part $part, PartImage $image, MediaStorage $media)
    {
        abort_unless($image->part_id === $part->id, 404);

        return $media->response($image->menu, $image->filename);
    }

    public function update(Request $request, Part $part, PartImage $image)
    {
        abort_unless($image->part_id === $part->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ], [
            'name.required' => 'Nama file wajib diisi.',
        ]);

        $name = trim($data['name']);
        $extension = pathinfo($image->original_name, PATHINFO_EXTENSION);
        if ($extension !== '' && ! str_ends_with(strtolower($name), '.'.strtolower($extension))) {
            $name .= '.'.$extension;
        }

        $image->update(['original_name' => $name]);

        return response()->json($this->payload($part->fresh()->load('images')));
    }

    public function destroy(Part $part, PartImage $image, MediaStorage $media)
    {
        abort_unless($image->part_id === $part->id, 404);
        $media->deletePartImage($image);

        return response()->json($this->payload($part->fresh()->load('images')));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Part $part): array
    {
        return [
            ...$part->toArray(),
            'purchase_date' => $part->purchase_date?->toDateString(),
            'images' => $part->images->map(fn (PartImage $image) => [
                'id' => $image->id,
                'name' => $image->original_name,
                'url' => '/parts/'.$part->id.'/images/'.$image->id,
            ])->values(),
        ];
    }
}
