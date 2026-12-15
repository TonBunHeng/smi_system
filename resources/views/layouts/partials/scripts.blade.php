{{-- Confirmation dialog for data-confirm forms and the data-dialog / data-close behaviour. --}}
<dialog class="iis-dialog" id="confirmDialog" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
  <form method="dialog">
    <h2 id="confirmTitle">{{ __('Please confirm') }}</h2>
    <p id="confirmMessage"></p>
    <div class="iis-form-actions">
      <button class="iis-btn iis-btn-secondary" value="cancel" autofocus>{{ __('Cancel') }}</button>
      <button class="iis-btn iis-btn-navy" value="confirm">{{ __('Confirm') }}</button>
    </div>
  </form>
</dialog>

<script src="{{ asset('lib/bootstrap/bootstrap.bundle.min.js') }}"></script>
@if(session('success'))<x-alert-autohide/>@endif
<script>
// Forms with data-confirm ask for confirmation in an accessible dialog before submitting.
(() => {
  const dialog = document.getElementById('confirmDialog');
  let pending = null;
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.confirm || form.dataset.confirmed) return;
    event.preventDefault();
    pending = {form, submitter: event.submitter};
    document.getElementById('confirmMessage').textContent = form.dataset.confirm;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else if (confirm(form.dataset.confirm)) dialog.dispatchEvent(new Event('close'));
  });
  dialog.addEventListener('close', () => {
    if (pending && (dialog.returnValue === 'confirm' || typeof dialog.showModal !== 'function')) {
      pending.form.dataset.confirmed = '1';
      pending.form.requestSubmit(pending.submitter || undefined);
    }
    pending = null;
    dialog.returnValue = '';
  });
  // Buttons with data-dialog open the dialog of that id; data-close inside a dialog closes it.
  document.addEventListener('click', event => {
    const opener = event.target.closest('[data-dialog]');
    if (opener) document.getElementById(opener.dataset.dialog)?.showModal();
    const closer = event.target.closest('dialog [data-close]');
    if (closer) closer.closest('dialog').close();
  });
  document.querySelectorAll('dialog[data-open]').forEach(d => d.showModal());
  // A tab row that scrolls sideways starts with the current tab in view.
  document.querySelectorAll('.iis-tabs [aria-current="page"]').forEach(tab => {
    const row = tab.closest('.iis-tabs');
    const over = tab.getBoundingClientRect().right - row.getBoundingClientRect().right;
    if (over > 0) row.scrollLeft += over + 16;
  });
  // Sidebar groups work as an accordion: opening one closes the others, with a short height animation
  // ("reduce motion" toggles instantly). The group of the current page starts open; on pages outside the
  // menu, the last group the user opened is shown.
  const navKey = 'iis.nav.open';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const groups = [...document.querySelectorAll('.iis-nav-group')];
  const animations = new WeakMap();
  const setOpen = (group, open) => {
    const items = group.querySelector('.iis-nav-items');
    const isOpen = group.open && group.dataset.closing !== '1';
    if (open === isOpen) return;
    animations.get(group)?.cancel();
    if (reduceMotion.matches || !items.animate) {
      group.open = open;
      delete group.dataset.closing;
      return;
    }
    // A closed group starts from zero (browsers may still report its full size while closed).
    const from = group.open ? items.offsetHeight : 0;
    if (open) { delete group.dataset.closing; group.open = true; } else { group.dataset.closing = '1'; }
    const to = open ? items.scrollHeight : 0;
    const animation = items.animate([{height: from + 'px', opacity: open ? 0.4 : 1}, {height: to + 'px', opacity: open ? 1 : 0.4}],
      {duration: 200, easing: 'ease-out'});
    animations.set(group, animation);
    animation.onfinish = () => {
      animations.delete(group);
      if (!open) { group.open = false; delete group.dataset.closing; }
    };
  };
  if (!groups.some(group => group.hasAttribute('data-current'))) {
    let last = null;
    try { last = localStorage.getItem(navKey); } catch (e) { /* storage unavailable */ }
    groups.forEach(group => { group.open = group.dataset.group === last; });
  }
  groups.forEach(group => {
    group.querySelector('summary').addEventListener('click', event => {
      event.preventDefault();
      const open = !(group.open && group.dataset.closing !== '1');
      if (open) groups.forEach(other => { if (other !== group) setOpen(other, false); });
      setOpen(group, open);
      try { open ? localStorage.setItem(navKey, group.dataset.group) : localStorage.removeItem(navKey); } catch (e) { /* storage unavailable */ }
    });
  });
  document.querySelector('.iis-nav [aria-current]')?.scrollIntoView({block: 'nearest'});
})();
</script>
