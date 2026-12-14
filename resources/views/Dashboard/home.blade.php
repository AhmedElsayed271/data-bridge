@extends('layouts.admin')

@section('title', trans('admin.Home'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Dashboard') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item">{{ trans('admin.Home') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">

        <div class="welcome-banner">
            <div>
                <span class="welcome-crumb">{{ trans('admin.Dashboard') }} / {{ trans('admin.Home') }}</span>
                <h2>{{ now()->hour < 12 ? trans('admin.Good morning') : trans('admin.Good evening') }}, <span class="welcome-name">{{ auth('user')->user()->name }}</span></h2>
                <p>{{ trans('admin.Home summary') }}</p>
                <div class="welcome-actions">
                    @if (auth('user')->user()->has_permission('create-users'))
                        <a href="{{ route('dashboard.users.create') }}" class="btn btn-lime">
                            <i class="fas fa-user-plus"></i> {{ trans('admin.New user') }}
                        </a>
                    @endif
                    @if (auth('user')->user()->has_permission('read-users'))
                        <a href="{{ route('dashboard.users.index') }}" class="btn btn-outline-light">
                            <i class="fas fa-users"></i> {{ trans('admin.Users') }}
                        </a>
                    @endif
                </div>
            </div>
            <div class="welcome-date">
                <div class="welcome-day">{{ now()->translatedFormat('l') }}</div>
                <div class="welcome-date-text">{{ now()->translatedFormat('d F Y') }}</div>
            </div>
        </div>

        @if (collect($stats)->filter(fn ($value) => $value !== null)->isNotEmpty())
            <div class="row">
                @if ($stats['users'] !== null)
                    <div class="col-lg-3 col-6">
                        <div class="stat-card" style="--accent:#0F766E">
                            <span class="stat-icon"><i class="fas fa-users"></i></span>
                            <div class="stat-num">{{ number_format($stats['users']) }}</div>
                            <div class="stat-label">{{ trans('admin.Total users') }}</div>
                        </div>
                    </div>
                @endif
                @if ($stats['categories'] !== null)
                    <div class="col-lg-3 col-6">
                        <div class="stat-card" style="--accent:#D97706">
                            <span class="stat-icon"><i class="fas fa-folder-tree"></i></span>
                            <div class="stat-num">{{ number_format($stats['categories']) }}</div>
                            <div class="stat-label">{{ trans('admin.Total categories') }}</div>
                        </div>
                    </div>
                @endif
                @if ($stats['roles'] !== null)
                    <div class="col-lg-3 col-6">
                        <div class="stat-card" style="--accent:#2E5E9E">
                            <span class="stat-icon"><i class="fas fa-user-shield"></i></span>
                            <div class="stat-num">{{ number_format($stats['roles']) }}</div>
                            <div class="stat-label">{{ trans('admin.Total roles') }}</div>
                        </div>
                    </div>
                @endif
                @if ($stats['activityToday'] !== null)
                    <div class="col-lg-3 col-6">
                        <div class="stat-card" style="--accent:#DB2777">
                            <span class="stat-icon"><i class="fas fa-clock-rotate-left"></i></span>
                            <div class="stat-num">{{ number_format($stats['activityToday']) }}</div>
                            <div class="stat-label">{{ trans('admin.Activity today') }}</div>
                        </div>
                    </div>
                @endif
                @if (($stats['incompleteProducts'] ?? null) !== null)
                    <div class="col-lg-3 col-6">
                        <div class="stat-card" style="--accent:#B3403A">
                            <span class="stat-icon"><i class="fas fa-boxes-stacked"></i></span>
                            <div class="stat-num">{{ number_format($stats['incompleteProducts']) }}</div>
                            <div class="stat-label">{{ trans('admin.Products needing data') }}</div>
                        </div>
                    </div>
                @endif
            </div>
            <!-- /.row -->
        @endif

        <div class="row">
            @if ($activity->isNotEmpty())
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h3 class="card-title">{{ trans('admin.User activity') }}</h3>
                                <p class="text-muted small mb-0">{{ trans('admin.Last 7 days') }}</p>
                            </div>
                            <div class="card-tools">
                                <a href="{{ route('dashboard.users.index') }}" class="btn btn-default btn-sm">{{ trans('admin.View all') }}</a>
                            </div>
                        </div>
                        <div class="card-body">
                            @php $maxActivity = max($activity->pluck('total')->all() ?: [0]); @endphp
                            <div class="activity-bars">
                                @foreach ($activity as $day)
                                    @php
                                        $height = $day['total'] > 0 && $maxActivity > 0
                                            ? max(8, (int) round($day['total'] / $maxActivity * 100))
                                            : 4;
                                        $barClass = $day['total'] > 0 && $day['total'] === $maxActivity ? 'lime' : ($day['total'] > 0 ? 'dark' : '');
                                    @endphp
                                    <div class="activity-col">
                                        <span class="activity-total">{{ $day['total'] }}</span>
                                        <div class="activity-bar {{ $barClass }}" style="height: {{ $height }}%"></div>
                                        <span>{{ $day['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if (auth('user')->user()->has_permission('read-users') || auth('user')->user()->has_permission('read-categories') || auth('user')->user()->has_permission('read-settings'))
                <div class="{{ $activity->isNotEmpty() ? 'col-lg-4' : 'col-12' }}">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">{{ trans('admin.Quick actions') }}</h3>
                        </div>
                        <div class="card-body">
                            @if (auth('user')->user()->has_permission('read-users'))
                                <a href="{{ route('dashboard.users.index') }}" class="quick-action">
                                    <span class="icon-chip chip-success"><i class="fas fa-users"></i></span>
                                    <span>
                                        <h4>{{ trans('admin.Users') }}</h4>
                                        <p>{{ trans('admin.New user') }}</p>
                                    </span>
                                    <i class="fas fa-chevron-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}"></i>
                                </a>
                                <a href="{{ route('dashboard.roles.index') }}" class="quick-action">
                                    <span class="icon-chip chip-info"><i class="fas fa-user-shield"></i></span>
                                    <span>
                                        <h4>{{ trans('admin.Roles') }}</h4>
                                        <p>{{ trans('admin.Users Mangement') }}</p>
                                    </span>
                                    <i class="fas fa-chevron-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}"></i>
                                </a>
                            @endif

                            @if (auth('user')->user()->has_permission('read-categories'))
                                <a href="{{ route('dashboard.categories.index') }}" class="quick-action">
                                    <span class="icon-chip chip-warning"><i class="fas fa-folder-tree"></i></span>
                                    <span>
                                        <h4>{{ trans('admin.Categories') }}</h4>
                                        <p>{{ trans('admin.Categories') }}</p>
                                    </span>
                                    <i class="fas fa-chevron-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}"></i>
                                </a>
                            @endif

                            @if (auth('user')->user()->has_permission('read-settings'))
                                <a href="{{ route('dashboard.settings.edit') }}" class="quick-action">
                                    <span class="icon-chip chip-danger"><i class="fas fa-gear"></i></span>
                                    <span>
                                        <h4>{{ trans('admin.Settings') }}</h4>
                                        <p>{{ trans('admin.Settings') }}</p>
                                    </span>
                                    <i class="fas fa-chevron-{{ app()->getLocale() == 'ar' ? 'left' : 'right' }}"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
        <!-- /.row -->

        @if ($latestUsers->isNotEmpty())
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">{{ trans('admin.Latest users') }}</h3>
                    </div>
                    <div class="card-tools">
                        <a href="{{ route('dashboard.users.index') }}" class="btn btn-default btn-sm">{{ trans('admin.View all') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ trans('admin.User') }}</th>
                                    <th>{{ trans('admin.Role') }}</th>
                                    <th>{{ trans('admin.Created at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($latestUsers as $latestUser)
                                    <tr>
                                        <td>
                                            <div class="latest-user">
                                                <img src="{{ $latestUser->getImage() }}" alt="{{ $latestUser->name }}">
                                                <span>
                                                    {{ $latestUser->name }}
                                                    <small>{{ $latestUser->email ?: $latestUser->username }}</small>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($latestUser->getRole())
                                                <span class="badge badge-primary">{{ $latestUser->getRole() }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $latestUser->created_at }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

    </section>
    <!-- /.content -->
@endsection
