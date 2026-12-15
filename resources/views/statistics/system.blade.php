@use('App\Support\Khmer')
@use('App\Support\Status')
@use('App\Enums\Role')
<x-app-layout :title="__('System Statistics')">
<x-slot:header>
<x-page-header :title="__('System Statistics')" :subtitle="__('Accounts, records and storage in the system today.')"/>
</x-slot:header>
@php
  $n = fn ($v) => Khmer::digits(number_format($v));
  $mb = fn ($bytes) => match (true) {
      $bytes >= 1048576 => Khmer::digits(number_format($bytes / 1048576, 1)).' MB',
      $bytes >= 1024 => Khmer::digits(number_format($bytes / 1024)).' KB',
      default => Khmer::digits(number_format($bytes)).' B',
  };
  $statuses = ['active', 'pending', 'inactive', 'rejected'];
  $max = max(1, $monthly->max('value'));
@endphp
<div class="iis-stats iis-stats-4">
  <x-stat :label="__('User accounts')" :value="$n($roles->flatten()->sum())"/>
  <x-stat :label="__('Signed in during the last 30 days')" :value="$n($signins)" tone="navy"/>
  <x-stat :label="__('Logged actions in the last 30 days')" :value="$n($activity)" tone="info"/>
  <x-stat :label="__('Stored documents')" :value="$mb($storage)"/>
</div>
<div class="iis-grid iis-grid-aside">
  <div class="iis-stack">
    <x-card :title="__('Accounts by role and status')" flush>
      <div class="iis-table-wrap">
        <table class="iis-table">
          <thead><tr><th scope="col">{{ __('Role') }}</th>@foreach($statuses as $s)<th scope="col" class="num">{{ Status::label($s) }}</th>@endforeach<th scope="col" class="num">{{ __('Total') }}</th></tr></thead>
          <tbody>
          @foreach(Role::cases() as $role)
            @php($counts = $roles->get($role->value, collect()))
            <tr><th scope="row">{{ $role->label() }}</th>@foreach($statuses as $s)<td class="num">{{ $n($counts[$s] ?? 0) }}</td>@endforeach<td class="num"><strong>{{ $n($counts->sum()) }}</strong></td></tr>
          @endforeach
          </tbody>
        </table>
      </div>
    </x-card>
    <x-card :title="__('Records')" flush>
      <div class="iis-table-wrap">
        <table class="iis-table">
          <colgroup><col><col class="iis-col-num"><col class="iis-col-num"></colgroup>
          <thead><tr><th scope="col">{{ __('Record') }}</th><th scope="col" class="num">{{ __('Total') }}</th><th scope="col" class="num">{{ __('Deleted (restorable)') }}</th></tr></thead>
          <tbody>
          @foreach($records as $label => $count)
            <tr><th scope="row">{{ __($label) }}</th><td class="num">{{ $n($count) }}</td><td class="num">{{ isset($deleted[$label]) ? $n($deleted[$label]) : '—' }}</td></tr>
          @endforeach
          <tr><th scope="row">{{ __('Users') }}</th><td class="num">{{ $n($roles->flatten()->sum()) }}</td><td class="num">{{ $n($deleted['Users']) }}</td></tr>
          </tbody>
        </table>
      </div>
    </x-card>
  </div>
  <div class="iis-stack">
    <x-card :title="__('New accounts per month')">
      <ul class="iis-bars">
        @foreach($monthly as $month)
          <li><span>{{ $month['label'] }}</span><span class="iis-progress" aria-hidden="true"><span style="width: {{ round($month['value'] / $max * 100) }}%"></span></span><span class="num">{{ $n($month['value']) }}</span></li>
        @endforeach
      </ul>
    </x-card>
    @if($backups !== null)
      <x-card :title="__('Backups')">
        @if($backups->isEmpty())
          <p class="iis-help mb-0">{{ __('No backup has been made yet. Run php artisan iis:backup or schedule it.') }}</p>
        @else
          <dl class="iis-dl">
            <dt>{{ __('Latest backup') }}</dt><dd>{{ Khmer::datetime(\Carbon\Carbon::createFromTimestamp($backups->first()['time'])) }}</dd>
            <dt>{{ __('Backups kept') }}</dt><dd>{{ $n($backups->count()) }}</dd>
            <dt>{{ __('Total size') }}</dt><dd>{{ $mb($backups->sum('size')) }}</dd>
          </dl>
        @endif
      </x-card>
    @endif
  </div>
</div>
</x-app-layout>
