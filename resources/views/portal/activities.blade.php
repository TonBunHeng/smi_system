@extends('layouts.app')
@section('title',__('Activity log'))
@section('content')
<form method="get" class="mod-toolbar">
<select name="action" aria-label="{{ __('Action') }}" onchange="this.form.submit()"><option value="">{{ __('All actions') }}</option>
@foreach($actions as $action)<option value="{{ $action }}" @selected(request('action')===$action)>{{ __($action) }}</option>@endforeach</select>
</form>
<section class="box">
@forelse($items as $item)
  <div class="ledger"><strong>{{ $item->actor?->name ?? ($item->actor_id ? '#'.$item->actor_id : __('System')) }}</strong><span>{{ __($item->action) }} · {{ __($item->subject) }} #{{ $item->reference }}</span><time class="muted">{{ $item->created_at->timezone(config('iis.timezone'))->format('d/m/Y H:i') }}</time></div>
@empty <p class="muted">{{ __('No data.') }}</p> @endforelse
{{ $items->links('pagination::bootstrap-5') }}
</section>
@endsection
