@extends('layouts.app')
@section('title', __('Messages'))
@section('page-head')
<x-page-header :title="__('Messages')" :subtitle="__('Conversations with your supervisor, students or the internship office.')"/>
@endsection
@section('content')
@if($selected)
<div class="iis-chat">
  <x-card flush :title="__('Contacts')">
    <nav class="iis-contacts" aria-label="{{ __('Contacts') }}">
      @foreach($contacts as $person)
        <a href="{{ route('messages.index', ['contact' => $person->id]) }}" @if($selected->is($person)) aria-current="page" @endif>
          <span class="iis-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span>
          <span class="iis-contact-text"><strong>{{ $person->name }}</strong><span>{{ $person->role_label }}</span></span>
          @if($person->unread)<span class="iis-nav-badge">{{ \App\Support\Khmer::digits($person->unread) }}<span class="visually-hidden"> {{ __('unread') }}</span></span>@endif
        </a>
      @endforeach
    </nav>
  </x-card>
  <x-card flush :title="$selected->name">
    <div id="thread" class="iis-thread" role="log" aria-live="polite" aria-label="{{ __('Conversation with :name', ['name' => $selected->name]) }}" data-feed="{{ route('messages.feed', $selected) }}" tabindex="0"></div>
    <p id="chat-error" class="iis-error px-3" role="alert" hidden>{{ __('Unable to connect. Retrying…') }}</p>
    <form id="chat" class="iis-chat-entry" method="post" action="{{ route('messages.send') }}">
      @csrf <input type="hidden" name="to_user_id" value="{{ $selected->id }}">
      <label for="chat-body" class="visually-hidden">{{ __('Write a message') }}</label>
      <textarea class="iis-textarea" id="chat-body" name="body" rows="2" maxlength="2000" placeholder="{{ __('Write a message') }}" required></textarea>
      <button class="iis-btn">{{ __('Send') }} <x-icon name="arrow-right" :size="16"/></button>
    </form>
  </x-card>
</div>
@else
  <x-card><x-empty :title="__('No contacts available.')" :message="__('You can message your supervisor, your students or the internship office once you have a placement.')"/></x-card>
@endif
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
form.elements.body.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();form.requestSubmit()}});
refresh();setInterval(refresh,2000);document.addEventListener('visibilitychange',refresh);
</script>
@endif
@endpush
