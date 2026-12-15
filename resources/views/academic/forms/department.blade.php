<div class="iis-form">
  <x-field :label="__('Name')" for="name" name="name" required>
    <input class="iis-input" id="name" name="name" value="{{ old('name', $record->name) }}" maxlength="90" required>
  </x-field>
  <x-field :label="__('Code')" for="code" name="code" :help="__('Optional short code, unique across departments.')">
    <input class="iis-input" id="code" name="code" value="{{ old('code', $record->code) }}" maxlength="20">
  </x-field>
</div>
