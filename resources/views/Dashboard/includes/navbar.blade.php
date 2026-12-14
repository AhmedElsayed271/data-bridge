@php
  $isMerchantPanel = request()->routeIs('merchant.*');
  $panelAdmin = $isMerchantPanel ? null : auth('user')->user();
  $panelUser = $isMerchantPanel ? auth('merchant')->user() : $panelAdmin;
@endphp
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link navbar-toggle" data-widget="pushmenu" href="#" role="button" aria-label="{{ trans('admin.Toggle sidebar') }}">
          <i class="fas fa-bars"></i>
        </a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      @if ($panelAdmin?->has_permission('create-users'))
        <li class="nav-item">
          <a href="{{route('dashboard.users.create')}}" class="btn btn-primary btn-new-record">
            <i class="fas fa-plus"></i> {{ trans('admin.New user') }}
          </a>
        </li>
      @endif

      @php
        $unreadNotifications = $panelUser ? $panelUser->unreadNotifications()->count() : 0;
        $latestNotifications = $panelUser ? $panelUser->notifications()->latest()->take(8)->get() : collect();
      @endphp
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-label="{{ trans('admin.Notifications') }}" style="position: relative;">
          <i class="fas fa-bell"></i>
          @if ($unreadNotifications > 0)
            <span class="navbar-bell-count">{{ $unreadNotifications }}</span>
          @endif
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <div class="dropdown-item font-weight-bold" style="cursor: default;">{{ trans('admin.Notifications') }}</div>
          <div class="dropdown-divider"></div>
          @forelse ($latestNotifications as $notification)
            <a href="{{ $isMerchantPanel ? route('merchant.notifications.read', $notification->id) : route('dashboard.notifications.read', $notification->id) }}" class="dropdown-item">
              <span>
                <span class="font-weight-bold">{{ $notification->data['title'] ?? '' }}</span><br>
                <small class="text-muted">{{ $notification->data['product_name'] ?? '' }} · {{ $notification->created_at->diffForHumans() }}</small>
              </span>
            </a>
          @empty
            <span class="dropdown-item text-muted">{{ trans('admin.No notifications') }}</span>
          @endforelse
        </div>
      </li>

      <li class="nav-item dropdown">
        <a class="nav-link navbar-lang-link" data-toggle="dropdown" href="#">
          <i class="fas fa-globe"></i>
          <span class="navbar-lang-code">{{ strtoupper(LaravelLocalization::getCurrentLocale()) }}</span>
          <i class="fas fa-chevron-down navbar-user-caret"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
              <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="dropdown-item {{ $localeCode == LaravelLocalization::getCurrentLocale() ? 'dropdown-item-active' : '' }}">
                {{ $properties['native'] }}
                @if ($localeCode == LaravelLocalization::getCurrentLocale())
                  <i class="fas fa-check navbar-lang-check"></i>
                @endif
              </a>
          @endforeach
        </div>
      </li>

      <li class="navbar-divider"></li>

      <li class="nav-item dropdown">
        <a class="nav-link navbar-user-link" data-toggle="dropdown" href="#">
          <img src="{{$panelUser?->getImage()}}" class="navbar-user-avatar" alt="{{$panelUser?->name}}">
          <span class="navbar-user-name">{{$panelUser?->name}}</span>
          <i class="fas fa-chevron-down navbar-user-caret"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          @if (!$isMerchantPanel)
            <a href="{{route('dashboard.profile.edit')}}" class="dropdown-item">
              <i class="fas fa-user"></i> {{ trans('admin.Profile') }}
            </a>
            <div class="dropdown-divider"></div>
          @endif
          <a href="{{ $isMerchantPanel ? route('merchant.logout') : route('dashboard.logout') }}" class="dropdown-item dropdown-item-danger">
            <i class="fas fa-right-from-bracket"></i> {{ trans('admin.logout') }}
          </a>
        </div>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->
