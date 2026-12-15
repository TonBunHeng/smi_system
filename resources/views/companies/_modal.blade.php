<div class="modal fade si-modal" id="companyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="companyForm" enctype="multipart/form-data" action="{{ route('companies.store') }}">
      @csrf
      <input type="hidden" name="_method" value="POST" id="companyMethod" disabled>
      <input type="hidden" name="_mode" id="companyMode" value="{{ old('_mode','add') }}">
      <input type="hidden" name="_id" id="companyId" value="{{ old('_id') }}">
      <div class="modal-body">
        <h5 class="si-title" id="companyTitle">បន្ថែមក្រុមហ៊ុន/ស្ថាប័នថ្មី</h5>

        <div class="si-photo si-photo-logo">
          <label class="si-photo-circle"><img id="companyLogoPreview" alt="" hidden><input type="file" name="logo" id="companyLogo" accept="image/*" hidden></label>
          <label for="companyLogo" class="si-photo-link">ផ្ទុករូបភាព</label>
        </div>

        <label class="si-label" for="c_name">ឈ្មោះក្រុមហ៊ុន/ស្ថាប័ន *</label>
        <input class="si-input" id="c_name" name="name" value="{{ old('name') }}" required>

        <label class="si-label" for="c_industry">វិស័យ *</label>
        <div class="si-industry">
          <select class="si-input si-select" id="c_industry" name="industry" required>
            <option value="">– ជ្រើសរើសវិស័យ –</option>
            @foreach($industries as $i)<option value="{{ $i }}" @selected(old('industry')===$i)>{{ $i }}</option>@endforeach
          </select>
          <button type="button" class="si-plus" id="addIndustry" title="បន្ថែមវិស័យ" aria-label="បន្ថែមវិស័យ">⊕</button>
        </div>

        <label class="si-label" for="c_email">អ៊ីមែលទំនាក់ទំនង</label>
        <input class="si-input" type="email" id="c_email" name="email" value="{{ old('email') }}">

        <div class="si-row">
          <div><label class="si-label" for="c_contact">អ្នកទំនាក់ទំនង</label><input class="si-input" id="c_contact" name="contact_name" value="{{ old('contact_name') }}"></div>
          <div><label class="si-label" for="c_phone">លេខទូរស័ព្ទ</label><input class="si-input" id="c_phone" name="phone" value="{{ old('phone') }}"></div>
        </div>

        <label class="si-label" for="c_contact_email">អ៊ីមែលទំនាក់ទំនង</label>
        <input class="si-input" type="email" id="c_contact_email" name="contact_email" value="{{ old('contact_email') }}">

        <div class="si-row si-row-bottom">
          <div>
            <label class="si-label" for="c_status">ស្ថានភាព</label>
            <select class="si-input si-select" id="c_status" name="status">
              <option value="pending" @selected(old('status','pending')==='pending')>រង់ចាំអនុម័ត</option>
              <option value="active" @selected(old('status')==='active')>សកម្ម</option>
              <option value="inactive" @selected(old('status')==='inactive')>អសកម្ម</option>
            </select>
          </div>
          <div><label class="si-label" for="c_max">ចំនួន Intern អតិបរមា</label><input class="si-input" type="number" min="0" id="c_max" name="max_interns" value="{{ old('max_interns') }}"></div>
        </div>

        <div class="si-actions">
          <button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">បោះបង់</button>
          <button type="submit" class="btn si-btn-primary">បន្ថែម</button>
        </div>
      </div>
    </form>
  </div>
</div>
