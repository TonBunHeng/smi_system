<label>{{ __('Assignment') }}
<select name="registration_id" required>
<option value="">{{ __('Select') }}</option>
@foreach($placements->where('status','approved') as $p)
<option value="{{ $p->id }}" @selected(old('registration_id',request('assignment'))==$p->id)>{{ $p->label }}</option>
@endforeach
</select></label>
