@extends('layouts.app')
@php use App\Support\Khmer; @endphp
@section('title', $user->name)
@section('page-head')
<x-page-header :title="$user->name" :subtitle="$user->role_label.' · '.$user->email">
  <x-slot:actions>
    @if($access['edit'])
      <a class="iis-btn iis-btn-secondary" href="{{ route('users.edit', $user) }}">{{ __('Edit') }}</a>
      @if(! $user->is(auth()->user()) && in_array($user->status, ['active', 'inactive'], true))
        <form method="post" action="{{ route('users.suspend', $user) }}" data-confirm="{{ $user->isActive() ? __('Deactivate this account? The user will be signed out of the mobile app and cannot sign in.') : __('Reactivate this account?') }}">
          @csrf<button class="iis-btn {{ $user->isActive() ? 'iis-btn-danger' : '' }}">{{ $user->isActive() ? __('Deactivate') : __('Reactivate') }}</button>
        </form>
      @endif
    @endif
  </x-slot:actions>
</x-page-header>
@endsection
@section('content')
<div class="iis-grid" style="--cols:2">
  <x-card :title="__('Account details')">
    <dl class="iis-dl">
      <dt>{{ __('Status') }}</dt><dd><x-status :value="$user->status"/></dd>
      <dt>{{ __('Role') }}</dt><dd>{{ $user->role_label }}</dd>
      <dt>{{ __('Email') }}</dt><dd>{{ $user->email }} @unless($user->hasVerifiedEmail())<span class="iis-badge tone-warning">{{ __('Unverified') }}</span>@endunless</dd>
      <dt>{{ __('Phone') }}</dt><dd>{{ $user->phone ?: '—' }}</dd>
      @if($user->isStudent())
        <dt>{{ __('Student ID') }}</dt><dd>{{ $user->student_id ?: '—' }}</dd>
        <dt>{{ __('Department') }}</dt><dd>{{ $user->department?->name ?? '—' }}</dd>
        <dt>{{ __('Major') }}</dt><dd>{{ $user->major ?: '—' }}</dd>
        <dt>{{ __('Student group') }}</dt><dd>@if($user->cohort && auth()->user()->hasPermission('academics'))<a href="{{ route('student-groups.show', $user->cohort) }}">{{ $user->cohort->label }}</a>@else{{ $user->cohort?->label ?? '—' }}@endif</dd>
      @endif
      <dt>{{ __('Account created') }}</dt><dd>{{ Khmer::date($user->created_at) }}</dd>
      <dt>{{ __('Last login') }}</dt><dd>{{ Khmer::lastSeen($user->last_login_at) }}</dd>
    </dl>
  </x-card>
  <x-card :title="$user->isSupervisor() ? __('Supervised placements') : __('Internship placements')" flush>
    @if($placements->isEmpty())
      <x-empty :title="__('No placements')"/>
    @else
      <div class="iis-table-wrap">
        <table class="iis-table">
          <thead><tr><th scope="col">{{ $user->isSupervisor() ? __('Student') : __('Program') }}</th><th scope="col">{{ __('Company') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
          <tbody>
          @foreach($placements as $placement)
            <tr>
              <td>{{ $user->isSupervisor() ? $placement->intern?->name : $placement->program?->title }}@if($user->isSupervisor())<span class="sub">{{ $placement->program?->title }}</span>@endif</td>
              <td>{{ $placement->program?->company?->name ?? '—' }}</td>
              <td><x-status :value="$placement->status"/></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-card>
</div>
@endsection
