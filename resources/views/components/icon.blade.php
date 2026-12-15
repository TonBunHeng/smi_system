@props(['name','size'=>20])
<svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->merge(['class'=>'ico']) }}>
@switch($name)
@case('cap')<path d="M1 9l11-5 11 5-11 5zM5 11v6q7 5 14 0v-6m3-1v6"/>@break
@case('grid')<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>@break
@case('users')<circle cx="9" cy="8" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2m0-17a4 4 0 0 1 0 8m2 2a5 5 0 0 1 4 5v2"/>@break
@case('case')<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M2 12q10 4 20 0M12 13v3"/>@break
@case('shield')<path d="m12 2 9 4v5c0 6-5 9-9 11-4-2-9-5-9-11V6zM8 12l3 3 5-6"/>@break
@case('settings')<path d="M3 6h3m4 0h11M3 12h11m4 0h3M3 18h5m4 0h9"/><circle cx="8" cy="6" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="18" r="2"/>@break
@case('chart')<path d="M3 3v18h18M8 16v-5m5 5V5m5 11V8"/>@break
@case('menu')<path d="M3 6h18M3 12h18M3 18h18"/>@break
@case('close')<path d="m6 6 12 12M6 18 18 6"/>@break
@case('logout')<path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5m5-16 6 7-6 7M9 12h12"/>@break
@case('mail')<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/>@break
@case('arrow-right')<path d="M4 12h16m-6-6 6 6-6 6"/>@break
@case('edit')<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>@break
@case('trash')<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>@break
@case('lock')<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>@break
@case('refresh')<path d="M21 12a9 9 0 1 1-2.6-6.4M21 3v6h-6"/>@break
@case('search')<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>@break
@case('arrow-left')<path d="M19 12H5M12 19l-7-7 7-7"/>@break
@case('plus')<path d="M12 5v14M5 12h14"/>@break
@case('plus-circle')<circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/>@break
@case('chevron-left')<path d="m15 18-6-6 6-6"/>@break
@case('chevron-right')<path d="m9 18 6-6-6-6"/>@break
@case('chevron-down')<path d="m6 9 6 6 6-6"/>@break
@case('clock')<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>@break
@case('bell-off')<path d="M13.7 21a2 2 0 0 1-3.4 0M18.6 13A17.9 17.9 0 0 1 18 8M6.3 6.3A6 6 0 0 0 6 8c0 7-3 9-3 9h14M18 8a6 6 0 0 0-9.3-5M1 1l22 22"/>@break
@case('user-check')<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>@break
@case('calendar-check')<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/>@break
@case('file')<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/>@break
@case('building')<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>@break
@case('checks')<path d="M18 6 7 17l-5-5M22 10l-7.5 7.5L13 16"/>@break
@case('megaphone')<path d="M3 11v3a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12"/>@break
@case('bell')<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>@break
@case('alert')<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>@break
@case('download')<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>@break
@case('eye')<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>@break
@case('image')<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>@break
@endswitch
</svg>
