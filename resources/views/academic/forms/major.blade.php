<div class="iis-form">
  <x-field :label="__('Department')" for="department_id" name="department_id" required>
    <select class="iis-select" id="department_id" name="department_id" required>
      <option value="">{{ __('Select department') }}</option>
      @foreach($departments as $department)<option value="{{ $department->id }}" @selected(old('department_id', $record->department_id) == $department->id)>{{ $department->name }}</option>@endforeach
    </select>
  </x-field>
  <x-field :label="__('Name')" for="name" name="name" required>
    <input class="iis-input" id="name" name="name" value="{{ old('name', $record->name) }}" maxlength="90" required>
  </x-field>
  <x-field :label="__('Code')" for="code" name="code">
    <input class="iis-input" id="code" name="code" value="{{ old('code', $record->code) }}" maxlength="20">
  </x-field>
</div>
