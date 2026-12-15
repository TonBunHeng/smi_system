<div class="iis-form">
  <x-field :label="__('Name')" for="name" name="name" required :help="__('For example 2026-2027.')">
    <input class="iis-input" id="name" name="name" value="{{ old('name', $record->name) }}" maxlength="90" required>
  </x-field>
  <div class="iis-form-grid">
    <x-field :label="__('Starts on')" for="starts_on" name="starts_on">
      <input class="iis-input" type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', $record->starts_on?->format('Y-m-d')) }}">
    </x-field>
    <x-field :label="__('Ends on')" for="ends_on" name="ends_on">
      <input class="iis-input" type="date" id="ends_on" name="ends_on" value="{{ old('ends_on', $record->ends_on?->format('Y-m-d')) }}">
    </x-field>
  </div>
  <label class="iis-check"><input type="checkbox" name="is_current" value="1" @checked(old('is_current', $record->is_current))> {{ __('Current academic year') }}</label>
</div>
