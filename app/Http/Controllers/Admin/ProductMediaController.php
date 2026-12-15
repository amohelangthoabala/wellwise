<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\UploadProductFile;
use App\Models\Product;
use App\Models\ProductFile;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Product photos (public) and e-book files (private, only served through download links). */
class ProductMediaController extends AdminController
{
    public function storeImage(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=300,min_height=300'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], ['image.dimensions' => 'Use a photo at least 300 × 300 pixels.']);

        $path = $request->file('image')?->store("products/{$product->slug}", 'public');

        if (! is_string($path)) {
            throw ValidationException::withMessages(['image' => 'The photo could not be saved. Please try again.']);
        }

        $product->images()->create([
            'path' => $path,
            'alt' => $data['alt'] ?? $product->title,
            'sort' => (int) $product->images()->max('sort') + 1,
        ]);

        $this->toast('Photo added.');

        return back();
    }

    public function updateImage(Request $request, ProductImage $image): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'move' => ['nullable', 'in:up,down'],
        ]);

        if (isset($data['move'])) {
            $this->move($image, $data['move']);
        } else {
            $image->update(['alt' => $data['alt'] ?? null]);
            $this->toast('Description saved.');
        }

        return back();
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        Storage::disk('public')->delete($image->path);
        $image->delete();
        $this->toast('Photo removed.');

        return back();
    }

    public function storeFile(Request $request, Product $product, UploadProductFile $upload): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:102400'],
        ], ['file.max' => 'The PDF must be under 100 MB.']);

        $file = $upload->handle($product, $request->file('file'));
        $this->toast("Version {$file->version} uploaded. New download links use this file.");

        return back();
    }

    public function downloadFile(ProductFile $file): StreamedResponse
    {
        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    /** Swaps an image with its neighbour; the first photo is the one the shop shows. */
    private function move(ProductImage $image, string $direction): void
    {
        DB::transaction(function () use ($image, $direction) {
            $images = $image->product->images()->get()->all();
            $index = array_search($image->id, array_map(fn (ProductImage $i) => $i->id, $images), true);
            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! isset($images[$target])) {
                return;
            }

            [$images[$index], $images[$target]] = [$images[$target], $images[$index]];

            foreach ($images as $position => $each) {
                $each->update(['sort' => $position]);
            }
        });
    }
}
