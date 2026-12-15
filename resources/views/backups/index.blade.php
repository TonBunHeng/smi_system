@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Http\Controllers\BackupController')
@section('title', __('Backup & Data Management'))
@section('page-head')
<x-page-header :title="__('Backup & Data Management')" :subtitle="__('Database backups and records that were deleted but kept for the history.')"/>
@endsection
@section('content')
@php
  $mb = fn ($bytes) => Khmer::digits(number_format($bytes / 1048576, 2)).' MB';
@endphp
<nav aria-label="{{ __('Section') }}">
  <ul class="iis-tabs">
    <li><a href="{{ route('backups.index') }}" @if(! $type) aria-current="page" @endif>{{ __('Backups') }}<span class="count">{{ Khmer::digits($backups->count()) }}</span></a></li>
    @foreach(BackupController::RESTORABLE as $key => $restorable)
      <li><a href="{{ route('backups.index', ['deleted' => $key]) }}" @if($type === $key) aria-current="page" @endif>{{ __('Deleted') }}: {{ __($restorable[1]) }}<span class="count">{{ Khmer::digits($counts[$key]) }}</span></a></li>
    @endforeach
  </ul>
</nav>

@if(! $type)
<div class="iis-grid iis-grid-aside">
  <x-card :title="__('Backups')" flush>
    <x-slot:actions>
      <form method="post" action="{{ route('backups.store') }}">@csrf<button class="iis-btn iis-btn-sm"><x-icon name="plus" :size="14"/> {{ __('Create backup now') }}</button></form>
    </x-slot:actions>
    @error('backup')<div class="iis-alert iis-alert-danger m-3">{{ $message }}</div>@enderror
    @if($backups->isEmpty())
      <x-empty :title="__('No backups yet')" :message="__('Create the first backup now. A backup also runs every night at 01:00.')"/>
    @else
      <div class="iis-table-wrap">
        <table class="iis-table stack">
          <thead><tr><th scope="col">{{ __('File') }}</th><th scope="col">{{ __('Created') }}</th><th scope="col" class="num">{{ __('Size') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
          <tbody>
          @foreach($backups as $file)
            <tr>
              <td data-label="{{ __('File') }}"><code>{{ $file['name'] }}</code></td>
              <td data-label="{{ __('Created') }}" class="text-nowrap">{{ Khmer::datetime(\Carbon\Carbon::createFromTimestamp($file['modified'])) }}</td>
              <td data-label="{{ __('Size') }}" class="num">{{ $mb($file['size']) }}</td>
              <td class="actions">
                <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('backups.download', $file['name']) }}"><x-icon name="download" :size="14"/> {{ __('Download') }}</a>
                @if($backups->count() > 1)
                  <form method="post" action="{{ route('backups.destroy', $file['name']) }}" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $file['name']]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}</button></form>
                @endif
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-card>
  <x-card :title="__('How backups work')">
    <ul class="iis-plain-list">
      <li>{{ __('A backup of the whole database runs every night at 01:00 (Cambodia time). The 14 most recent nightly backups are kept.') }}</li>
      <li>{{ __('Backups are stored privately on the server. Download them regularly and keep a copy in a safe place.') }}</li>
      <li>{{ __('Uploaded files (documents, CVs, photos) are not in the database backup. Copy the storage folder as well.') }}</li>
      <li>{{ __('To restore, a system administrator loads the SQL file into an empty database on the server, as described in the deployment guide.') }}</li>
    </ul>
  </x-card>
</div>
@else
<x-card flush>
  @if($deleted->isEmpty())
    <x-empty :title="__('Nothing has been deleted')"/>
  @else
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Deleted on') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
        @foreach($deleted as $record)
          @php
            [$name, $detail] = match ($type) {
              'users' => [$record->name, $record->email.' · '.$record->role_label],
              'companies' => [$record->name, $record->industry],
              'programs' => [$record->title, $record->company?->name],
              'registrations' => [$record->intern?->name, $record->program?->title],
              'documents' => [$record->name, $record->registration?->intern?->name],
            };
          @endphp
          <tr>
            <td data-label="{{ __('Record') }}">{{ $name }}<span class="sub">{{ $detail }}</span></td>
            <td data-label="{{ __('Deleted on') }}" class="text-nowrap">{{ Khmer::datetime($record->deleted_at) }}</td>
            <td class="actions">
              <form method="post" action="{{ route('deleted.restore', [$type, $record->id]) }}" class="d-inline">@csrf<button class="iis-btn iis-btn-secondary iis-btn-sm">{{ __('Restore') }}<span class="visually-hidden"> {{ $name }}</span></button></form>
              @if($type === 'documents')
                <form method="post" action="{{ route('deleted.purge', $record->id) }}" class="d-inline" data-confirm="{{ __('Delete :name permanently? The file cannot be recovered.', ['name' => $name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete permanently') }}<span class="visually-hidden"> {{ $name }}</span></button></form>
              @endif
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @endif
  @if($deleted->hasPages())
    <x-slot:footer>
      <span>{{ __('Showing :from–:to of :total', ['from' => $deleted->firstItem(), 'to' => $deleted->lastItem(), 'total' => $deleted->total()]) }}</span>
      {{ $deleted->links('pagination::bootstrap-5') }}
    </x-slot:footer>
  @endif
</x-card>
@endif
@endsection
