<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\ProductExport;
use App\Notifications\ProductNotification;
use App\Traits\ExportTrait;
use App\Traits\ProductImageUploads;
use App\Traits\ProductImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    use ProductImageUploads, ExportTrait, ProductImport;

    public function __construct()
    {
        $this->middleware('permissionMiddleware:read-products')->only(['index', 'export']);
        $this->middleware('permissionMiddleware:create-products')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:import-products')->only(['import', 'importForm']);
        $this->middleware('permissionMiddleware:update-products')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-products')->only('destroy');
    }

    public function index(Request $request)
    {
        $query = Product::with(['merchant', 'category', 'images', 'translations'])->latest();

        if ($request->filled('merchant_id')) {
            $query->where('merchant_id', $request->merchant_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->input('exported') === 'pending') {
            $query->whereNull('exported_at');
        } elseif ($request->input('exported') === 'exported') {
            $query->whereNotNull('exported_at');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->where('sku', 'like', '%' . $search . '%')
                    ->orWhereHas('translations', function ($query) use ($search) {
                        $query->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $filtered = $query->get();

        $counts = [
            'all' => $filtered->count(),
            'needs' => $filtered->filter(fn ($product) => !$product->isComplete())->count(),
            'complete' => $filtered->filter(fn ($product) => $product->isComplete())->count(),
        ];

        $filter = $request->query('completion', 'all');
        $products = match ($filter) {
            'needs' => $filtered->filter(fn ($product) => !$product->isComplete())->sortBy('created_at')->values(),
            'complete' => $filtered->filter(fn ($product) => $product->isComplete())->values(),
            default => $filtered,
        };

        return view('Dashboard.products.index')->with([
            'products' => $products,
            'completionFilter' => $filter,
            'completionCounts' => $counts,
            'merchants' => Merchant::orderBy('name')->get(),
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['merchant', 'category', 'images'])->findOrFail($id);

        return view('Dashboard.products.show')->with([
            'product' => $product,
        ]);
    }

    public function create()
    {
        return view('Dashboard.products.create')->with([
            'merchants' => Merchant::orderBy('name')->get(),
            'categories' => Category::with('parent')->orderBy('id')->get()
                ->filter(fn ($category) => $category->level() === 1)->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);
        unset($validated['images']);

        try {
            DB::beginTransaction();
            $product = Product::create(array_merge($validated, [
                'sku' => null,
                'category_id' => null,
                'status' => 1,
                'created_by_type' => 'user',
                'created_by_id' => auth('user')->id(),
            ]));
            $this->storeProductImages($product, $request, 'user', auth('user')->id());
            if ($product->merchant_id) {
                $this->notifyMerchant($product, 'product_assigned', trans('admin.New product assigned to you'));
            }
            DB::commit();

            return redirect(route('dashboard.products.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.products.index'))->with('error', 'faild');
        }
    }

    public function edit($id)
    {
        $data = Product::findOrFail($id);

        return view('Dashboard.products.edit')->with([
            'data' => $data,
            'merchants' => Merchant::orderBy('name')->get(),
            'categories' => Category::with('parent')->orderBy('id')->get()
                ->filter(fn ($category) => $category->level() === 1)->values(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $oldSku = $product->sku;
        $oldMerchantId = $product->merchant_id;
        $validated = $this->validateProduct($request, $product->id);
        unset($validated['images']);

        try {
            DB::beginTransaction();
            $product->update($validated);
            $product->update(['sku' => null, 'category_id' => null, 'status' => 1]);
            $this->storeProductImages($product, $request, 'user', auth('user')->id());
            if ($product->merchant_id && (int) $product->merchant_id !== (int) $oldMerchantId) {
                $this->notifyMerchant($product, 'product_assigned', trans('admin.New product assigned to you'));
            } elseif ($product->merchant_id && $request->hasFile('images')) {
                $this->notifyMerchant($product, 'product_updated', trans('admin.Product updated'));
            }
            DB::commit();

            return redirect(route('dashboard.products.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.products.index'))->with('error', 'faild');
        }
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return redirect(route('dashboard.products.index'))->with('success', 'success');
    }

    public function deleteImage($id, $imageId)
    {
        $product = Product::findOrFail($id);
        $this->deleteProductImage($product, $imageId);

        return redirect()->back()->with('success', 'success');
    }

    public function export(Request $request)
    {
        // The export follows the on-page scope: completion=complete exports
        // only fully-required products (Arabic name + Arabic description +
        // price), completion=needs exports only the incomplete ones,
        // completion=all exports everything matching the other filters.
        // Without a completion parameter the historical behaviour
        // (complete only) is preserved.
        $completion = $request->query('completion', 'complete');

        $arabicComplete = function ($query) {
            $query->whereHas('translations', function ($query) {
                    $query->where('locale', 'ar')
                        ->whereNotNull('name')->where('name', '!=', '')
                        ->whereNotNull('description')->where('description', '!=', '');
                })
                ->whereNotNull('price');
        };

        $query = Product::with(['merchant', 'category', 'images', 'translations'])->orderBy('id');

        if ($completion === 'complete') {
            $arabicComplete($query);
        } elseif ($completion === 'needs') {
            $query->where(function ($query) {
                $query->whereNull('price')
                    ->orWhereDoesntHave('translations', function ($query) {
                        $query->where('locale', 'ar')
                            ->whereNotNull('name')->where('name', '!=', '')
                            ->whereNotNull('description')->where('description', '!=', '');
                    });
            });
        }

        if ($request->filled('merchant_id')) {
            $query->where('merchant_id', $request->merchant_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->input('exported') === 'pending') {
            $query->whereNull('exported_at');
        } elseif ($request->input('exported') === 'exported') {
            $query->whereNotNull('exported_at');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->where('sku', 'like', '%' . $search . '%')
                    ->orWhereHas('translations', function ($query) use ($search) {
                        $query->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $exportedIds = (clone $query)->pluck('id');

        ProductExport::create([
            'exported_by' => auth('user')->id(),
            'rows_count' => $exportedIds->count(),
        ]);

        // Only fully complete rows get marked as exported.
        $completeIds = Product::with('translations')->whereIn('id', $exportedIds)->get()
            ->filter(fn ($product) => $product->isComplete())
            ->pluck('id');

        if ($completeIds->isNotEmpty()) {
            Product::whereIn('id', $completeIds)->update(['exported_at' => now()]);
        }

        // Column order, headers and string values mirror the reference
        // 40-column export file (sheet "Worksheet") exactly.
        $columns = [
            'productid' => fn ($row) => (string) $row->id,
            'sku' => fn ($row) => '',
            'name_en' => fn ($row) => '',
            'name_ar' => fn ($row) => (string) ($row->translate('ar')?->name ?? ''),
            'name_chin' => fn ($row) => '',
            'description_en' => fn ($row) => '',
            'description_ar' => fn ($row) => (string) ($row->translate('ar')?->description ?? ''),
            'description_chin' => fn ($row) => '',
            'short_description_en' => fn ($row) => '',
            'short_description_ar' => fn ($row) => '',
            'productavail' => fn ($row) => '',
            'quantity' => fn ($row) => (string) $row->quantity,
            'price' => fn ($row) => $row->price !== null ? number_format((float) $row->price, 2, '.', '') : '',
            'sale_price' => fn ($row) => '0.00',
            'has_sale' => fn ($row) => '0',
            'barcode' => fn ($row) => '',
            'measurement_unit' => fn ($row) => '',
            'minimumproductquant' => fn ($row) => '0',
            'maximumproductquant' => fn ($row) => '30',
            'maximumproductquantityperday' => fn ($row) => '10000',
            'orderedquantity' => fn ($row) => '0',
            'productcashbackvalue' => fn ($row) => '0',
            'productindex' => fn ($row) => '0',
            'deliverydatetext' => fn ($row) => '',
            'quantavailtype' => fn ($row) => 'limit',
            'productshippingfees' => fn ($row) => '',
            'cost_price' => fn ($row) => '',
            'vendorname' => fn ($row) => (string) ($row->merchant?->name ?? ''),
            'vendorphone' => fn ($row) => (string) ($row->merchant?->phone ?? ''),
            'vendorproviderid' => fn ($row) => $row->merchant ? (string) $row->merchant->id : '',
            'productcanrate' => fn ($row) => '',
            'isrequiredsubscription' => fn ($row) => '',
            'is_unify_variants_quantity' => fn ($row) => '',
            'prodaffpercentprofit' => fn ($row) => '',
            'lastquantityadded' => fn ($row) => (string) $row->quantity,
            'tags' => fn ($row) => '',
            'refcollectionid' => fn ($row) => '',
            'collectionname' => fn ($row) => '',
            'MainImageLink' => fn ($row) => (string) ($row->primaryImage()?->url ?? ''),
            'productsitelink' => fn ($row) => '',
        ];

        return $this->exportToJSON($query, $columns);
    }

    public function importForm()
    {
        return view('Dashboard.products.import')->with([
            'merchants' => Merchant::orderBy('name')->get(),
        ]);
    }

    public function import(Request $request)
    {
        $validated = $request->validate([
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'rows' => ['required', 'array', 'max:1000'],
            'rows.*.name_ar' => ['nullable', 'string', 'max:255'],
            'rows.*.description_ar' => ['nullable', 'string'],
            'rows.*.price' => ['nullable'],
            'rows.*.quantity' => ['nullable'],
            'rows.*.images' => ['nullable', 'string'],
        ]);

        $result = $this->importProducts($validated['rows'], 'user', auth('user')->id(), $validated['merchant_id'] ?? null);

        if (!empty($validated['merchant_id']) && !empty($result['product_ids'])) {
            $merchant = Merchant::find($validated['merchant_id']);
            if ($merchant) {
                foreach (Product::with('translations')->whereIn('id', $result['product_ids'])->get() as $product) {
                    $this->notifyMerchant($product, 'product_assigned', trans('admin.New product assigned to you'));
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'created' => $result['created'],
            'updated' => $result['updated'],
            'errors' => $result['errors'],
        ]);
    }

    private function notifyMerchant($product, $type, $title)
    {
        if (!$product->merchant) {
            return;
        }

        $product->loadMissing('translations');
        $product->merchant->notify(new ProductNotification([
            'type' => $type,
            'title' => $title,
            'product_id' => $product->id,
            'product_name' => $product->displayName(),
            'url' => route('merchant.products.preview', $product->id),
        ]));
    }

    private function validateProduct(Request $request, $ignoreId = null)
    {
        $validated = $request->validate([
            'ar.name' => ['nullable', 'string', 'max:255'],
            'ar.description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'merchant_id' => ['nullable', 'integer', 'exists:merchants,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        $validated['en'] = ['name' => null, 'description' => null];

        return $validated;
    }
}
