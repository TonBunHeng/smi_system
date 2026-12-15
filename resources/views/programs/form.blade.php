<div class="iis-form">
  <x-field :label="__('Program name')" for="p-title" name="title" required>
    <input class="iis-input" id="p-title" name="title" maxlength="180" value="{{ old('title', $record->title) }}" required>
  </x-field>
  <div class="iis-grid">
    <x-field :label="__('Company')" for="p-company" name="company_id" required>
      <select class="iis-select" id="p-company" name="company_id" required>
        <option value="">{{ __('Select company') }}</option>
        @foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $record->company_id) === (string) $company->id)>{{ $company->name }}@if($company->status !== 'active') ({{ \App\Support\Status::label($company->status) }})@endif</option>@endforeach
      </select>
    </x-field>
    <x-field :label="__('Department')" for="p-department" name="department">
      <input class="iis-input" id="p-department" name="department" list="department-list" maxlength="120" value="{{ old('department', $record->department) }}">
      <datalist id="department-list">@foreach($departments as $department)<option value="{{ $department }}"></option>@endforeach</datalist>
    </x-field>
  </div>
  <div class="iis-grid">
    <x-field :label="__('Start date')" for="p-start" name="start_date" required>
      <input class="iis-input" type="date" id="p-start" name="start_date" value="{{ old('start_date', $record->start_date ? \Illuminate\Support\Carbon::parse($record->start_date)->toDateString() : '') }}" required>
    </x-field>
    <x-field :label="__('End date')" for="p-end" name="end_date" required :help="__('Students can apply until this date while the program is open.')">
      <input class="iis-input" type="date" id="p-end" name="end_date" value="{{ old('end_date', $record->end_date ? \Illuminate\Support\Carbon::parse($record->end_date)->toDateString() : '') }}" required>
    </x-field>
  </div>
  <div class="iis-grid">
    <x-field :label="__('Slots')" for="p-slots" name="slots" required :help="__('Number of students the program can place.')">
      <input class="iis-input" type="number" min="1" max="1000" id="p-slots" name="slots" value="{{ old('slots', $record->slots) }}" required>
    </x-field>
    <x-field :label="__('Schedule')" for="p-type" name="employment_type" required>
      <select class="iis-select" id="p-type" name="employment_type" required>
        @foreach(['full_time' => __('Full time'), 'part_time' => __('Part time')] as $value => $label)<option value="{{ $value }}" @selected(old('employment_type', $record->employment_type) === $value)>{{ $label }}</option>@endforeach
      </select>
    </x-field>
  </div>
  <x-field :label="__('Status')" for="p-status" name="status" required :help="__('Only open programs are shown to students.')">
    <select class="iis-select" id="p-status" name="status" required>
      @foreach(['draft', 'open', 'closed'] as $status)<option value="{{ $status }}" @selected(old('status', $record->status) === $status)>{{ \App\Support\Status::label($status) }}</option>@endforeach
    </select>
  </x-field>
  <x-field :label="__('Description')" for="p-description" name="description">
    <textarea class="iis-textarea" id="p-description" name="description" rows="4" maxlength="5000">{{ old('description', $record->description) }}</textarea>
  </x-field>
</div>
