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
      @php
        $badges = collect($group['items'])->map(fn ($item) => match ($item['route']) { 'notifications.index', 'inbox.index' => $unreadCount, 'messages.index' => $unreadMessages, default => 0 });
        $hasCurrent = collect($group['items'])->contains(fn ($item) => $navigation->isCurrent($item));
      @endphp
      {{-- A collapsible group; the one holding the current page starts open. --}}
      <details class="iis-nav-group" data-group="{{ $group['label'] }}" @if($hasCurrent) open data-current @endif>
        <summary class="iis-nav-label">
          <span>{{ $group['label'] }}</span>
          @if($badges->sum())<span class="iis-nav-badge iis-nav-group-badge">{{ \App\Support\Khmer::digits($badges->sum()) }}<span class="visually-hidden"> {{ __('unread') }}</span></span>@endif
          <x-icon name="chevron-down" :size="14" class="iis-nav-chevron"/>
        </summary>
        <div class="iis-nav-items">
          @foreach($group['items'] as $item)
            <a href="{{ $item['url'] }}" @if($navigation->isCurrent($item)) aria-current="page" @endif>
              <x-icon :name="$item['icon']"/> <span>{{ $item['label'] }}</span>
              @if($badges[$loop->index])<span class="iis-nav-badge">{{ \App\Support\Khmer::digits($badges[$loop->index]) }}<span class="visually-hidden"> {{ __('unread') }}</span></span>@endif
            </a>
          @endforeach
        </div>
      </details>
    @endforeach
  </nav>
  <div class="iis-sidebar-foot">{{ __('Signed in as') }} {{ $user->role_label }}</div>
</aside>
