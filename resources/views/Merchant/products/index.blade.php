@extends('layouts.admin')

@section('title', trans('admin.Products'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Products') }}</h1>
            </div>
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item">{{ trans('admin.Home') }} / {{ trans('admin.Products') }}</li>
            </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="mb-3">
            <a href="{{ route('merchant.products.index', ['completion' => 'all']) }}" class="btn btn-sm {{ ($completionFilter ?? 'needs') === 'all' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.All products') }} ({{ $completionCounts['all'] }})</a>
            <a href="{{ route('merchant.products.index', ['completion' => 'needs']) }}" class="btn btn-sm {{ ($completionFilter ?? 'needs') === 'needs' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.Needs data') }} ({{ $completionCounts['needs'] }})</a>
            <a href="{{ route('merchant.products.index', ['completion' => 'complete']) }}" class="btn btn-sm {{ ($completionFilter ?? 'needs') === 'complete' ? 'btn-primary' : 'btn-default' }}">{{ trans('admin.Complete') }} ({{ $completionCounts['complete'] }})</a>
        </div>

    @if ($products->isNotEmpty())
        <div class="row">
            @foreach ($products as $product)
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="product-card">
                        <a href="{{ route('merchant.products.preview', $product->id) }}">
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
                                <a href="{{ route('merchant.products.preview', $product->id) }}">{{ $product->name ?: trans('admin.Product') }}</a>
                            </h4>
                            <div class="product-card-meta">
                                <i class="fas fa-images"></i> {{ $product->images->count() }} {{ trans('admin.Images') }}
                            </div>
                            <p class="product-card-desc">{{ $product->description ? \Illuminate\Support\Str::limit($product->description, 90) : '—' }}</p>
                            <x-product-completion :product="$product" />
                        </div>
                        <div class="product-card-footer">
                            <span class="product-card-price">{{ $product->price ?? '—' }}</span>
                            <span>
                                <a href="{{ route('merchant.products.preview', $product->id) }}" class="btn btn-default btn-sm"><i class="fas fa-eye"></i></a>
                                @if (auth('merchant')->user()->can_edit_products)
                                    @if (!$product->isComplete())
                                        <a href="{{ route('merchant.products.edit', $product->id) }}" class="btn btn-primary btn-sm"><i class="fas fa-pen"></i> {{ trans('admin.Complete data') }}</a>
                                    @else
                                        <a href="{{ route('merchant.products.edit', $product->id) }}" class="btn btn-primary btn-sm"><i class="fas fa-pen"></i></a>
                                    @endif
                                @endif
                                @if (auth('merchant')->user()->can_delete_products)
                                    <a href="#" class="btn btn-danger btn-sm delete-popup" data-toggle="modal" data-target="#modal-default" data-url="{{ route('merchant.products.destroy', $product->id) }}"><i class="fas fa-trash"></i></a>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            @if (auth('merchant')->user()->can_create_products)
                <a href="{{ route('merchant.products.create') }}" class="btn btn-info">
                    <i class="fas fa-plus"></i> {{ trans('admin.Add') }}
                </a>
            @else
                <a href="#" class="btn btn-info disabled">
                    <i class="fas fa-plus"></i> {{ trans('admin.Add') }}
                </a>
            @endif
        </div>
        <div class="card-body">
            <table id="example1" class="table table-bordered table-striped responsive">
                <thead>
                <tr>
                    <th>#</th>
                    <th>{{ trans('admin.Name') }}</th>
                    <th>{{ trans('admin.Images') }}</th>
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
                            <td>{{ $product->id }}</td>
                            <td>{{ $product->name ?: '—' }}</td>
                            <td>
                                @if ($product->primaryImage())
                                    <a href="{{ route('merchant.products.preview', $product->id) }}">
                                        <img src="{{ $product->primaryImage()->url }}" class="product-list-thumb" alt="">
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $product->category?->name ?: '—' }}</td>
                            <td>{{ $product->price ?? '—' }}</td>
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
                                        <a class="dropdown-item" href="{{ route('merchant.products.preview', $product->id) }}"><i class="fas fa-eye"></i> {{ trans('admin.Preview') }}</a>

                                        @if (auth('merchant')->user()->can_edit_products)
                                            <a class="dropdown-item" href="{{ route('merchant.products.edit', $product->id) }}"><i class="fas fa-pen"></i> {{ trans('admin.Edit') }}</a>
                                        @endif

                                        @if (auth('merchant')->user()->can_delete_products)
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item dropdown-item-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default" data-url="{{ route('merchant.products.destroy', $product->id) }}"><i class="fas fa-trash"></i> {{ trans('admin.Delete') }}</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    </section>
@endsection
