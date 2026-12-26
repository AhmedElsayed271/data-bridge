<?php

namespace App\Traits;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Str;

trait ProductImport
{
    /**
     * @param  array  $rows  Parsed sheet rows with headers:
     *                       name_ar, description_ar, price, quantity, images
     * @param  string  $uploadedByType  'user' (admin) or 'merchant'
     * @param  int  $uploadedById
     * @param  int|null  $merchantId  Forced owner for merchant imports
     * @return array{created: int, updated: int, errors: array}
     */
    protected $importedProductIds = [];

    protected function importProducts(array $rows, $uploadedByType, $uploadedById, $merchantId = null)
    {
        $created = 0;
        $updated = 0;
        $errors = [];
        $this->importedProductIds = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // sheet row (header is row 1)

            $nameAr = trim((string) ($row['name_ar'] ?? ''));
            $descriptionAr = trim((string) ($row['description_ar'] ?? ''));
            $priceRaw = $row['price'] ?? null;
            $quantityRaw = $row['quantity'] ?? null;
            $imagesRaw = (string) ($row['images'] ?? '');

            if ($nameAr === '' && $descriptionAr === '' && ($priceRaw === null || $priceRaw === '') && $imagesRaw === '') {
                continue; // blank row
            }

            $urls = $this->parseImageUrls($imagesRaw);

            if (empty($urls)) {
                $errors[] = ['row' => $rowNumber, 'message' => trans('admin.Images are required for every row')];
                continue;
            }

            $rowErrors = [];

            if ($priceRaw !== null && $priceRaw !== '' && !is_numeric($priceRaw)) {
                $rowErrors[] = trans('admin.Price must be a number');
            }

            if ($quantityRaw !== null && $quantityRaw !== '' && !is_numeric($quantityRaw)) {
                $rowErrors[] = trans('admin.Quantity must be a number');
            }

            if ($rowErrors) {
                $errors[] = ['row' => $rowNumber, 'message' => implode('، ', $rowErrors)];
                if (!is_numeric($priceRaw)) {
                    $priceRaw = null;
                }
                if (!is_numeric($quantityRaw)) {
                    $quantityRaw = null;
                }
            }

            $isNew = false;
            $product = null;

            if ($nameAr !== '') {
                $query = Product::whereHas('translations', function ($q) use ($nameAr) {
                    $q->where('locale', 'ar')->where('name', $nameAr);
                });

                if ($merchantId !== null) {
                    $query->where('merchant_id', $merchantId);
                }

                $product = $query->first();
            }

            if (!$product) {
                $product = new Product();
                $isNew = true;
            }

            if ($isNew) {
                $product->merchant_id = $merchantId;
                $product->status = 1;
                $product->created_by_type = $uploadedByType;
                $product->created_by_id = $uploadedById;
            } elseif ($merchantId !== null) {
                $product->merchant_id = $merchantId;
            }

            $product->forceFill([
                'sku' => $product->sku ?: null,
                'category_id' => null,
                'status' => $product->status ?? 1,
            ]);
            $product->save();

            if ($nameAr !== '' || $descriptionAr !== '') {
                $product->translations()->updateOrCreate(
                    ['locale' => 'ar'],
                    ['name' => $nameAr !== '' ? $nameAr : null, 'description' => $descriptionAr !== '' ? $descriptionAr : null]
                );
            }

            $product->translations()->updateOrCreate(
                ['locale' => 'en'],
                ['name' => null, 'description' => null]
            );

            if ($priceRaw !== null && $priceRaw !== '') {
                $product->forceFill(['price' => (float) $priceRaw])->save();
            }

            if ($quantityRaw !== null && $quantityRaw !== '') {
                $product->forceFill(['quantity' => (int) $quantityRaw])->save();
            }

            if (!empty($urls)) {
                $sortOrder = (int) ($product->images()->max('sort_order') ?? 0);

                foreach ($urls as $url) {
                    if ($product->images()->where('path', $url)->exists()) {
                        continue;
                    }

                    $sortOrder++;
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path' => $url,
                        'original_name' => basename(parse_url($url, PHP_URL_PATH) ?: $url),
                        'sort_order' => $sortOrder,
                        'uploaded_by_type' => $uploadedByType,
                        'uploaded_by_id' => $uploadedById,
                    ]);
                }
            }

            $this->importedProductIds[] = $product->id;

            $isNew ? $created++ : $updated++;
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
            'product_ids' => $this->importedProductIds ?? [],
        ];
    }

    private function parseImageUrls($raw)
    {
        if (trim((string) $raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,;]+/', (string) $raw);

        return collect($parts)
            ->map(fn ($url) => trim($url))
            ->filter(fn ($url) => $url !== '' && Str::startsWith($url, ['http://', 'https://']))
            ->unique()
            ->take(10)
            ->values()
            ->all();
    }
}
