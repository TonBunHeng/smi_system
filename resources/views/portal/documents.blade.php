@extends('layouts.app')
@use('App\Support\Khmer')
@use('App\Support\Status')
@use('App\Models\Document')
@php
  $me = auth()->user();
  $active = $placements->filter->isActive();
  $canUpload = $active->isNotEmpty() && ($access['create'] ?? false);
  $canReview = ! $me->isStudent() && ($me->isAdministrator() ? ($access['edit'] ?? false) : $me->hasPermission('documents', 'edit'));
@endphp
@section('title', $me->isAdministrator() ? __('Document Management') : __('Documents'))
@section('page-head')
<x-page-header :title="$me->isAdministrator() ? __('Document Management') : __('Documents')" :subtitle="__('Internship agreements, request letters, CVs and other files for each placement. Files are private.')">
  @if($canUpload)
    <x-slot:actions>
      <button type="button" class="iis-btn" data-dialog="upload-dialog"><x-icon name="plus" :size="16"/> {{ __('Upload a document') }}</button>
    </x-slot:actions>
  @endif
</x-page-header>
@endsection
@section('content')
  <x-card flush>
    <x-slot:filters>
      <x-search-filter :placeholder="$me->isStudent() ? __('File name') : __('File name, student name or ID')">
        <div class="iis-field">
          <label for="filter-kind">{{ __('Type') }}</label>
          <select class="iis-select" id="filter-kind" name="kind">
            <option value="">{{ __('All types') }}</option>
            @foreach(Document::KINDS as $key => $label)<option value="{{ $key }}" @selected(request('kind') === $key)>{{ __($label) }}</option>@endforeach
          </select>
        </div>
        <div class="iis-field">
          <label for="filter-status">{{ __('Status') }}</label>
          <select class="iis-select" id="filter-status" name="status">
            <option value="">{{ __('All statuses') }}</option>
            @foreach(['submitted', 'verified', 'rejected'] as $value)<option value="{{ $value }}" @selected(request('status') === $value)>{{ Status::label($value) }}</option>@endforeach
          </select>
        </div>
      </x-search-filter>
    </x-slot:filters>
    <div class="iis-table-wrap">
      <table class="iis-table stack">
        <thead><tr>
          <th scope="col">{{ __('Document') }}</th>@unless($me->isStudent())<th scope="col">{{ __('Student') }}</th>@endunless
          <th scope="col">{{ __('Uploaded') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="actions"><span class="visually-hidden">{{ __('Actions') }}</span></th>
        </tr></thead>
        <tbody>
        @forelse($documents as $doc)
          @php($p = $doc->registration)
          <tr>
            <td data-label="{{ __('Document') }}"><a href="{{ route('documents.download', $doc) }}">{{ $doc->name }}</a><span class="sub">{{ __(Document::KINDS[$doc->kind] ?? $doc->kind) }}</span></td>
            @unless($me->isStudent())<td data-label="{{ __('Student') }}">{{ $p->intern->name }}<span class="sub">{{ $p->program->title }}</span></td>@endunless
            <td data-label="{{ __('Uploaded') }}">{{ Khmer::date($doc->created_at) }}<span class="sub">{{ $doc->uploader?->name }}</span></td>
            <td data-label="{{ __('Status') }}"><x-status :value="$doc->status"/>@if($doc->review_note)<span class="sub">{{ $doc->review_note }}</span>@endif</td>
            <td class="actions">
              <a class="iis-btn iis-btn-secondary iis-btn-sm" href="{{ route('documents.download', $doc) }}"><x-icon name="download" :size="14"/> {{ __('Download') }}<span class="visually-hidden"> {{ $doc->name }}</span></a>
              @if($canReview && $doc->status !== 'verified')
                <form method="post" action="{{ route('documents.review', $doc) }}" class="d-inline">@csrf<input type="hidden" name="status" value="verified"><button class="iis-btn iis-btn-sm">{{ __('Verify') }}<span class="visually-hidden"> {{ $doc->name }}</span></button></form>
              @endif
              @if($canReview && $doc->status === 'submitted')
                <x-reason-action :action="route('documents.review', $doc).'?status=rejected'" :label="__('Reject')" :subject="$doc->name" :required="false" :title="__('Reject document')" :message="__('The student is notified and can upload a corrected file.')"/>
              @endif
              @if(($access['delete'] ?? false) && ($doc->uploaded_by === $me->id || $me->isAdministrator()) && $p->isActive() && ($doc->status !== 'verified' || $me->isAdministrator()))
                <form action="{{ route('documents.destroy', $doc) }}" method="post" class="d-inline" data-confirm="{{ __('Delete :name?', ['name' => $doc->name]) }}">@csrf @method('DELETE')<button class="iis-btn iis-btn-danger iis-btn-sm">{{ __('Delete') }}<span class="visually-hidden"> {{ $doc->name }}</span></button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5"><x-empty :title="__('No documents')" :message="$canUpload ? __('Upload the first document.') : null"/></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($documents->hasPages())
      <x-slot:footer>
        <span>{{ __('Showing :from–:to of :total', ['from' => $documents->firstItem(), 'to' => $documents->lastItem(), 'total' => $documents->total()]) }}</span>
        {{ $documents->links('pagination::bootstrap-5') }}
      </x-slot:footer>
    @endif
  </x-card>

  @if($canUpload)
  <dialog class="iis-dialog" id="upload-dialog" aria-labelledby="upload-title" @if($errors->hasAny(['registration_id', 'kind', 'file'])) data-open @endif>
  <form method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data">
    @csrf
    <h2 id="upload-title">{{ __('Upload a document') }}</h2>
    <div class="iis-dialog-body">
      <x-field :label="__('Placement')" for="registration_id" name="registration_id" required>
        <select class="iis-select" id="registration_id" name="registration_id" required>
          @if($active->count() > 1)<option value="">{{ __('Select') }}</option>@endif
          @foreach($active as $p)<option value="{{ $p->id }}" @selected(old('registration_id', request('assignment')) == $p->id)>{{ $me->isStudent() ? $p->program->title : $p->intern->name.' · '.$p->program->title }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('Type')" for="kind" name="kind" required>
        <select class="iis-select" id="kind" name="kind" required>
          @foreach(Document::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ __($label) }}</option>@endforeach
        </select>
      </x-field>
      <x-field :label="__('File')" for="file" name="file" required :help="__('PDF, DOCX, DOC, JPG or PNG, up to 5 MB.')">
        <input class="iis-input" type="file" id="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
      </x-field>
    </div>
    <div class="iis-form-actions">
      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
      <button class="iis-btn" type="submit">{{ __('Upload') }}</button>
    </div>
  </form>
  </dialog>
  @endif
@endsection
