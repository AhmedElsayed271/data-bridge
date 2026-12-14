@extends('layouts.admin')

@section('title', trans('admin.Merchants'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Merchants') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Merchants') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="card">
          <div class="card-header">
            @if (auth('user')->user()->has_permission('create-merchants'))
              <a href="{{route('dashboard.merchants.create')}}" type="button" class="btn btn-info">{{ trans('admin.Add') }}</a>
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
                <th>{{ trans('admin.Email') }}</th>
                <th>{{ trans('admin.Phone') }}</th>
                <th>{{ trans('admin.Status') }}</th>
                <th>{{ trans('admin.Actions') }}</th>
              </tr>
              </thead>
              <tbody>
                  @foreach ($merchants as $merchant)
                      <tr>
                          <td>{{$merchant->id}}</td>
                          <td>{{$merchant->name}}</td>
                          <td>{{$merchant->email}}</td>
                          <td>{{$merchant->phone ?: '—'}}</td>
                          <td>
                            @if ($merchant->isActive())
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
                                  @if (auth('user')->user()->has_permission('update-merchants'))
                                    <a class="dropdown-item" href="{{route('dashboard.merchants.edit',$merchant->id)}}"><i class="fas fa-pen"></i> {{ trans('admin.Edit') }}</a>
                                  @endif

                                  @if (auth('user')->user()->has_permission('delete-merchants'))
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item dropdown-item-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default" data-url="{{route('dashboard.merchants.destroy', $merchant->id)}}"><i class="fas fa-trash"></i> {{ trans('admin.Delete') }}</a>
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
