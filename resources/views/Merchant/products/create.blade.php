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
                <li class="breadcrumb-item"><a href="{{ route('merchant.products.index') }}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Create') }}</li>
            </ol>
            </div>
        </div>
    </div>

    <section class="content">
    <form method="post" action="" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Create') }}</h3>
                    </div>
                    @include('Merchant.products.form')
                    <div class="card-footer">
                        <button type="submit" name="action" value="draft" formnovalidate class="btn btn-default">{{ trans('admin.Save draft') }}</button>
                        <button type="submit" name="action" value="complete" class="btn btn-primary">{{ trans('admin.Add') }}</button>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @include('components.product-preview-card')
            </div>
        </div>
    </form>
    </section>
@endsection
