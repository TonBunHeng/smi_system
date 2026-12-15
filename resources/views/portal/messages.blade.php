@extends('layouts.app')
@section('title',__('Messages'))
@section('content')
@if($selected)
<form method="get" class="mod-toolbar">
  <select name="contact" aria-label="{{ __('Contact') }}" onchange="this.form.submit()">
    @foreach($contacts as $person)<option value="{{ $person->id }}" @selected($selected->is($person))>{{ $person->name }} · {{ __(ucfirst($person->role)) }}</option>@endforeach
  </select>
</form>
<section class="box">
  <h2>{{ $selected->name }}</h2>
  <div id="thread" role="log" aria-live="polite" data-feed="{{ route('messages.feed',$selected) }}"></div>
  <p id="chat-error" role="alert" hidden>{{ __('Unable to connect. Retrying…') }}</p>
  <form id="chat" class="entry" method="post" action="{{ route('messages.send') }}">
    @csrf <input type="hidden" name="to_user_id" value="{{ $selected->id }}">
    <input name="body" maxlength="2000" placeholder="{{ __('Write a message') }}" aria-label="{{ __('Write a message') }}" autocomplete="off" required>
    <button class="btn-blue">{{ __('Send') }} <x-icon name="arrow-right"/></button>
  </form>
</section>
@else <div class="empty-state">{{ __('No contacts available.') }}</div> @endif
@endsection
@push('scripts')
@if($selected)
<script>
const feed=document.getElementById('thread'), form=document.getElementById('chat'), warning=document.getElementById('chat-error');
let last=0, loading=false;
async function refresh(){
  if(loading || document.hidden) return;
  loading=true;
  try{
    const response=await fetch(feed.dataset.feed+'?after='+last,{headers:{Accept:'application/json'}});
    if(!response.ok) throw Error();
    const {items}=await response.json();
    const atEnd=feed.scrollHeight-feed.clientHeight-feed.scrollTop<50;
    for(const item of items){
      const message=document.createElement('div'), timestamp=document.createElement('small');
      message.className=item.mine?'mine':'theirs';
      message.textContent=item.body;
      timestamp.textContent=item.time;message.append(timestamp);feed.append(message);last=item.id;
    }
    if(atEnd) feed.scrollTop=feed.scrollHeight;
    warning.hidden=true;
  }catch{warning.hidden=false}finally{loading=false}
}
form.addEventListener('submit',async event=>{
  event.preventDefault();
  const button=form.querySelector('button'),input=form.elements.body;
  if(!input.value.trim() || button.disabled)return;
  const data=new FormData(form);button.disabled=true;
  try{
    const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:data});
    if(!response.ok)throw Error();
    if(input.value===data.get('body'))input.value='';
    await refresh();feed.scrollTop=feed.scrollHeight;
  }catch{warning.hidden=false}finally{button.disabled=false;input.focus()}
});
refresh();setInterval(refresh,2000);document.addEventListener('visibilitychange',refresh);
</script>
@endif
@endpush
