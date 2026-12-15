{{-- Delete confirmation ({{ __('Confirm') }}) — usage: @include('partials.delete-modal',['nameClass'=>'text-danger']) ; JS: openDelete(action, name) --}}
<div class="modal fade si-confirm" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="deleteForm">
      @csrf @method('DELETE')
      <div class="modal-body">
        <h5 class="si-confirm-title">{{ __('Confirm') }}</h5>
        <p class="si-confirm-text">{{ __('On confirmation, data for') }} <strong id="deleteName" class="{{ $nameClass ?? '' }}"></strong> {{ __('will be deleted') }}...</p>
        <div class="si-confirm-actions">
          <button type="button" class="btn si-btn-cancel-blue" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn si-btn-danger">{{ __('Accept') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>
