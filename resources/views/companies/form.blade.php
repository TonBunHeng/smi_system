<div class="iis-form">
  <x-field :label="__('Company name')" for="c-name" name="name" required>
    <input class="iis-input" id="c-name" name="name" maxlength="180" value="{{ old('name', $record->name) }}" required>
  </x-field>
  <div class="iis-grid">
    <x-field :label="__('Industry')" for="c-industry" name="industry" required :help="__('Choose a listed industry or type a new one.')">
      <input class="iis-input" id="c-industry" name="industry" list="industry-list" maxlength="120" value="{{ old('industry', $record->industry) }}" required>
      <datalist id="industry-list">@foreach($industries as $industry)<option value="{{ $industry }}"></option>@endforeach</datalist>
    </x-field>
    <x-field :label="__('Status')" for="c-status" name="status" required>
      <select class="iis-select" id="c-status" name="status" required>
        @foreach(['active', 'pending', 'inactive'] as $status)<option value="{{ $status }}" @selected(old('status', $record->status) === $status)>{{ \App\Support\Status::label($status) }}</option>@endforeach
      </select>
    </x-field>
  </div>
  <div class="iis-grid">
    <x-field :label="__('Company email')" for="c-email" name="email">
      <input class="iis-input" type="email" id="c-email" name="email" maxlength="180" value="{{ old('email', $record->email) }}">
    </x-field>
    <x-field :label="__('Phone')" for="c-phone" name="phone">
      <input class="iis-input" type="tel" id="c-phone" name="phone" maxlength="40" value="{{ old('phone', $record->phone) }}">
    </x-field>
  </div>
  <div class="iis-grid">
    <x-field :label="__('Contact person')" for="c-contact" name="contact_name">
      <input class="iis-input" id="c-contact" name="contact_name" maxlength="150" value="{{ old('contact_name', $record->contact_name) }}">
    </x-field>
    <x-field :label="__('Contact email')" for="c-contact-email" name="contact_email">
      <input class="iis-input" type="email" id="c-contact-email" name="contact_email" maxlength="180" value="{{ old('contact_email', $record->contact_email) }}">
    </x-field>
  </div>
  <x-field :label="__('Address')" for="c-address" name="address">
    <input class="iis-input" id="c-address" name="address" maxlength="255" value="{{ old('address', $record->address) }}">
  </x-field>
  <div class="iis-grid">
    <x-field :label="__('Maximum students')" for="c-max" name="max_interns" :help="__('Leave empty for no limit.')">
      <input class="iis-input" type="number" min="0" id="c-max" name="max_interns" value="{{ old('max_interns', $record->max_interns) }}">
    </x-field>
    <x-field :label="__('Logo')" for="c-logo" name="logo" :help="__('JPG, PNG or WEBP, up to 2 MB.')">
      <input class="iis-input" type="file" id="c-logo" name="logo" accept=".jpg,.jpeg,.png,.webp">
    </x-field>
  </div>
  <x-field :label="__('Description')" for="c-description" name="description">
    <textarea class="iis-textarea" id="c-description" name="description" rows="3" maxlength="5000">{{ old('description', $record->description) }}</textarea>
  </x-field>
</div>
