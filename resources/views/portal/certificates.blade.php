@extends('layouts.app')
@section('title',__('Certificates'))
@section('content')
<section class="box">
@forelse($items as $cert)
  <div class="ledger">
    <div><strong>{{ $cert->details['intern'] }}</strong><p class="muted">{{ $cert->details['program'] }} · {{ $cert->created_at->format('Y-m-d') }}</p></div>
    <a class="btn-line" href="{{ route('certificates.print',$cert) }}">{{ __('View certificate') }}</a>
  </div>
@empty <p class="muted">{{ __('Certificates are issued when an internship is completed.') }}</p> @endforelse
{{ $items->links('pagination::bootstrap-5') }}
</section>
@endsection
