@extends('layouts.admin')

@section('title', trans('admin.Import products'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Import products') }}</h1>
            </div>
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.products.index')}}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Import products') }}</li>
            </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <x-product-import :url="route('dashboard.products.import')" id-prefix="admin" :merchants="$merchants" />
    </section>
@endsection

@section('script')
<script src="{{ asset('assets/admin/js/excel-export.js') }}"></script>
<script src="{{ asset('assets/admin/js/excel-import.js') }}"></script>
@endsection
