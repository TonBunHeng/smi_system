<x-app-layout :title="__('Excel / CSV import')">
<x-slot:header>
<x-page-header :title="__('Excel / CSV import')" :subtitle="__('Add many students or companies at once from a spreadsheet.')"/>
</x-slot:header>
<div class="iis-alert iis-alert-info" role="note">
  <span>{{ __('Imported records wait for approval. After approval, students set their own password with Forgot password.') }}</span>
</div>
<div class="iis-grid">
  @foreach($fields as $type => $columns)
    @php($label = $type === 'students' ? __('Students') : __('Companies'))
    <x-card :title="$label">
      <p class="iis-help mt-0">{{ $type === 'students' ? __('Each row becomes a student account awaiting approval.') : __('Each row becomes a partner company awaiting approval.') }}</p>
      <table class="iis-table iis-table-compact mb-3">
        <caption class="visually-hidden">{{ __('Columns for :type', ['type' => $label]) }}</caption>
        <thead><tr><th scope="col">{{ __('Column') }}</th><th scope="col">{{ __('Value') }}</th></tr></thead>
        <tbody>
          @foreach($columns as $column)
            <tr><th scope="row"><code>{{ $column }}</code></th><td>{{ in_array($column, $required[$type], true) ? __('Required') : __('Optional') }}</td></tr>
          @endforeach
        </tbody>
      </table>
      @if($can[$type])
        <form method="post" enctype="multipart/form-data" action="{{ route('imports.store') }}" class="iis-form">
          @csrf
          <input type="hidden" name="type" value="{{ $type }}">
          <x-field :label="__('Spreadsheet')" :for="'sheet-'.$type" :name="old('type') === $type ? 'sheet' : null" required :help="__('XLSX or CSV, up to 5 MB and 500 rows. The first row must match the template.')">
            <input class="iis-input" type="file" id="sheet-{{ $type }}" name="sheet" accept=".xlsx,.csv" required aria-describedby="sheet-{{ $type }}-help">
          </x-field>
          <div class="iis-actions">
            <a class="iis-btn iis-btn-secondary" href="{{ route('imports.template', $type) }}"><x-icon name="download" :size="14"/> {{ __('Download template') }}</a>
            <button class="iis-btn" type="submit">{{ __('Import :type', ['type' => $label]) }}</button>
          </div>
        </form>
      @else
        <p class="iis-help">{{ __('You do not have permission to add :type.', ['type' => $label]) }}</p>
        <a class="iis-btn iis-btn-secondary" href="{{ route('imports.template', $type) }}"><x-icon name="download" :size="14"/> {{ __('Download template') }}</a>
      @endif
    </x-card>
  @endforeach
</div>
</x-app-layout>
