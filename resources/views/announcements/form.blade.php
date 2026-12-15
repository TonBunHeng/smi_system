@use('App\Models\Announcement')
@php
  $delivered = (bool) $record->notified_at;
  $publish = old('publish', match ($record->exists ? $record->state() : 'published') { 'draft' => 'draft', 'scheduled' => 'later', default => 'now' });
  $at = old('published_at', $record->published_at?->timezone(config('iis.timezone'))->format('Y-m-d\TH:i'));
@endphp
<div class="iis-form">
  <x-field :label="__('Title')" for="title" name="title" required>
    <input class="iis-input" id="title" name="title" value="{{ old('title', $record->title) }}" maxlength="180" required>
  </x-field>
  <x-field :label="__('Message')" for="body" name="body" required>
    <textarea class="iis-textarea" id="body" name="body" rows="6" maxlength="5000" required>{{ old('body', $record->body) }}</textarea>
  </x-field>
  @if($delivered)
    <input type="hidden" name="audience" value="{{ $record->audience }}"><input type="hidden" name="publish" value="now">
    <p class="iis-help">{{ __('This announcement has been sent. You can correct the text; the audience and publication time stay the same.') }}</p>
  @else
    <x-field :label="__('Audience')" for="audience" name="audience" required>
      <select class="iis-select" id="audience" name="audience" required>
        @foreach(Announcement::AUDIENCES as $key => $label)<option value="{{ $key }}" @selected(old('audience', $record->audience) === $key)>{{ __($label) }}</option>@endforeach
      </select>
    </x-field>
    <fieldset class="iis-field">
      <legend>{{ __('Publication') }}</legend>
      @foreach(['now' => __('Publish now'), 'later' => __('Schedule for later'), 'draft' => __('Save as draft')] as $value => $label)
        <div class="iis-check"><input type="radio" id="publish-{{ $value }}" name="publish" value="{{ $value }}" @checked($publish === $value)><label for="publish-{{ $value }}">{{ $label }}</label></div>
      @endforeach
      @error('publish')<div class="iis-error">{{ $message }}</div>@enderror
    </fieldset>
    <x-field :label="__('Publication time (Cambodia)')" for="published_at" name="published_at" :help="__('Used only when the announcement is scheduled.')">
      <input class="iis-input" type="datetime-local" id="published_at" name="published_at" value="{{ $at }}">
    </x-field>
  @endif
</div>
