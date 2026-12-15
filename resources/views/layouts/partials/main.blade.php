{{-- Main area: status messages, the page heading (header slot) and the page content (default slot). --}}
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
  @isset($header)
    {{ $header }}
  @else
    <x-page-header :title="$pageTitle"/>
  @endisset
  {{ $slot }}
</main>
