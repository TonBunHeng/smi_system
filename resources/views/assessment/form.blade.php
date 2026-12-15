<div class="iis-form">
  <x-field :label="__('Name')" for="name" name="name" required>
    <input class="iis-input" id="name" name="name" value="{{ old('name', $record->name) }}" maxlength="120" required>
  </x-field>
  <x-field :label="__('Description')" for="description" name="description" :help="__('Shown to supervisors when they score.')">
    <textarea class="iis-textarea" id="description" name="description" rows="2" maxlength="1000">{{ old('description', $record->description) }}</textarea>
  </x-field>
  <div class="iis-grid">
    <x-field :label="__('Maximum score')" for="max_score" name="max_score" required>
      <input class="iis-input" type="number" id="max_score" name="max_score" min="1" max="100" step="0.5" value="{{ old('max_score', $record->max_score) }}" required>
    </x-field>
    <x-field :label="__('Weight')" for="weight" name="weight" required :help="__('Relative importance in the grade.')">
      <input class="iis-input" type="number" id="weight" name="weight" min="1" max="100" step="1" value="{{ old('weight', $record->weight) }}" required>
    </x-field>
  </div>
  <div class="iis-check mb-2">
    <input type="hidden" name="active" value="0">
    <input type="checkbox" id="active" name="active" value="1" @checked(old('active', $record->active))>
    <label for="active">{{ __('Active (used in new evaluations)') }}</label>
  </div>
  @error('active')<div class="iis-error">{{ $message }}</div>@enderror
</div>
