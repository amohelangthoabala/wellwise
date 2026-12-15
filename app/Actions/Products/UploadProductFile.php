<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stores a new version of an e-book on the private disk. Earlier versions are kept
 * but no longer served, so a corrected file reaches everyone's next download.
 */
class UploadProductFile
{
    /** @throws ValidationException */
    public function handle(Product $product, UploadedFile $file): ProductFile
    {
        if (! $product->is_digital) {
            throw ValidationException::withMessages(['file' => 'Only e-books have a downloadable file.']);
        }

        $path = $file->store("ebooks/{$product->slug}", 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'The file could not be saved. Please try again.']);
        }

        return DB::transaction(function () use ($product, $file, $path) {
            $version = (int) $product->files()->lockForUpdate()->max('version') + 1;
            $product->files()->update(['is_current' => false]);

            return $product->files()->create([
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'version' => $version,
                'is_current' => true,
            ]);
        });
    }
}
