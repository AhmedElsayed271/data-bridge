@extends('layouts.admin')

@section('title', trans('admin.Preview'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Preview') }}</h1>
            </div>
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.products.index')}}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Preview') }}</li>
            </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="card preview-card">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-7">
                        @if ($product->images->isNotEmpty())
                            <img id="productPreviewMain" src="{{ $product->images->first()->url }}" class="product-preview-main" alt="{{ $product->name }}">
                            <div class="row mt-3">
                                @foreach ($product->images as $image)
                                    <div class="col-lg-2 col-4 mb-2">
                                        <button type="button" class="product-preview-thumb js-preview-thumb" data-full="{{ $image->url }}">
                                            <img src="{{ $image->url }}" class="product-preview-thumb" alt="">
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="product-preview-empty">{{ trans('admin.No images') }}</div>
                        @endif
                    </div>

                    <div class="col-lg-5">
                        <h2 class="font-weight-bold mb-3">{{ $product->name ?: trans('admin.Product') }}</h2>

                        <div class="form-group">
                            <label>{{ trans('admin.SKU') }}</label>
                            <div class="font-weight-bold">{{ $product->sku ?: '—' }}</div>
                        </div>
                        <div class="form-group">
                            <x-product-completion :product="$product" />
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Price') }}</label>
                            <div class="font-weight-bold">{{ $product->price ?? '—' }}</div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Quantity') }}</label>
                            <div><span class="qty-badge {{ $product->quantity > 5 ? 'qty-available' : ($product->quantity > 0 ? 'qty-low' : 'qty-out') }}">{{ $product->quantity }} {{ $product->quantity > 5 ? trans('admin.Available') : ($product->quantity > 0 ? trans('admin.Low stock') : trans('admin.Out of stock')) }}</span></div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Merchant') }}</label>
                            <div class="font-weight-bold">{{ $product->merchant?->name ?: '—' }}</div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Category') }}</label>
                            <div class="font-weight-bold">{{ $product->category?->name ?: '—' }}</div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Status') }}</label>
                            <div>
                                @if ($product->isActive())
                                    <span class="badge badge-success">{{ trans('admin.Active') }}</span>
                                @else
                                    <span class="badge badge-danger">{{ trans('admin.Inactive') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Description') }}</label>
                            <div>{{ $product->description ?: '—' }}</div>
                        </div>
                        <div class="form-group">
                            <label>{{ trans('admin.Images') }}</label>
                            <div class="font-weight-bold">{{ $product->images->count() }}</div>
                        </div>

                        @if (auth('user')->user()->has_permission('update-products'))
                            <a href="{{ route('dashboard.products.edit', $product->id) }}" class="btn btn-primary">
                                <i class="fas fa-pen"></i> {{ trans('admin.Edit') }}
                            </a>
                        @endif
                        @if (auth('user')->user()->has_permission('delete-products'))
                            <a href="#" class="btn btn-danger delete-popup" data-toggle="modal" data-target="#modal-default" data-url="{{ route('dashboard.products.destroy', $product->id) }}">
                                <i class="fas fa-trash"></i> {{ trans('admin.Delete') }}
                            </a>
                        @endif
                        <a href="{{ route('dashboard.products.index') }}" class="btn btn-default">
                            <i class="fas fa-arrow-left"></i> {{ trans('admin.Products') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
<script>
  document.querySelectorAll('.js-preview-thumb').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      var main = document.getElementById('productPreviewMain');
      if (main) main.src = thumb.getAttribute('data-full');
    });
  });
</script>
@endsection
