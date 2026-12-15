{{-- Main area: status messages, the page heading (header slot) and the page content (default slot). --}}
<main class="iis-content workspace" id="content" tabindex="-1">
  @if(session('success'))<div class="iis-alert iis-alert-success" role="status" data-autohide>{{ session('success') }}</div>@endif
  @if($errors->any())
    <div class="iis-alert iis-alert-danger" role="alert">
      @if($errors->count() === 1){{ $errors->first() }}@else<ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>@endif
    </div>
  @endif
  {{-- Only on the profile page; the profile also marks the address as not verified. --}}
  @if(request()->routeIs('profile.show') && ! $user->hasVerifiedEmail())
    <div class="iis-alert iis-alert-warning iis-alert-action" role="status">
      <p>
        <strong>{{ __('Email unverified') }}</strong>
        @if(session('verification_sent'))
          {{ __('We sent a verification link to :email. Open it to verify your address.', ['email' => $user->email]) }}
        @else
          {{ __('Verify :email so the system can send you password resets and notices.', ['email' => $user->email]) }}
        @endif
      </p>
      <form action="{{ route('verification.send') }}" method="post">@csrf<button class="iis-btn iis-btn-secondary iis-btn-sm">{{ session('verification_sent') ? __('Send again') : __('Send verification link') }}</button></form>
    </div>
  @endif
  @isset($header)
    {{ $header }}
  @else
    <x-page-header :title="$pageTitle"/>
  @endisset
  {{ $slot }}
</main>
