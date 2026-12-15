<x-app-layout :title="__('Attendance')">
<form method="post" action="{{ request()->fullUrl() }}" class="box text-center">
@csrf <h2>{{ $placement->label }}</h2>
<button class="btn-blue">{{ $action==='in'?__('Check in'):__('Check out') }}</button>
</form>
</x-app-layout>
