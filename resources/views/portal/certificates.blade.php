@extends('layouts.app')
@use('App\Support\Khmer')
@php($me = auth()->user())
@section('title', $me->isAdministrator() ? __('Certificate Management') : __('Certificates'))
@section('page-head')
<x-page-header :title="$me->isAdministrator() ? __('Certificate Management') : __('Certificates')" :subtitle="__('Certificates are issued when an administrator verifies the completion of an internship.')">
  <x-slot:actions><a class="iis-btn iis-btn-secondary" href="{{ route('certificates.verify') }}" target="_blank" rel="noopener">{{ __('Public verification page') }}</a></x-slot:actions>
</x-page-header>
@endsection
@section('content')
<x-card flush>
  @unless($me->isStudent())
  <x-slot:filters>
    <x-search-filter :placeholder="__('Student, student ID or serial')">
      <div class="iis-field">
        <label for="filter-state">{{ __('Status') }}</label>
        <select class="iis-select" id="filter-state" name="state">
          <option value="">{{ __('All statuses') }}</option>
          <option value="valid" @selected(request('state') === 'valid')>{{ __('Valid') }}</option>
          <option value="revoked" @selected(request('state') === 'revoked')>{{ __('Revoked') }}</option>
        </select>
      </div>
    </x-search-filter>
  </x-slot:filters>
  @endunless
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Issued on') }}</th>
        <th scope="col">{{ __('Serial') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($items as $cert)
        <tr>
          <td data-label="{{ __('Student') }}">{{ $cert->details['intern'] }}<span class="sub">{{ $cert->registration?->intern?->student_id }}</span></td>
          <td data-label="{{ __('Program') }}">{{ $cert->details['program'] }}<span class="sub">{{ $cert->details['company'] }}</span></td>
          <td data-label="{{ __('Issued on') }}">{{ Khmer::date($cert->created_at) }}</td>
          <td data-label="{{ __('Serial') }}"><code class="small">{{ \Illuminate\Support\Str::limit($cert->serial, 13, '…') }}</code></td>
          <td data-label="{{ __('Status') }}">
            @if($cert->isValid())<x-status value="verified" :label="__('Valid')"/>@else<x-status value="revoked" :label="__('Revoked')"/><span class="sub">{{ Khmer::date($cert->revoked_at) }} · {{ $cert->revoker?->name }}</span>@endif
          </td>
          <td class="actions">
            <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('certificates.print', $cert) }}">{{ __('View') }}<span class="visually-hidden"> {{ $cert->details['intern'] }}</span></a>
            @if($me->isAdministrator() && $cert->isValid() && ($access['edit'] ?? false))
              <x-reason-action :action="route('certificates.revoke', $cert)" :label="__('Revoke')" :subject="$cert->details['intern']" :title="__('Revoke certificate')"
                :message="__('The certificate stays on record and the public check shows it as revoked. This cannot be undone.')"/>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6"><x-empty :title="__('No certificates yet')" :message="__('Certificates are issued when an administrator verifies the completion of an internship.')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($items->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $items->firstItem(), 'to' => $items->lastItem(), 'total' => $items->total()]) }}</span>
      {{ $items->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
@endsection
