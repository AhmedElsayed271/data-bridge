@extends('layouts.admin')

@section('title', trans('admin.Products'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Products') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Products') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        @php $baseFilterParams = request()->only(['merchant_id', 'category_id', 'status', 'exported', 'search']); @endphp
        <div class="mb-3">
            <a href="{{ route('dashboard.products.index', array_merge($baseFilterParams, ['completion' => 'all'])) }}" class="btn btn-sm {{ ($completionFilter ?? 'all') === 'all' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.All products') }} ({{ $completionCounts['all'] }})</a>
            <a href="{{ route('dashboard.products.index', array_merge($baseFilterParams, ['completion' => 'needs'])) }}" class="btn btn-sm {{ ($completionFilter ?? 'all') === 'needs' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.Needs data') }} ({{ $completionCounts['needs'] }})</a>
            <a href="{{ route('dashboard.products.index', array_merge($baseFilterParams, ['completion' => 'complete'])) }}" class="btn btn-sm {{ ($completionFilter ?? 'all') === 'complete' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.Complete') }} ({{ $completionCounts['complete'] }})</a>
        </div>

        @if ($products->isNotEmpty())
            <div class="row">
                @foreach ($products as $product)
                    <div class="col-lg-3 col-md-6 col-12">
                        <div class="product-card">
                            <a href="{{ route('dashboard.products.preview', $product->id) }}">
                                @if ($product->primaryImage())
                                    <img src="{{ $product->primaryImage()->url }}" class="product-card-img" alt="{{ $product->name }}">
                                @else
                                    <div class="product-card-placeholder"><i class="fas fa-image"></i></div>
                                @endif
                            </a>
                            <div class="product-card-body">
                                <div>
                                    @if ($product->isActive())
                                        <span class="badge badge-success">{{ trans('admin.Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ trans('admin.Inactive') }}</span>
                                    @endif
                                    <span class="badge badge-primary">{{ $product->category?->name ?: '—' }}</span>
                                    <span class="qty-badge {{ $product->quantity > 5 ? 'qty-available' : ($product->quantity > 0 ? 'qty-low' : 'qty-out') }}">{{ $product->quantity }} {{ $product->quantity > 5 ? trans('admin.Available') : ($product->quantity > 0 ? trans('admin.Low stock') : trans('admin.Out of stock')) }}</span>
                                </div>
                                <h4 class="product-card-name">
                                    <a href="{{ route('dashboard.products.preview', $product->id) }}">{{ $product->name ?: trans('admin.Product') }}</a>
                                </h4>
                                <div class="product-card-meta">
                                    <i class="fas fa-store"></i> {{ $product->merchant?->name ?: '—' }}
                                    &nbsp;·&nbsp; <i class="fas fa-images"></i> {{ $product->images->count() }} {{ trans('admin.Images') }}
                                </div>
                                <p class="product-card-desc">{{ $product->description ? \Illuminate\Support\Str::limit($product->description, 90) : '—' }}</p>
                                <x-product-completion :product="$product" />
                            </div>
                            <div class="product-card-footer">
                                <span class="product-card-price">{{ $product->price ?? '—' }}</span>
                                <span>
                                    <a href="{{ route('dashboard.products.preview', $product->id) }}" class="btn btn-default btn-sm"><i class="fas fa-eye"></i></a>
                                    @if (auth('user')->user()->has_permission('update-products'))
                                        <a href="{{ route('dashboard.products.edit', $product->id) }}" class="btn btn-primary btn-sm"><i class="fas fa-pen"></i></a>
                                    @endif
                                    @if (auth('user')->user()->has_permission('delete-products'))
                                        <a href="#" class="btn btn-danger btn-sm delete-popup" data-toggle="modal" data-target="#modal-default" data-url="{{ route('dashboard.products.destroy', $product->id) }}"><i class="fas fa-trash"></i></a>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if (auth('user')->user()->has_permission('read-products'))
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>{{ trans('admin.Merchant') }}</label>
                                <select class="form-control" id="export-merchant">
                                    <option value="">{{ trans('admin.All merchants') }}</option>
                                    @foreach ($merchants as $merchant)
                                        <option value="{{ $merchant->id }}" {{ (string) request('merchant_id') === (string) $merchant->id ? 'selected' : '' }}>{{ $merchant->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>{{ trans('admin.Category') }}</label>
                                <select class="form-control" id="export-category">
                                    <option value="">{{ trans('admin.All categories') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>{{ trans('admin.Status') }}</label>
                                <select class="form-control" id="export-status">
                                    <option value="">{{ trans('admin.All statuses') }}</option>
                                    <option value="1" {{ (string) request('status') === '1' ? 'selected' : '' }}>{{ trans('admin.Active') }}</option>
                                    <option value="0" {{ (string) request('status') === '0' ? 'selected' : '' }}>{{ trans('admin.Inactive') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>{{ trans('admin.Exported') }}</label>
                                <select class="form-control" id="export-exported-state">
                                    <option value="">{{ trans('admin.All statuses') }}</option>
                                    <option value="pending" {{ request('exported') === 'pending' ? 'selected' : '' }}>{{ trans('admin.Not exported yet') }}</option>
                                    <option value="exported" {{ request('exported') === 'exported' ? 'selected' : '' }}>{{ trans('admin.Exported') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label>{{ trans('admin.search') }}</label>
                                <input type="text" class="form-control" id="export-search" value="{{ request('search') }}" placeholder="{{ trans('admin.search') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-success w-100" id="export-products">
                                <i class="fas fa-file-excel"></i> {{ trans('admin.Export to Excel') }}
                            </button>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-2">
                            <button type="button" class="btn btn-primary w-100" id="apply-filters">{{ trans('admin.Apply') }}</button>
                        </div>
                        <div class="col-md-2">
                            <a href="{{ route('dashboard.products.index') }}" class="btn btn-default w-100">{{ trans('admin.Reset') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
          <div class="card-header">
            @if (auth('user')->user()->has_permission('create-products'))
              <a href="{{route('dashboard.products.create')}}" type="button" class="btn btn-info">{{ trans('admin.Add') }}</a>
            @else
              <a href="#" type="button" class="btn btn-info disabled">{{ trans('admin.Add') }}</a>
            @endif
          </div>
          <!-- /.card-header -->
          <div class="card-body">
            <table id="example1" class="table table-bordered table-striped responsive">
              <thead>
              <tr>
                <th>#</th>
                <th>{{ trans('admin.Name') }}</th>
                <th>{{ trans('admin.Images') }}</th>
                <th>{{ trans('admin.Merchant') }}</th>
                <th>{{ trans('admin.Category') }}</th>
                <th>{{ trans('admin.Price') }}</th>
                <th>{{ trans('admin.Quantity') }}</th>
                <th>{{ trans('admin.Completion') }}</th>
                <th>{{ trans('admin.Status') }}</th>
                <th>{{ trans('admin.Actions') }}</th>
              </tr>
              </thead>
              <tbody>
                  @foreach ($products as $product)
                      <tr>
                          <td>{{$product->id}}</td>
                          <td>{{$product->name ?: '—'}}</td>
                          <td>
                            @if ($product->primaryImage())
                              <a href="{{ route('dashboard.products.preview', $product->id) }}">
                                <img src="{{ $product->primaryImage()->url }}" class="product-list-thumb" alt="">
                              </a>
                            @else
                              <span class="text-muted">—</span>
                            @endif
                          </td>
                          <td>{{$product->merchant?->name ?: '—'}}</td>
                          <td>{{$product->category?->name ?: '—'}}</td>
                          <td>{{$product->price ?? '—'}}</td>
                          <td><span class="qty-badge {{ $product->quantity > 5 ? 'qty-available' : ($product->quantity > 0 ? 'qty-low' : 'qty-out') }}">{{ $product->quantity }} {{ $product->quantity > 5 ? trans('admin.Available') : ($product->quantity > 0 ? trans('admin.Low stock') : trans('admin.Out of stock')) }}</span></td>
                          <td><x-product-completion :product="$product" /></td>
                          <td>
                            @if ($product->isActive())
                              <span class="badge badge-success">{{ trans('admin.Active') }}</span>
                            @else
                              <span class="badge badge-danger">{{ trans('admin.Inactive') }}</span>
                            @endif
                          </td>
                          <td>
                              <div class="dropdown">
                                <button type="button" class="btn btn-icon" data-toggle="dropdown" aria-label="{{ trans('admin.Actions') }}">
                                    <i class="fas fa-ellipsis-vertical"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" role="menu">
                                  @if (auth('user')->user()->has_permission('read-products'))
                                    <a class="dropdown-item" href="{{route('dashboard.products.preview',$product->id)}}"><i class="fas fa-eye"></i> {{ trans('admin.Preview') }}</a>
                                  @endif

                                  @if (auth('user')->user()->has_permission('update-products'))
                                    <a class="dropdown-item" href="{{route('dashboard.products.edit',$product->id)}}"><i class="fas fa-pen"></i> {{ trans('admin.Edit') }}</a>
                                  @endif

                                  @if (auth('user')->user()->has_permission('delete-products'))
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item dropdown-item-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default" data-url="{{route('dashboard.products.destroy', $product->id)}}"><i class="fas fa-trash"></i> {{ trans('admin.Delete') }}</a>
                                  @endif
                                </div>
                              </div>
                          </td>
                      </tr>
                  @endforeach
              </tbody>
            </table>
          </div>
          <!-- /.card-body -->
        </div>
    </section>
    <!-- /.content -->
@endsection

@section('script')
<script src="{{ asset('assets/admin/js/excel-export.js') }}"></script>
<script type="text/javascript">
  $(document).on('click', '#export-products', function() {
      var params = {};
      var merchantId = document.getElementById('export-merchant')?.value;
      var categoryId = document.getElementById('export-category')?.value;
      var status = document.getElementById('export-status')?.value;
      var search = document.getElementById('export-search')?.value.trim();
      if (merchantId) params.merchant_id = merchantId;
      if (categoryId) params.category_id = categoryId;
      if (status !== undefined && status !== '') params.status = status;
      var exportedState = document.getElementById('export-exported-state')?.value;
      if (exportedState) params.exported = exportedState;
      if (search) params.search = search;
      var completion = new URLSearchParams(location.search).get('completion');
      if (completion) params.completion = completion;
      var now = new Date();
      function pad(n) { return String(n).padStart(2, '0'); }
      var filename = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate())
        + ' ' + pad(now.getHours()) + '_' + pad(now.getMinutes()) + '_' + pad(now.getSeconds()) + ' -  Products.xlsx';
      ExcelExportService.export("{{ route('dashboard.products.export') }}", filename, params, 'Worksheet');
  });

  $(document).on('click', '#apply-filters', function() {
      var params = new URLSearchParams(location.search);
      var merchantId = document.getElementById('export-merchant')?.value;
      var categoryId = document.getElementById('export-category')?.value;
      var status = document.getElementById('export-status')?.value;
      var exported = document.getElementById('export-exported-state')?.value;
      var search = document.getElementById('export-search')?.value.trim();
      if (merchantId) params.set('merchant_id', merchantId); else params.delete('merchant_id');
      if (categoryId) params.set('category_id', categoryId); else params.delete('category_id');
      if (status !== undefined && status !== '') params.set('status', status); else params.delete('status');
      if (exported) params.set('exported', exported); else params.delete('exported');
      if (search) params.set('search', search); else params.delete('search');
      location.href = '{{ route('dashboard.products.index') }}' + (params.toString() ? '?' + params.toString() : '');
  });
</script>
@endsection
