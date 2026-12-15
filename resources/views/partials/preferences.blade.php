<form method="post" action="{{ route('preferences') }}" class="preferences">
  @csrf
  <button name="language" value="{{ app()->getLocale()==='km'?'en':'km' }}">{{ app()->getLocale()==='km'?'English':'ខ្មែរ' }}</button>
  <button name="theme" value="{{ session('theme')==='dark'?'light':'dark' }}">{{ session('theme')==='dark'?__('Light mode'):__('Dark mode') }}</button>
</form>
