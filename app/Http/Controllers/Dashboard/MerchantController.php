<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MerchantController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissionMiddleware:read-merchants')->only('index');
        $this->middleware('permissionMiddleware:create-merchants')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:update-merchants')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-merchants')->only('destroy');
    }

    public function index()
    {
        $merchants = Merchant::latest()->get();

        return view('Dashboard.merchants.index')->with([
            'merchants' => $merchants,
        ]);
    }

    public function create()
    {
        return view('Dashboard.merchants.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:merchants,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
            'status' => ['required', Rule::in([0, 1])],
        ]);

        try {
            DB::beginTransaction();
            Merchant::create(array_merge($validated, [
                'password' => Hash::make($validated['password']),
                'can_create_products' => $request->boolean('can_create_products'),
                'can_edit_products' => $request->boolean('can_edit_products'),
                'can_delete_products' => $request->boolean('can_delete_products'),
                'can_upload_images' => $request->boolean('can_upload_images'),
                'can_import_products' => $request->boolean('can_import_products'),
            ]));
            DB::commit();

            return redirect(route('dashboard.merchants.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.merchants.index'))->with('error', 'faild');
        }
    }

    public function edit($id)
    {
        $data = Merchant::findOrFail($id);

        return view('Dashboard.merchants.edit')->with([
            'data' => $data,
        ]);
    }

    public function update(Request $request, $id)
    {
        $merchant = Merchant::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('merchants', 'email')->ignore($merchant->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'status' => ['required', Rule::in([0, 1])],
        ]);

        try {
            DB::beginTransaction();
            $payload = array_merge($validated, [
                'can_create_products' => $request->boolean('can_create_products'),
                'can_edit_products' => $request->boolean('can_edit_products'),
                'can_delete_products' => $request->boolean('can_delete_products'),
                'can_upload_images' => $request->boolean('can_upload_images'),
                'can_import_products' => $request->boolean('can_import_products'),
            ]);

            if (!empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            } else {
                unset($payload['password']);
            }

            $merchant->update($payload);
            DB::commit();

            return redirect(route('dashboard.merchants.index'))->with('success', 'success');
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.merchants.index'))->with('error', 'faild');
        }
    }

    public function destroy($id)
    {
        $merchant = Merchant::findOrFail($id);
        $merchant->delete();

        return redirect(route('dashboard.merchants.index'))->with('success', 'success');
    }
}
