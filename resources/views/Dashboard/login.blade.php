<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1f6f6b">
  <title>{{ trans('admin.Login') }} — {{ getSiteName() }}</title>

  <!-- Fonts -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <!-- App theme -->
  <link rel="stylesheet" href="{{ asset('assets/admin/css/theme.css') }}?v=9">
</head>
<body class="hold-transition login-page">

  <div class="login-shell">
    <div class="login-brand-panel">
      <div>
        <span class="login-brand-icon">{{ mb_substr(getSiteName(), 0, 1) }}</span>
        <div class="login-brand-name">{{ getSiteName() }}</div>
        <p class="login-brand-tagline">{{ trans('admin.Dashboard') }}</p>
      </div>
      <ul class="login-brand-points">
        <li><i class="fas fa-gauge-high"></i> {{ trans('admin.Dashboard') }}</li>
        <li><i class="fas fa-users"></i> {{ trans('admin.Users Mangement') }}</li>
        <li><i class="fas fa-gear"></i> {{ trans('admin.Settings') }}</li>
      </ul>
    </div>

    <div class="login-form-panel">
      <h1 class="login-form-title">{{ trans('admin.Login') }}</h1>
      <p class="login-form-sub">{{ trans('admin.Sign in to your account') }}</p>

      @if ($errors->any())
        <div class="alert alert-danger py-2 mb-3">
          <ul class="mb-0" style="padding-inline-start: 1.1rem;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger py-2 mb-3">{{ session('error') }}</div>
      @endif

      <form action="" method="post">
        @csrf

        <div class="form-group login-field">
          <label>{{ trans('admin.Email or username') }}</label>
          <div class="login-input">
            <i class="fas fa-user"></i>
            <input type="text" class="form-control" placeholder="username / email" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
          </div>
        </div>

        <div class="form-group login-field">
          <label>{{ trans('admin.Password') }}</label>
          <div class="login-input">
            <i class="fas fa-lock"></i>
            <input type="password" class="form-control" placeholder="••••••••" name="password" id="loginPassword" autocomplete="current-password" required>
            <button type="button" class="login-input-toggle" id="toggleLoginPassword" aria-label="Show password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block login-submit">
          <i class="fas fa-right-to-bracket"></i> {{ trans('admin.Sign In') }}
        </button>
      </form>

      <p class="login-footnote">&copy; {{ date('Y') }} {{ getSiteName() }} — {{ trans('admin.All rights reserved') }}</p>
    </div>
  </div>

  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
  <script>
    document.getElementById('toggleLoginPassword').addEventListener('click', function () {
      var input = document.getElementById('loginPassword');
      var icon = this.querySelector('i');
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !isHidden);
      icon.classList.toggle('fa-eye-slash', isHidden);
    });
  </script>
</body>
</html>
