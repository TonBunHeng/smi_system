{{-- Delete confirmation (ផ្ទៀងផ្ទាត់) — usage: @include('partials.delete-modal',['nameClass'=>'text-danger']) ; JS: openDelete(action, name) --}}
<div class="modal fade si-confirm" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="deleteForm">
      @csrf @method('DELETE')
      <div class="modal-body">
        <h5 class="si-confirm-title">ផ្ទៀងផ្ទាត់</h5>
        <p class="si-confirm-text">ប្រសិនបើអ្នកចុច យល់ព្រម ទិន្នន័យរបស់ <strong id="deleteName" class="{{ $nameClass ?? '' }}"></strong> នឹងបាត់បង់...</p>
        <div class="si-confirm-actions">
          <button type="button" class="btn si-btn-cancel-blue" data-bs-dismiss="modal">បោះបង់</button>
          <button type="submit" class="btn si-btn-danger">យល់ស្រប</button>
        </div>
      </div>
    </form>
  </div>
</div>
