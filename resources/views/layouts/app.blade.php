@php
    $user = auth()->user();
    $name = \App\Models\Setting::get('system_name');
    $logo = \App\Models\Setting::get('logo');
    $permissions ??= \App\Models\RolePermission::matrix($user->role);
    $navigation = \App\Support\Navigation::for(request());
    $alertsRoute = $user->isAdministrator() ? 'notifications.index' : 'inbox.index';
    $unreadCount = \App\Models\AppNotification::unreadCount($user);
    $unreadMessages = $user->hasPermission('communication', 'view') ? $user->unreadMessageCount() : 0;
    $pageTitle = trim($__env->yieldContent('title')) ?: $name;
    $breadcrumbs = $navigation->breadcrumbs($pageTitle);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $pageTitle }} · {{ $name }}</title>
  <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/iis.css') }}">
  @stack('head')
</head>
<body>
<a class="visually-hidden-focusable" href="#content">{{ __('Skip to main content') }}</a>
<aside class="iis-sidebar offcanvas-lg offcanvas-start" id="navigation" tabindex="-1" aria-label="{{ __('Main navigation') }}">
  <a class="iis-brand" href="{{ route('dashboard') }}">
    <span class="iis-brand-mark">@if($logo)<img src="{{ asset('storage/'.$logo) }}" alt="">@else<x-icon name="cap" :size="22"/>@endif</span>
    <span class="iis-brand-text"><strong>{{ $name }}</strong><small>{{ __('Internship Information System') }}</small></span>
  </a>
  <nav class="iis-nav" aria-label="{{ __('Main navigation') }}">
    @foreach($navigation->groups() as $group)
      <div class="iis-nav-group" role="group" aria-labelledby="nav-group-{{ $loop->index }}">
        <div class="iis-nav-label" id="nav-group-{{ $loop->index }}">{{ $group['label'] }}</div>
        @foreach($group['items'] as $item)
          <a href="{{ $item['url'] }}" @if($navigation->isCurrent($item)) aria-current="page" @endif>
            <x-icon :name="$item['icon']"/> <span>{{ $item['label'] }}</span>
            @php($badge = match ($item['route']) { 'notifications.index', 'inbox.index' => $unreadCount, 'messages.index' => $unreadMessages, default => 0 })
            @if($badge)<span class="iis-nav-badge">{{ \App\Support\Khmer::digits($badge) }}<span class="visually-hidden"> {{ __('unread') }}</span></span>@endif
          </a>
        @endforeach
      </div>
    @endforeach
  </nav>
  <div class="iis-sidebar-foot">{{ __('Signed in as') }} {{ $user->role_label }}</div>
</aside>

<div class="iis-main @yield('mainclass')">
  <header class="iis-header">
    <button type="button" class="iis-icon-btn iis-menu-toggle" data-bs-toggle="offcanvas" data-bs-target="#navigation" aria-controls="navigation" aria-label="{{ __('Open menu') }}"><x-icon name="menu" :size="20"/></button>
    <nav class="iis-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
      <ol>
        @foreach($breadcrumbs as $label => $url)
          <li>@if($url && ! $loop->last)<a href="{{ $url }}">{{ $label }}</a>@else<span @if($loop->last) aria-current="page" @endif>{{ $label }}</span>@endif</li>
        @endforeach
      </ol>
    </nav>
    <div class="iis-header-tools">
      <span class="iis-date">{{ \App\Support\Khmer::date(now(config('iis.timezone'))) }}</span>
      <form method="post" action="{{ route('preferences') }}">
        @csrf
        <button class="iis-icon-btn" name="language" value="{{ app()->getLocale() === 'km' ? 'en' : 'km' }}" lang="{{ app()->getLocale() === 'km' ? 'en' : 'km' }}" title="{{ app()->getLocale() === 'km' ? 'English' : 'ខ្មែរ' }}">{{ app()->getLocale() === 'km' ? 'EN' : 'ខ្មែរ' }}</button>
      </form>
      <a class="iis-icon-btn" href="{{ route($alertsRoute) }}" aria-label="{{ __('Notifications') }} ({{ $unreadCount }} {{ __('unread') }})">
        <x-icon name="bell" :size="18"/>@if($unreadCount)<span class="iis-dot"></span>@endif
      </a>
      <div class="iis-account">
        @if($user->avatar)<img class="iis-avatar" src="{{ $user->avatar_url }}" alt="">@else<span class="iis-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@endif
        <a class="iis-account-text" href="{{ route('profile.show') }}" title="{{ __('My Profile') }}"><strong>{{ $user->name }}</strong><small>{{ $user->role_label }}</small></a>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="iis-icon-btn" aria-label="{{ __('Sign out') }}" title="{{ __('Sign out') }}"><x-icon name="logout" :size="18"/></button>
        </form>
      </div>
    </div>
  </header>

  <main class="iis-content workspace" id="content" tabindex="-1">
    @if(session('success'))<div class="iis-alert iis-alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
      <div class="iis-alert iis-alert-danger" role="alert">
        @if($errors->count() === 1){{ $errors->first() }}@else<ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>@endif
      </div>
    @endif
    @unless($user->hasVerifiedEmail())
      <div class="iis-alert iis-alert-warning">
        <span>{{ __('Email unverified') }}</span>
        <form action="{{ route('verification.send') }}" method="post">@csrf<button class="iis-btn iis-btn-secondary iis-btn-sm">{{ __('Send verification link') }}</button></form>
      </div>
    @endunless
    @hasSection('page-head')
      @yield('page-head')
    @else
      <x-page-header :title="$pageTitle"/>
    @endif
    @yield('content')
  </main>
  <footer class="iis-footer">{{ $name }} · {{ __('Internship Information System') }}</footer>
</div>

<dialog class="iis-dialog" id="confirmDialog" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
  <form method="dialog">
    <h2 id="confirmTitle">{{ __('Please confirm') }}</h2>
    <p id="confirmMessage"></p>
    <div class="iis-form-actions">
      <button class="iis-btn iis-btn-secondary" value="cancel" autofocus>{{ __('Cancel') }}</button>
      <button class="iis-btn iis-btn-navy" value="confirm">{{ __('Confirm') }}</button>
    </div>
  </form>
</dialog>

<script src="{{ asset('lib/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
// Forms with data-confirm ask for confirmation in an accessible dialog before submitting.
(() => {
  const dialog = document.getElementById('confirmDialog');
  let pending = null;
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.confirm || form.dataset.confirmed) return;
    event.preventDefault();
    pending = {form, submitter: event.submitter};
    document.getElementById('confirmMessage').textContent = form.dataset.confirm;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else if (confirm(form.dataset.confirm)) dialog.dispatchEvent(new Event('close'));
  });
  dialog.addEventListener('close', () => {
    if (pending && (dialog.returnValue === 'confirm' || typeof dialog.showModal !== 'function')) {
      pending.form.dataset.confirmed = '1';
      pending.form.requestSubmit(pending.submitter || undefined);
    }
    pending = null;
    dialog.returnValue = '';
  });
  // Buttons with data-dialog open the dialog of that id; data-close inside a dialog closes it.
  document.addEventListener('click', event => {
    const opener = event.target.closest('[data-dialog]');
    if (opener) document.getElementById(opener.dataset.dialog)?.showModal();
    const closer = event.target.closest('dialog [data-close]');
    if (closer) closer.closest('dialog').close();
  });
  document.querySelectorAll('dialog[data-open]').forEach(d => d.showModal());
  document.querySelector('.iis-nav [aria-current]')?.scrollIntoView({block: 'nearest'});
})();
</script>
@stack('scripts')
</body>
</html>
