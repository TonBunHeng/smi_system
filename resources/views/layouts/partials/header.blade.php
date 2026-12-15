{{-- Top bar: menu toggle, breadcrumb, date, language, notifications and account. --}}
@php
    $breadcrumbs = \App\Support\Navigation::for(request())->breadcrumbs($pageTitle);
    $alertsRoute = $user->isAdministrator() ? 'notifications.index' : 'inbox.index';
    $unreadCount ??= \App\Models\AppNotification::unreadCount($user);
    $locale = app()->getLocale();
@endphp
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
      <button class="iis-icon-btn" name="language" value="{{ $locale === 'km' ? 'en' : 'km' }}" lang="{{ $locale === 'km' ? 'en' : 'km' }}" title="{{ $locale === 'km' ? 'English' : 'ខ្មែរ' }}">{{ $locale === 'km' ? 'EN' : 'ខ្មែរ' }}</button>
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
