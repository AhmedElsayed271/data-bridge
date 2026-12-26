<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductNotification;
use App\Traits\ProductImageUploads;
use App\Traits\ProductImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    use ProductImageUploads, ProductImport;
    public function __construct()
    {
        $this->middleware('auth:merchant');
    }

    private function merchant()
    {
        return auth('merchant')->user();
    }

    public function index(Request $request)
    {
        $allProducts = Product::with(['category', 'images', 'translations'])
            ->where('merchant_id', $this->merchant()->id)
            ->latest()
            ->get();

        $counts = [
            'all' => $allProducts->count(),
            'needs' => $allProducts->filter(fn ($product) => !$product->isComplete())->count(),
            'complete' => $allProducts->filter(fn ($product) => $product->isComplete())->count(),
        ];

        // The merchant lands on what needs attention by default.
        $filter = $request->query('completion', 'needs');

        $products = match ($filter) {
            'needs' => $allProducts->filter(fn ($product) => !$product->isComplete())->sortBy('created_at')->values(),
            'complete' => $allProducts->filter(fn ($product) => $product->isComplete())->values(),
            default => $allProducts,
        };

        return view('Merchant.products.index')->with([
            'products' => $products,
            'completionFilter' => $filter,
            'completionCounts' => $counts,
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['category', 'images', 'merchant'])
            ->where('merchant_id', $this->merchant()->id)
            ->findOrFail($id);

        return view('Merchant.products.show')->with([
            'product' => $product,
        ]);
    }

    public function create()
    {
        abort_unless($this->merchant()->can_create_products, 403);

        return view('Merchant.products.create')->with([
            'categories' => Category::with('parent')->orderBy('id')->get()
                ->filter(fn ($category) => $category->level() === 1)->values(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->merchant()->can_create_products, 403);

        $isDraft = $request->input('action') === 'draft';
        $validated = $this->validateProduct($request, true, null, $isDraft);
        unset($validated['images']);

        try {
            DB::beginTransaction();
            $product = Product::create(array_merge($validated, [
                'merchant_id' => $this->merchant()->id,
                'created_by_type' => 'merchant',
                'created_by_id' => $this->merchant()->id,
            ]));
            if ($this->merchant()->can_upload_images) {
                $this->storeProductImages($product, $request, 'merchant', $this->merchant()->id);
            }
            if (!$isDraft) {
                $this->notifyAdmins($product, 'merchant_created', trans('admin.New product created by merchant'));
            }
            DB::commit();

            return redirect(route('merchant.products.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('merchant.products.index'))->with('error', 'faild');
        }
    }

    public function edit($id)
    {
        abort_unless($this->merchant()->can_edit_products, 403);

        $data = $this->ownProduct($id);

        return view('Merchant.products.edit')->with([
            'data' => $data,
            'categories' => Category::with('parent')->orderBy('id')->get()
                ->filter(fn ($category) => $category->level() === 1)->values(),
        ]);
    }

    public function update(Request $request, $id)
    {
        abort_unless($this->merchant()->can_edit_products, 403);

        $product = $this->ownProduct($id);
        $product->load(['translations', 'images']);
        $wasComplete = $product->isComplete();
        $beforeValues = [
            'price' => $product->price,
            'quantity' => $product->quantity,
            'translations' => $product->translations->mapWithKeys(fn ($t) => [
                $t->locale => ['name' => $t->name, 'description' => $t->description],
            ])->all(),
        ];

        $isDraft = $request->input('action') === 'draft';
        $validated = $this->validateProduct($request, true, $product->id, $isDraft);
        unset($validated['images'], $validated['sku']);

        try {
            DB::beginTransaction();
            $product->update($validated);
            $product->update(['sku' => null, 'category_id' => null, 'status' => 1]);
            $uploadedImages = false;
            if ($this->merchant()->can_upload_images) {
                $uploadedImages = $request->hasFile('images');
                $this->storeProductImages($product, $request, 'merchant', $this->merchant()->id);
            }

            if (!$isDraft) {
                $product->load(['translations', 'images']);
                $isCompleteNow = $product->isComplete();

                if (!$wasComplete && $isCompleteNow) {
                    $this->notifyAdmins($product, 'product_completed', trans('admin.Product completed by merchant'));
                } elseif ($wasComplete && $this->meaningfulChange($beforeValues, $validated, $product, $uploadedImages)) {
                    $this->notifyAdmins($product, 'product_updated', trans('admin.Product updated by merchant'));
                }
            }
            DB::commit();

            return redirect(route('merchant.products.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('merchant.products.index'))->with('error', 'faild');
        }
    }

    public function importForm()
    {
        abort_unless($this->merchant()->can_import_products, 403);

        return view('Merchant.products.import');
    }

    public function import(Request $request)
    {
        abort_unless($this->merchant()->can_import_products, 403);

        $validated = $request->validate([
            'rows' => ['required', 'array', 'max:1000'],
            'rows.*.name_ar' => ['nullable', 'string', 'max:255'],
            'rows.*.description_ar' => ['nullable', 'string'],
            'rows.*.price' => ['nullable'],
            'rows.*.quantity' => ['nullable'],
            'rows.*.images' => ['nullable', 'string'],
        ]);

        $result = $this->importProducts($validated['rows'], 'merchant', $this->merchant()->id, $this->merchant()->id);

        return response()->json([
            'status' => 'success',
            'created' => $result['created'],
            'updated' => $result['updated'],
            'errors' => $result['errors'],
        ]);
    }

    public function destroy($id)
    {
        abort_unless($this->merchant()->can_delete_products, 403);

        $product = $this->ownProduct($id);
        $product->delete();

        return redirect(route('merchant.products.index'))->with('success', 'success');
    }

    public function deleteImage($id, $imageId)
    {
        abort_unless($this->merchant()->can_upload_images, 403);

        $product = $this->ownProduct($id);
        $this->deleteProductImage($product, $imageId);

        return redirect()->back()->with('success', 'success');
    }

    private function meaningfulChange($before, $validated, $product, $uploadedImages)
    {
        if ($uploadedImages) {
            return true;
        }

        foreach (['price', 'quantity'] as $field) {
            if (array_key_exists($field, $validated) && (string) ($validated[$field] ?? '') !== (string) ($before[$field] ?? '')) {
                return true;
            }
        }

        foreach (['en', 'ar'] as $locale) {
            foreach (['name', 'description'] as $field) {
                $newValue = $validated[$locale][$field] ?? null;
                $oldValue = $before['translations'][$locale][$field] ?? null;
                if ((string) ($newValue ?? '') !== (string) ($oldValue ?? '')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function notifyAdmins($product, $type, $title)
    {
        $product->loadMissing('translations');

        foreach (User::all() as $admin) {
            $admin->notify(new ProductNotification([
                'type' => $type,
                'title' => $title,
                'product_id' => $product->id,
                'product_name' => $product->displayName(),
                'url' => route('dashboard.products.preview', $product->id),
            ]));
        }
    }

    private function ownProduct($id)
    {
        return Product::where('merchant_id', $this->merchant()->id)->findOrFail($id);
    }

    private function validateProduct(Request $request, $merchantCompleting, $ignoreId = null, $isDraft = false)
    {
        $required = $merchantCompleting && !$isDraft;

        $rules = [
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'price' => [$required ? 'required' : 'nullable', 'numeric', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'ar.name' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'ar.description' => ['nullable', 'string'],
        ];

        if ($this->merchant()->can_upload_images) {
            $rules['images'] = ['nullable', 'array'];
            $rules['images.*'] = ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'];
        }

        $validated = $request->validate($rules);

        $validated['en'] = ['name' => null, 'description' => null];

        return $validated;
    }
}
