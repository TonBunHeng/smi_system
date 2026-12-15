<div class="modal fade si-modal" id="companyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" id="companyForm" enctype="multipart/form-data" action="{{ route('companies.store') }}">
      @csrf
      <input type="hidden" name="_method" value="POST" id="companyMethod" disabled>
      <input type="hidden" name="_mode" id="companyMode" value="{{ old('_mode','add') }}">
      <input type="hidden" name="_id" id="companyId" value="{{ old('_id') }}">
      <div class="modal-body">
        <button type="button" class="modal-dismiss" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"><x-icon name="close"/></button>
        <h5 class="si-title" id="companyTitle">{{ __('New company') }}</h5>

        <div class="si-photo si-photo-logo">
          <label class="si-photo-circle"><x-icon name="image"/><img id="companyLogoPreview" alt="" hidden><input type="file" name="logo" id="companyLogo" accept="image/*" hidden></label>
          <label for="companyLogo" class="si-photo-link">{{ __('Upload image') }}</label>
        </div>

        <label class="si-label" for="c_name">{{ __('Company name') }} *</label>
        <input class="si-input" id="c_name" name="name" value="{{ old('name') }}" required>

        <label class="si-label" for="c_industry">{{ __('Industry') }} *</label>
        <div class="si-industry">
          <select class="si-input si-select" id="c_industry" name="industry" required>
            <option value="">– {{ __('Select industry') }} –</option>
            @foreach($industries as $i)<option value="{{ $i }}" @selected(old('industry')===$i)>{{ $i }}</option>@endforeach
          </select>
          <button type="button" class="si-plus" id="addIndustry" title="{{ __('Add industry') }}" aria-label="{{ __('Add industry') }}">⊕</button>
        </div>

        <label class="si-label" for="c_email">{{ __('Company email') }}</label>
        <input class="si-input" type="email" id="c_email" name="email" value="{{ old('email') }}">

        <div class="si-row">
          <div><label class="si-label" for="c_contact">{{ __('Contact') }}</label><input class="si-input" id="c_contact" name="contact_name" value="{{ old('contact_name') }}"></div>
          <div><label class="si-label" for="c_phone">{{ __('Phone') }}</label><input class="si-input" id="c_phone" name="phone" value="{{ old('phone') }}"></div>
        </div>

        <label class="si-label" for="c_contact_email">{{ __('Contact email') }}</label>
        <input class="si-input" type="email" id="c_contact_email" name="contact_email" value="{{ old('contact_email') }}">

        <div class="si-row si-row-bottom">
          <div>
            <label class="si-label" for="c_status">{{ __('Status') }}</label>
            <select class="si-input si-select" id="c_status" name="status">
              <option value="pending" @selected(old('status','pending')==='pending')>{{ __('Awaiting approval') }}</option>
              <option value="active" @selected(old('status')==='active')>{{ __('Active') }}</option>
              <option value="inactive" @selected(old('status')==='inactive')>{{ __('Inactive') }}</option>
            </select>
          </div>
          <div><label class="si-label" for="c_max">{{ __('Count') }} Intern {{ __('Maximum') }}</label><input class="si-input" type="number" min="0" id="c_max" name="max_interns" value="{{ old('max_interns') }}"></div>
        </div>

        <div class="si-actions">
          <button type="button" class="btn si-btn-cancel" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn si-btn-primary">{{ __('Add') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>
