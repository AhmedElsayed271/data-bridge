@php
  $isMerchantPanel = request()->routeIs('merchant.*');
  $panelAdmin = $isMerchantPanel ? null : auth('user')->user();
  $panelUser = $isMerchantPanel ? auth('merchant')->user() : $panelAdmin;
@endphp
  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Brand -->
      <div class="sidebar-brand">
        <span class="brand-mark">{{ mb_substr(getSiteName(), 0, 1) }}</span>
        <span class="brand-text">
          <span class="brand-name">{{ getSiteName() }}</span>
          <span class="brand-sub">ADMIN SYSTEM</span>
        </span>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline sidebar-search-group">
        <div class="input-group" data-widget="sidebar-search">
          <input class="form-control form-control-sidebar" type="search" placeholder="{{ trans('admin.search') }}" aria-label="{{ trans('admin.search') }}">
          <div class="input-group-append">
            <button type="button" class="btn btn-sidebar" tabindex="-1">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div>
        <p class="sidebar-search-empty d-none">{{ trans('admin.no_result') }}</p>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <li class="nav-item nav-group-label">{{ trans('admin.Main menu') }}</li>

          @if ($isMerchantPanel)
            <li class="nav-item">
              <a href="{{route('merchant.products.index')}}" class="nav-link {{request()->routeIs('merchant.products.*')? 'active':''}}">
                <i class="nav-icon fas fa-box"></i>
                <p>
                  {{ trans('admin.Products') }}
                </p>
              </a>
            </li>
            @if (auth('merchant')->user()->can_import_products)
              <li class="nav-item">
                <a href="{{route('merchant.products.import.form')}}" class="nav-link {{request()->routeIs('merchant.products.import.form')? 'active':''}}">
                  <i class="nav-icon fas fa-file-import"></i>
                  <p>
                    {{ trans('admin.Import products') }}
                  </p>
                </a>
              </li>
            @endif
          @else
            <li class="nav-item">
              <a href="{{route('dashboard.home')}}" class="nav-link {{request()->is('*/dashboard')? 'active':''}}">
                <i class="nav-icon fas fa-house"></i>
                <p>
                  {{ trans('admin.Dashboard') }}
                </p>
              </a>
            </li>
          @endif

          @if ($panelAdmin?->has_permission('read-users') || $panelAdmin?->has_permission('read-categories') || $panelAdmin?->has_permission('read-merchants') || $panelAdmin?->has_permission('read-products'))
            <li class="nav-item nav-group-label">{{ trans('admin.Management') }}</li>
          @endif

          @if ($panelAdmin?->has_permission('read-users'))
            <li class="nav-item {{(request()->routeIs('dashboard.users.*') || request()->routeIs('dashboard.roles.*'))? 'menu-open':''}}">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-users"></i>
                <p>
                  {{ trans('admin.Users Mangement') }}
                </p>
                <i class="right fas fa-chevron-right"></i>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="{{route('dashboard.users.index')}}" class="nav-link {{(request()->routeIs('dashboard.users.*'))? 'active':''}}">
                    <i class="far fa-circle nav-icon"></i>
                    <p>{{ trans('admin.Users') }}</p>
                  </a>
                </li>

                <li class="nav-item">
                  <a href="{{route('dashboard.roles.index')}}" class="nav-link {{( request()->routeIs('dashboard.roles.*'))? 'active':''}}">
                    <i class="far fa-circle nav-icon"></i>
                    <p>{{ trans('admin.Roles') }} </p>
                  </a>
                </li>
              </ul>
            </li>
          @endif

          @if ($panelAdmin?->has_permission('read-categories'))
            <li class="nav-item">
              <a href="{{route('dashboard.categories.index')}}?level=0" class="nav-link {{request()->routeIs('dashboard.categories.*') && (string) request('level') === '0' ? 'active':''}}">
                <i class="nav-icon fas fa-folder-tree"></i>
                <p>
                  {{ trans('admin.Categories') }}
                </p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{route('dashboard.categories.index')}}?level=1" class="nav-link {{request()->routeIs('dashboard.categories.*') && (string) request('level') === '1' ? 'active':''}}">
                <i class="nav-icon fas fa-layer-group"></i>
                <p>
                  {{ trans('admin.Collections') }}
                </p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{route('dashboard.categories.index')}}?level=2" class="nav-link {{request()->routeIs('dashboard.categories.*') && (string) request('level') === '2' ? 'active':''}}">
                <i class="nav-icon fas fa-sitemap"></i>
                <p>
                  {{ trans('admin.Parent Collections') }}
                </p>
              </a>
            </li>
          @endif

          @if ($panelAdmin?->has_permission('read-merchants'))
            <li class="nav-item">
              <a href="{{route('dashboard.merchants.index')}}" class="nav-link {{request()->routeIs('dashboard.merchants.*')? 'active':''}}">
                <i class="nav-icon fas fa-store"></i>
                <p>
                  {{ trans('admin.Merchants') }}
                </p>
              </a>
            </li>
          @endif

          @if ($panelAdmin?->has_permission('read-products'))
            <li class="nav-item">
              <a href="{{route('dashboard.products.index')}}" class="nav-link {{request()->routeIs('dashboard.products.*')? 'active':''}}">
                <i class="nav-icon fas fa-box"></i>
                <p>
                  {{ trans('admin.Products') }}
                </p>
              </a>
            </li>
          @endif

          @if ($panelAdmin?->has_permission('import-products'))
            <li class="nav-item">
              <a href="{{route('dashboard.products.import.form')}}" class="nav-link {{request()->routeIs('dashboard.products.import.form')? 'active':''}}">
                <i class="nav-icon fas fa-file-import"></i>
                <p>
                  {{ trans('admin.Import products') }}
                </p>
              </a>
            </li>
          @endif

          <li class="nav-item nav-group-label">{{ trans('admin.System') }}</li>

          @if ($panelAdmin?->has_permission('read-settings'))
            <li class="nav-item">
              <a href="{{route('dashboard.settings.edit')}}" class="nav-link {{request()->routeIs('dashboard.settings.edit')? 'active':''}}">
                <i class="nav-icon fas fa-gear"></i>
                <p>
                  {{ trans('admin.Settings') }}
                </p>
              </a>
            </li>
          @endif

          @if (!$isMerchantPanel)
            <li class="nav-item">
              <a href="{{route('dashboard.profile.edit')}}" class="nav-link {{request()->routeIs('dashboard.profile.*')? 'active':''}}">
                <i class="nav-icon fas fa-user"></i>
                <p>
                  {{ trans('admin.Profile') }}
                </p>
              </a>
            </li>
          @endif
        </ul>
      </nav>
      <!-- /.sidebar-menu -->

      <!-- Sidebar user (pinned to the bottom) -->
      <div class="sidebar-user">
        @if ($isMerchantPanel)
          <a href="{{route('merchant.products.index')}}" class="sidebar-user-link">
            <img src="{{$panelUser?->getImage()}}" alt="{{$panelUser?->name}}">
            <span class="sidebar-user-info">
              <b>{{$panelUser?->name}}</b>
              <span>{{ trans('admin.Merchant') }}</span>
            </span>
          </a>
        @else
          <a href="{{route('dashboard.profile.edit')}}" class="sidebar-user-link">
            <img src="{{$panelUser?->getImage()}}" alt="{{$panelUser?->name}}">
            <span class="sidebar-user-info">
              <b>{{$panelUser?->name}}</b>
              <span>{{ $panelUser?->getRole() ?? trans('admin.User') }}</span>
            </span>
          </a>
        @endif
      </div>
      <!-- /.sidebar-user -->
    </div>
    <!-- /.sidebar -->
  </aside>
