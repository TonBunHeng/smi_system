@use('App\Support\Khmer')
@use('App\Support\Status')
<x-app-layout :title="__('Internship Applications')">
<x-slot:header>
<x-page-header :title="__('Internship Applications')" :subtitle="__('Review applications sent from the student portal and the mobile app.')"/>
</x-slot:header>
<nav aria-label="{{ __('Application status') }}">
  <ul class="iis-tabs">
    @foreach(\App\Http\Controllers\ApplicationController::TABS as $value)
      <li><a href="{{ route('registrations.applications', ['tab' => $value]) }}" @if($tab === $value) aria-current="page" @endif>{{ Status::label($value) }}<span class="count">{{ Khmer::digits($counts[$value] ?? 0) }}</span></a></li>
    @endforeach
  </ul>
</nav>
<x-card flush>
  <x-slot:filters>
    <x-search-filter :placeholder="__('Student, student ID or program')" :keep="['tab']"/>
  </x-slot:filters>
  @php($fourth = $tab === 'cancelled' ? __('Reason') : ($tab === 'rejected' ? __('Decision') : __('Status')))
  <div class="iis-table-wrap">
    <table class="iis-table stack">
      <thead><tr>
        <th scope="col">{{ __('Student') }}</th><th scope="col">{{ __('Program') }}</th><th scope="col">{{ __('Applied on') }}</th>
        <th scope="col">{{ $fourth }}</th>
        <th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr></thead>
      <tbody>
      @forelse($rows as $r)
        <tr>
          <td data-label="{{ __('Student') }}"><a href="{{ route('placements.show', $r) }}">{{ $r->intern?->name }}</a><span class="sub">{{ collect([$r->intern?->student_id, $r->intern?->majorRecord?->name ?? $r->intern?->major])->filter()->implode(' · ') ?: $r->intern?->email }}</span></td>
          <td data-label="{{ __('Program') }}">{{ $r->program?->title }}<span class="sub">{{ $r->program?->company?->name }}</span></td>
          <td data-label="{{ __('Applied on') }}" class="text-nowrap">{{ Khmer::date($r->applied_at ?? $r->created_at) }}</td>
          <td data-label="{{ $fourth }}">
            @if($tab === 'cancelled')
              {{ $r->cancelled_reason ?: '—' }}@if($r->cancelled_at)<span class="sub">{{ Khmer::date($r->cancelled_at) }}</span>@endif
            @elseif($tab === 'rejected')
              @if($r->reviewer || $r->reviewed_at)
                {{ $r->reviewer?->name ?? __('Unknown') }}@if($r->reviewed_at)<span class="sub">{{ Khmer::date($r->reviewed_at) }}</span>@endif
              @else
                —
              @endif
            @else
              <x-status :value="$r->status"/>
            @endif
          </td>
          <td class="actions">
            @if($access['edit'])
              @if($tab === 'pending')
                <form method="post" action="{{ route('registrations.applications.review', $r) }}" class="d-inline">@csrf<button class="iis-btn iis-btn-secondary iis-btn-sm">{{ __('Start review') }}<span class="visually-hidden"> {{ $r->intern?->name }}</span></button></form>
              @endif
              @if(in_array($tab, ['pending', 'under_review', 'rejected']))
                <form method="post" action="{{ route('registrations.applications.approve', $r) }}" class="d-inline" data-confirm="{{ __('Approve the application of :name for :program?', ['name' => $r->intern?->name, 'program' => $r->program?->title]) }}">@csrf<button class="iis-btn iis-btn-sm">{{ __('Approve') }}<span class="visually-hidden"> {{ $r->intern?->name }}</span></button></form>
              @endif
              @if(in_array($tab, ['pending', 'under_review']))
                <x-reason-action :action="route('registrations.applications.reject', $r)" :label="__('Reject')" :subject="$r->intern?->name" :required="false"
                  :title="__('Reject application')" :message="__('The student is notified. The reason is kept with the application.')"/>
              @endif
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5"><x-empty :title="__('No applications in this list')"/></td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($rows->hasPages())
    <x-slot:footer>
      <span>{{ Khmer::digits(__('Showing :from–:to of :total', ['from' => $rows->firstItem(), 'to' => $rows->lastItem(), 'total' => $rows->total()])) }}</span>
      {{ $rows->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
</x-app-layout>
