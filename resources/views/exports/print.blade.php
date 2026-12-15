@use('App\Support\Khmer')
@php($institution = \App\Models\Setting::get('system_name'))
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title }} · {{ $institution }}</title>
  <link rel="stylesheet" href="{{ asset('css/iis.css') }}">
  <style>
    body { margin: 0; background: #fff; color: #263238; font: 12px/1.5 var(--iis-font); }
    .sheet { padding: 24px 28px; }
    .bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 28px; border-bottom: 1px solid #D9E0E5; background: #F4F6F8; }
    header.doc { display: flex; justify-content: space-between; gap: 16px; border-bottom: 2px solid #192D40; padding-bottom: 10px; margin-bottom: 12px; }
    header.doc h1 { margin: 0; font-size: 18px; color: #192D40; }
    header.doc p { margin: 2px 0 0; color: #56656F; }
    dl.filters { display: flex; flex-wrap: wrap; gap: 4px 18px; margin: 0 0 12px; }
    dl.filters div { display: flex; gap: 6px; } dl.filters dt { color: #56656F; font-weight: 500; } dl.filters dd { margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 5px 6px; border: 1px solid #D9E0E5; text-align: left; vertical-align: top; }
    th { background: #ECEFF2; font-weight: 600; }
    td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    tbody tr:nth-child(even) td { background: #FAFBFC; }
    footer.doc { margin-top: 12px; color: #56656F; font-size: 11px; }
    @page { size: A4 landscape; margin: 12mm; }
    @media print { .bar { display: none; } .sheet { padding: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }
  </style>
</head>
<body>
  <div class="bar">
    <span>{{ __('Use your browser’s print dialog and choose “Save as PDF”.') }}</span>
    <button type="button" class="iis-btn" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
  </div>
  <main class="sheet">
    <header class="doc">
      <div><h1>{{ $title }}</h1><p>{{ $institution }}</p></div>
      <p>{{ __('Generated on :date', ['date' => Khmer::datetime(now())]) }}<br>{{ auth()->user()->name }}</p>
    </header>
    @if($filters)
      <dl class="filters">@foreach($filters as $label => $value)<div><dt>{{ $label }}:</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
    @endif
    <table>
      <thead><tr>@foreach($headings as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
      <tbody>
        @php($count = 0)
        @foreach($rows as $row)
          @php($count++)
          <tr>@foreach($row as $cell)<td @class(['num' => is_int($cell) || is_float($cell)])>{{ is_int($cell) || is_float($cell) ? Khmer::digits($cell) : $cell }}</td>@endforeach</tr>
        @endforeach
        @if(! $count)<tr><td colspan="{{ count($headings) }}">{{ __('No records match these filters') }}</td></tr>@endif
      </tbody>
    </table>
    <footer class="doc">{{ trans_choice(':count row|:count rows', $count, ['count' => Khmer::digits($count)]) }}</footer>
  </main>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
