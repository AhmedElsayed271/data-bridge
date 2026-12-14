<?php

namespace App\Traits;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait ProductImageUploads
{
    protected function storeProductImages(Product $product, Request $request, $uploadedByType, $uploadedById)
    {
        $files = $request->file('images', []);

        if (empty($files)) {
            return;
        }

        $sortOrder = (int) ($product->images()->max('sort_order') ?? 0);
        $base = $this->productSkuBase($product);

        foreach ($files as $file) {
            $sortOrder++;
            $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $filename = $base . '-' . $sortOrder . '.' . $extension;
            $path = $file->storeAs('product-images/' . date('Y/m'), $filename, 'public');

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'sort_order' => $sortOrder,
                'uploaded_by_type' => $uploadedByType,
                'uploaded_by_id' => $uploadedById,
            ]);
        }
    }

    protected function renameProductImagesForSku(Product $product)
    {
        $base = $this->productSkuBase($product);

        foreach ($product->images()->orderBy('sort_order')->get() as $index => $image) {
            $extension = strtolower(pathinfo($image->path, PATHINFO_EXTENSION));
            $newPath = dirname($image->path) . '/' . $base . '-' . ($index + 1) . '.' . $extension;

            if ($newPath === $image->path) {
                continue;
            }

            if (Storage::disk('public')->exists($newPath)) {
                Storage::disk('public')->delete($newPath);
            }

            if (Storage::disk('public')->exists($image->path)) {
                Storage::disk('public')->move($image->path, $newPath);
            }

            $image->update(['path' => $newPath]);
        }
    }

    protected function productSkuBase(Product $product)
    {
        $base = preg_replace('/[^A-Za-z0-9-_]+/', '-', trim((string) $product->sku));
        $base = trim($base, '-_');

        return $base !== '' ? $base : 'product-' . $product->id;
    }

    protected function deleteProductImage(Product $product, $imageId)
    {
        $image = $product->images()->where('id', $imageId)->firstOrFail();

        Storage::disk('public')->delete($image->path);
        $image->delete();
    }
}
