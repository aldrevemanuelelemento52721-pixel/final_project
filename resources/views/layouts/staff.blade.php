{{-- Shared frame for staff pages. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') – Staff – Municipality of Victoria</title>
<script src="{{ asset('js/theme.js') }}"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
<link rel="stylesheet" href="{{ asset('css/role-sidebar.css') }}">
@include('partials.role-sidebar-state')
<script src="{{ asset('js/ui.js') }}" defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" defer></script>
<script src="{{ asset('js/role-sidebar.js') }}" defer></script>
@stack('head')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php($u = auth()->user())
<div class="role-app" data-role-app>
  @include('partials.role-sidebar', ['user' => $u])
  <div class="role-workspace">
    <header class="role-utility-bar">
      <button class="role-menu-toggle" id="roleSidebarMobileToggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="roleSidebar">☰</button>
      @unless(request()->routeIs('account.settings'))
        <h1 class="role-page-title">@yield('title')</h1>
      @endunless
      <div class="topbar-actions">
        @include('partials.notification-menu')
        @include('partials.account-menu', ['accountUser' => $u])
      </div>
    </header>

    <main class="page role-main" id="main-content">
      @if(session('status'))<div class="callout green flash" role="status">{{ session('status') }}</div>@endif
      @if($errors->any() && !request()->routeIs('staff.ordinances.index'))
        <div class="callout amber flash" role="alert"><b>Please check the following</b>
          <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
      @endif

      @yield('content')
    </main>
    @include('partials.system-footer')
  </div>
</div>

@stack('modals')
<script src="{{ asset('js/staff.js') }}"></script>
@stack('scripts')
</body>
</html>
