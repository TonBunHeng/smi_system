<script>
// Success messages hide after 1.5 seconds; the timer pauses while the pointer or focus is on them.
(() => {
  document.querySelectorAll('.iis-alert[data-autohide]').forEach(alert => {
    let timer;
    const start = () => { clearTimeout(timer); timer = setTimeout(() => {
      alert.classList.add('is-hiding');
      const gone = () => alert.remove();
      if (matchMedia('(prefers-reduced-motion: reduce)').matches) gone(); else alert.addEventListener('transitionend', gone, { once: true });
    }, 1500); };
    const stop = () => { clearTimeout(timer); alert.classList.remove('is-hiding'); };
    alert.addEventListener('mouseenter', stop);
    alert.addEventListener('mouseleave', start);
    alert.addEventListener('focusin', stop);
    alert.addEventListener('focusout', start);
    start();
  });
})();
</script>
