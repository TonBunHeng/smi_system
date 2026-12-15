<div class="modal fade si-modal si-modal-user" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="userForm" enctype="multipart/form-data" action="{{ route('users.store') }}">
      @csrf
      <input type="hidden" name="_method" value="PUT" id="userMethod" disabled>
      <input type="hidden" name="_mode" id="userMode" value="{{ old('_mode','add') }}">
      <input type="hidden" name="_id" id="userId" value="{{ old('_id') }}">
      <div class="modal-body">
        <button type="button" class="modal-dismiss" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
        <h5 class="si-title" id="userTitle">{{ __('New user') }}</h5>

        <div class="si-photo">
          <label class="si-photo-circle si-photo-avatar"><img id="userAvatarPreview" alt="" src="{{ \App\Models\User::defaultAvatar() }}"><input type="file" name="avatar" id="userAvatar" accept="image/*" hidden></label>
          <label for="userAvatar" class="si-photo-link" id="userAvatarLink">{{ __('Upload image') }}</label>
        </div>

        <label class="si-label" for="u_name">{{ __('Full name') }}</label>
        <input class="si-input" id="u_name" name="name" value="{{ old('name') }}" placeholder="eg សុខា ចាន់" required>

        <label class="si-label" for="u_email">{{ __('Email') }}</label>
        <input class="si-input" type="email" id="u_email" name="email" value="{{ old('email') }}" placeholder="eg sokha.chan@company.com" required>

        <label class="si-label" for="u_phone">{{ __('Phone') }}</label>
        <input class="si-input" id="u_phone" name="phone" value="{{ old('phone') }}" placeholder="eg 010 XXX XXX">

        <label class="si-label" for="u_role">{{ __('Role') }}</label>
        <select class="si-input si-select si-select-sm" id="u_role" name="role" required>
          <option value="">{{ __('Select role') }}</option>
          <option value="admin" @selected(old('role')==='admin')>Admin</option>
          <option value="supervisor" @selected(old('role')==='supervisor')>Supervisor</option>
          <option value="intern" @selected(old('role')==='intern')>Intern</option>
        </select>

        <label class="si-label" for="u_password">{{ __('New password') }}</label>
        <input class="si-input" type="password" id="u_password" name="password" placeholder="{{ __('Leave blank to keep the current password') }}" autocomplete="new-password">

        <label class="si-check" id="userInviteWrap"><input type="checkbox" name="send_invite" value="1" checked><span>{{ __('Email an invitation') }}</span></label>
        <label class="si-check" id="userActiveWrap" hidden><input type="checkbox" name="is_active" id="u_active" value="1" checked><span>{{ __('Active account') }} (Active)</span></label>

        <div class="si-actions">
          <button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn si-btn-primary" id="userSubmit">{{ __('Add') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>
