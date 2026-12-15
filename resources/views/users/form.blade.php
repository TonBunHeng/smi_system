@extends('layouts.app')
@php
  $editing = $user->exists;
  $title = $editing ? __('Edit user') : __('Add user');
@endphp
@section('title', $title)
@section('page-head')
<x-page-header :title="$title" :subtitle="$editing ? $user->name : __('Accounts created here are active immediately.')"/>
@endsection
@section('content')
<form method="post" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" enctype="multipart/form-data">
  @csrf
  @if($editing) @method('PUT') @endif
  <x-card :title="__('Account details')">
    <div class="iis-form-grid">
      <x-field :label="__('Full name')" for="name" name="name" required>
        <input class="iis-input" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="180" required autocomplete="off">
      </x-field>
      <x-field :label="__('Email')" for="email" name="email" required>
        <input class="iis-input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="180" required autocomplete="off">
      </x-field>
      <x-field :label="__('Role')" for="role" name="role" required>
        <select class="iis-select" id="role" name="role" required>
          <option value="">{{ __('Select role') }}</option>
          @foreach(\App\Enums\Role::assignableBy(auth()->user()->role) as $value)
            <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ \App\Enums\Role::labelFor($value) }}</option>
          @endforeach
        </select>
      </x-field>
      <x-field :label="__('Phone')" for="phone" name="phone">
        <input class="iis-input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="40" autocomplete="off">
      </x-field>
      <x-field :label="$editing ? __('New password') : __('Password')" for="password" name="password" :help="$editing ? __('Leave blank to keep the current password') : __('Leave blank to generate one; the user can set their own with the invitation email.')">
        <input class="iis-input" type="password" id="password" name="password" minlength="8" autocomplete="new-password">
      </x-field>
      <x-field :label="__('Photo')" for="avatar" name="avatar" :help="__('JPG or PNG, up to 2 MB.')">
        <input class="iis-input" type="file" id="avatar" name="avatar" accept="image/*">
      </x-field>
    </div>
  </x-card>
  <x-card :title="__('Academic details')" id="academic-details">
    <p class="iis-help mt-0 mb-3">{{ __('For student accounts only.') }}</p>
    <div class="iis-form-grid">
      <x-field :label="__('Student ID')" for="student_id" name="student_id">
        <input class="iis-input" id="student_id" name="student_id" value="{{ old('student_id', $user->student_id) }}" maxlength="40" autocomplete="off">
      </x-field>
      <x-field :label="__('Major')" for="major_id" name="major_id">
        <select class="iis-select" id="major_id" name="major_id">
          <option value="">{{ __('Not set') }}</option>
          @foreach($majors->groupBy(fn ($m) => $m->department->name) as $department => $list)
            <optgroup label="{{ $department }}">@foreach($list as $major)<option value="{{ $major->id }}" @selected(old('major_id', $user->major_id) == $major->id)>{{ $major->name }}</option>@endforeach</optgroup>
          @endforeach
        </select>
      </x-field>
      <x-field :label="__('Student group')" for="cohort_id" name="cohort_id" class="span-all" :help="__('A student in a group takes the group\'s major.')">
        <select class="iis-select" id="cohort_id" name="cohort_id">
          <option value="">{{ __('Not in a group') }}</option>
          @foreach($cohorts as $cohort)<option value="{{ $cohort->id }}" @selected(old('cohort_id', $user->cohort_id) == $cohort->id)>{{ $cohort->label }}</option>@endforeach
        </select>
      </x-field>
    </div>
  </x-card>
  <x-card :title="__('Access')">
    <div class="iis-form-grid">
      <div class="span-all">
        @if($editing)
          @if(in_array($user->status, ['active', 'inactive'], true))
            <label class="iis-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->isActive()))> {{ __('Active account') }}</label>
          @else
            <p class="iis-help">{{ __('Status') }}: <x-status :value="$user->status"/> — {{ __('Review account requests under Student Registrations.') }}</p>
          @endif
        @else
          <label class="iis-check"><input type="checkbox" name="send_invite" value="1" @checked(old('send_invite', true))> {{ __('Email an invitation') }}</label>
        @endif
      </div>
    </div>
    <x-slot:footer>
      <span></span>
      <div class="iis-actions">
        <a class="iis-btn iis-btn-secondary" href="{{ $editing ? route('users.show', $user) : route('users.index') }}">{{ __('Cancel') }}</a>
        <button class="iis-btn" type="submit">{{ $editing ? __('Save changes') : __('Create account') }}</button>
      </div>
    </x-slot:footer>
  </x-card>
</form>
@push('scripts')
<script>
// Academic details apply to students only.
(() => {
  const role = document.getElementById('role'), section = document.getElementById('academic-details');
  const sync = () => { section.hidden = role.value !== 'intern'; };
  role.addEventListener('change', sync); sync();
})();
</script>
@endpush
@endsection
