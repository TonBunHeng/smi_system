{{-- A button that opens a dialog asking for a reason, then posts it. Used for rejecting and cancelling. --}}
@props(['action', 'label', 'title' => null, 'message' => null, 'required' => true, 'tone' => 'danger', 'size' => 'sm', 'subject' => null])
@php($id = 'reason-'.substr(md5($action.$label), 0, 10))
<button type="button" class="iis-btn iis-btn-{{ $tone }} {{ $size ? 'iis-btn-'.$size : '' }}" data-dialog="{{ $id }}">{{ $label }}@if($subject)<span class="visually-hidden"> {{ $subject }}</span>@endif</button>
<dialog class="iis-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
  <form method="post" action="{{ $action }}">
    @csrf
    <h2 id="{{ $id }}-title">{{ $title ?? $label }}</h2>
    <div class="iis-dialog-body">
      @if($message)<p class="iis-help">{{ $message }}</p>@endif
      <label class="iis-label" for="{{ $id }}-reason">{{ __('Reason') }}@if($required) <span class="req" aria-hidden="true">*</span>@endif</label>
      <textarea class="iis-textarea" id="{{ $id }}-reason" name="reason" rows="3" maxlength="1000" @required($required)></textarea>
    </div>
    <div class="iis-form-actions">
      <button type="button" class="iis-btn iis-btn-secondary" data-close>{{ __('Back') }}</button>
      <button type="submit" class="iis-btn iis-btn-{{ $tone }}">{{ $label }}</button>
    </div>
  </form>
</dialog>
