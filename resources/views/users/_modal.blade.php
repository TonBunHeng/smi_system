<div class="modal fade si-modal si-modal-user" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="userForm" enctype="multipart/form-data" action="{{ route('users.store') }}">
      @csrf
      <input type="hidden" name="_method" value="PUT" id="userMethod" disabled>
      <input type="hidden" name="_mode" id="userMode" value="{{ old('_mode','add') }}">
      <input type="hidden" name="_id" id="userId" value="{{ old('_id') }}">
      <div class="modal-body">
        <h5 class="si-title" id="userTitle">បន្ថែមអ្នកប្រើប្រាស់ថ្មី</h5>

        <div class="si-photo">
          <label class="si-photo-circle si-photo-avatar"><img id="userAvatarPreview" alt="" src="{{ \App\Models\User::defaultAvatar() }}"><input type="file" name="avatar" id="userAvatar" accept="image/*" hidden></label>
          <label for="userAvatar" class="si-photo-link" id="userAvatarLink">ផ្ទុករូបភាព</label>
        </div>

        <label class="si-label" for="u_name">ឈ្មោះពេញ</label>
        <input class="si-input" id="u_name" name="name" value="{{ old('name') }}" placeholder="eg សុខា ចាន់" required>

        <label class="si-label" for="u_email">អ៊ីមែល</label>
        <input class="si-input" type="email" id="u_email" name="email" value="{{ old('email') }}" placeholder="eg sokha.chan@company.com" required>

        <label class="si-label" for="u_phone">លេខទូរស័ព្ទ</label>
        <input class="si-input" id="u_phone" name="phone" value="{{ old('phone') }}" placeholder="eg 010 XXX XXX">

        <label class="si-label" for="u_role">តួនាទី</label>
        <select class="si-input si-select si-select-sm" id="u_role" name="role" required>
          <option value="">ជ្រើសរើសតួនាទី</option>
          <option value="admin" @selected(old('role')==='admin')>Admin</option>
          <option value="supervisor" @selected(old('role')==='supervisor')>Supervisor</option>
          <option value="intern" @selected(old('role')==='intern')>Intern</option>
        </select>

        <label class="si-label" for="u_password">ពាក្យសម្ងាត់ថ្មី</label>
        <input class="si-input" type="password" id="u_password" name="password" placeholder="ទុកទទេប្រសិនបើមិនប្តូរ" autocomplete="new-password">

        <label class="si-check" id="userInviteWrap"><input type="checkbox" name="send_invite" value="1" checked><span>ផ្ញើអ៊ីមែលអញ្ជើញទៅអ្នកប្រើប្រាស់</span></label>
        <label class="si-check" id="userActiveWrap" hidden><input type="checkbox" name="is_active" id="u_active" value="1" checked><span>គណនីសកម្ម (Active)</span></label>

        <div class="si-actions">
          <button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">បោះបង់</button>
          <button type="submit" class="btn si-btn-primary" id="userSubmit">បន្ថែម</button>
        </div>
      </div>
    </form>
  </div>
</div>
