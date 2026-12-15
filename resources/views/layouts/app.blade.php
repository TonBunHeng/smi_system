@php
    $name = \App\Models\Setting::get('system_name');
    $admin = auth()->user();
    $permissions ??= \App\Models\RolePermission::matrix($admin->role);
    $managing = $admin->isAdministrator();
    $student = $admin->role==='intern';
    $alertsRoute = $managing ? 'notifications.index' : 'inbox.index';
    $unreadCount = \App\Models\AppNotification::where('user_id',$managing?null:$admin->id)->whereNull('read_at')->count();
    $nav = [];
    if ($managing) {
        $nav = [
            'dashboard'=>['grid','Dashboard'],
            'users'=>['users','Users'],
            'companies'=>['building','Companies'],
            'registrations'=>['user-check','Registrations'],
            'programs'=>['case','Programs'],
            'academics'=>['cap','Academic cohorts'],
        ];
    } elseif ($student && $permissions['programs']['view']) {
        $nav['opportunities']=['case','Programs'];
    }
    if ($permissions['registrations']['view'] || !$managing) $nav[$managing?'assignments':'portal']=['users','Assignments'];
    $nav += [
        'attendance'=>['clock','Attendance'],
        'calendar'=>['calendar-check','Calendar'],
        'evaluations'=>['checks','Evaluations'],
        'documents'=>['file','Documents'],
        'certificates'=>['cap','Certificates'],
    ];
    if ($permissions['reports']['view']) {
        $nav[$managing?'reports':'submissions']=['file','Reports'];
        if ($managing) $nav['analytics']=['chart','Analytics'];
    }
    $nav['messages']=['mail','Messages'];
    $nav[$managing?'notifications':'inbox']=['bell','Notifications'];
    if ($managing) $nav += [
        'imports'=>['download','Excel import'],
        'activities'=>['clock','Activity log'],
    ] + ($admin->isSuperAdmin() ? ['permissions'=>['shield','Permissions'], 'settings'=>['settings','Settings']] : []);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="{{ session('theme','light') }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', $name) · {{ $name }}</title>
  <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
  <link href="{{ asset('css/app.css') }}" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<aside class="sidebar offcanvas-lg offcanvas-start" id="navigation" tabindex="-1" aria-label="{{ __('Menu') }}">
  <div class="side-head">
    @include('partials.brand')
    <button type="button" class="nav-toggle" data-bs-dismiss="offcanvas" data-bs-target="#navigation" aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
  </div>
  <nav>
    @foreach($nav as $key => [$icon, $label])
      @if($loop->first)<div class="group-label">{{ __('Main menu') }}</div>@endif
      @if($key==='attendance')<div class="group-label">{{ __('Internship') }}</div>@endif
      @if($key === 'messages')<div class="group-label">{{ __('Communication') }}</div>@endif
      @if($key === 'imports')<div class="group-label">{{ __('System') }}</div>@endif
      @continue(!($permissions[$key]['view'] ?? true))
      @php($active = request()->routeIs($key, $key.'.*'))
      <a href="{{ route($key === 'dashboard' ? $key : $key.'.index') }}" @if($active) aria-current="page" @endif>
        <x-icon :name="$icon"/> {{ __($label) }}
        @if(in_array($key,['notifications','inbox']) && $unreadCount)<span class="nav-badge">{{ $unreadCount }}</span>@endif
      </a>
    @endforeach
  </nav>
  @include('partials.preferences')
  <form method="post" action="{{ route('logout') }}" class="logout">
    @csrf
    <button type="submit"><x-icon name="logout"/> {{ __('Sign out') }}</button>
  </form>
</aside>
<main class="main @yield('mainclass')">
  <header class="topbar">
    <button type="button" class="nav-toggle" data-bs-toggle="offcanvas" data-bs-target="#navigation" aria-controls="navigation" aria-label="{{ __('Menu') }}"><x-icon name="menu" :size="24"/></button>
    <h1>@yield('title', $name)</h1>
    <div class="today"><x-icon name="calendar-check" :size="17"/> {{ \App\Support\Khmer::date(now(config('iis.timezone'))) }}</div>
    <a class="alerts" href="{{ route($alertsRoute) }}" aria-label="{{ __('Notifications') }} ({{ $unreadCount }})">
      <x-icon name="bell" :size="21"/>@if($unreadCount)<i></i>@endif
    </a>
    <div class="account">
      @if($admin->avatar)<img src="{{ $admin->avatar_url }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>@endif
      <div><strong>{{ $admin->name }}</strong><small>{{ $admin->role_label }}</small></div>
    </div>
  </header>
  <div class="workspace">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    @unless($admin->hasVerifiedEmail())
      <form class="verify-note" action="{{ route('verification.send') }}" method="post">
        @csrf <span><x-icon name="mail" :size="16"/> {{ __('Email unverified') }}</span>
        <button>{{ __('Send verification link') }}</button>
      </form>
    @endunless
    @yield('content')
  </div>
</main>
<script src="{{ asset('lib/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
document.addEventListener('submit',event=>{
  if(event.target.dataset.confirm && !confirm(event.target.dataset.confirm))event.preventDefault();
});
const activeLink=document.querySelector('.sidebar [aria-current]');
if(activeLink) activeLink.scrollIntoView({block:'nearest'});
</script>
@stack('scripts')
</body>
</html>
