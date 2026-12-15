<!doctype html>
<html lang="km">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ \App\Models\Setting::get('system_name') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700;800&family=Work+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
@php
$nav = [
  ['dashboard', 'ផ្ទាំងគ្រប់គ្រង', 'dashboard'],
  ['users.index', 'អ្នកប្រើប្រាស់', 'users.*'],
  ['companies.index', 'ក្រុមហ៊ុន/ស្ថាប័ន', 'companies.*'],
  ['registrations.index', 'ការចុះឈ្មោះ', 'registrations.*'],
  ['programs.index', 'កម្មវិធីកម្មសិក្សា', 'programs.*'],
  ['reports.index', 'របាយការណ៍', 'reports.*'], ['notifications.index', 'ការជូនដំណឹង', 'notifications.*'], ['permissions.index', 'សិទ្ធិប្រើប្រាស់', 'permissions.*'], ['settings.index', 'ការកំណត់', 'settings.*'],
];
@endphp
<aside class="sidebar">
  <h2>Admin</h2>
  <nav>
    @foreach($nav as [$route,$label,$pattern])
      <a href="{{ $route ? route($route) : '#' }}" class="{{ $pattern && request()->routeIs($pattern) ? 'active' : '' }}">{{ $label }}@if($route==='notifications.index' && ($unreadCount = \App\Models\AppNotification::whereNull('user_id')->whereNull('read_at')->count()) > 0)<em class="nav-badge">{{ $unreadCount }}</em>@endif</a>
    @endforeach
  </nav>
  <a href="#" class="logout">ចាកចេញ</a>
</aside>
<main class="main @yield('mainclass')">
  @hasSection('title')<header><h1>@yield('title')</h1></header>@endif
  @if(session('success'))<div class="alert alert-success mx-4">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger mx-4">{{ $errors->first() }}</div>@endif
  @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
