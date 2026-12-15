<div class="iis-form">
  <x-field :label="__('Academic year')" for="academic_year_id" name="academic_year_id" required>
    <select class="iis-select" id="academic_year_id" name="academic_year_id" required>
      <option value="">{{ __('Select academic year') }}</option>
      @foreach($years as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $record->academic_year_id) == $year->id)>{{ $year->name }}@if($year->is_current) ({{ __('current') }})@endif</option>@endforeach
    </select>
  </x-field>
  <x-field :label="__('Major')" for="major_id" name="major_id" required>
    <select class="iis-select" id="major_id" name="major_id" required>
      <option value="">{{ __('Select major') }}</option>
      @foreach($majors->groupBy(fn ($m) => $m->department->name) as $department => $list)
        <optgroup label="{{ $department }}">
          @foreach($list as $major)<option value="{{ $major->id }}" @selected(old('major_id', $record->major_id) == $major->id)>{{ $major->name }}</option>@endforeach
        </optgroup>
      @endforeach
    </select>
  </x-field>
  <div class="iis-form-grid">
    <x-field :label="__('Semester')" for="semester" name="semester" required>
      <input class="iis-input" id="semester" name="semester" value="{{ old('semester', $record->semester) }}" maxlength="20" required>
    </x-field>
    <x-field :label="__('Batch / group')" for="batch" name="batch" required>
      <input class="iis-input" id="batch" name="batch" value="{{ old('batch', $record->batch) }}" maxlength="90" required>
    </x-field>
  </div>
</div>
