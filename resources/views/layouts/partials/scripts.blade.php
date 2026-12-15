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
  // Sidebar groups open and close on click with a short height animation. The user's choice is remembered;
  // the group of the current page always starts open. With "reduce motion" the group toggles instantly.
  const navKey = 'iis.nav.groups';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let navState = {};
  try { navState = JSON.parse(localStorage.getItem(navKey)) || {}; } catch (e) { navState = {}; }
  const remember = group => {
    navState[group.dataset.group] = group.open;
    try { localStorage.setItem(navKey, JSON.stringify(navState)); } catch (e) { /* storage unavailable: state is not remembered */ }
  };
  document.querySelectorAll('.iis-nav-group').forEach(group => {
    const name = group.dataset.group;
    if (!group.hasAttribute('data-current') && name in navState) group.open = navState[name];
    const items = group.querySelector('.iis-nav-items');
    const summary = group.querySelector('summary');
    let animation = null;
    summary.addEventListener('click', event => {
      if (reduceMotion.matches || !items.animate) { setTimeout(() => remember(group)); return; }
      event.preventDefault();
      const opening = !group.open || group.dataset.closing === '1';
      // A closed group starts from zero (browsers may still report its full size while closed).
      const from = group.open ? items.offsetHeight : 0;
      animation?.cancel();
      if (opening) {
        delete group.dataset.closing;
        group.open = true;
      } else {
        group.dataset.closing = '1';
      }
      const to = opening ? items.scrollHeight : 0;
      animation = items.animate([{height: from + 'px', opacity: opening ? 0.4 : 1}, {height: to + 'px', opacity: opening ? 1 : 0.4}],
        {duration: 200, easing: 'ease-out'});
      animation.onfinish = () => {
        animation = null;
        if (!opening) { group.open = false; delete group.dataset.closing; }
        remember(group);
      };
    });
  });
  document.querySelector('.iis-nav [aria-current]')?.scrollIntoView({block: 'nearest'});
})();
</script>
