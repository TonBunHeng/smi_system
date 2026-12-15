{{-- Role-based navigation (App\Support\Navigation). --}}
@php
    $logo = \App\Models\Setting::get('logo');
    $navigation = \App\Support\Navigation::for(request());
    $unreadCount = \App\Models\AppNotification::unreadCount($user);
    $unreadMessages = $user->hasPermission('communication', 'view') ? $user->unreadMessageCount() : 0;
@endphp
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
