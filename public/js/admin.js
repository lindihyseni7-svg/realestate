(() => {
  const sidebar = document.getElementById('sidebar');
  const toggle = document.querySelector('[data-sidebar-toggle]');
  toggle?.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = sidebar.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', (e) => {
    if (sidebar?.classList.contains('is-open') && !sidebar.contains(e.target)) sidebar.classList.remove('is-open');
  });

  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form.submit());
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  document.querySelectorAll('[data-file-count]').forEach((input) => {
    const label = input.parentElement.querySelector('[data-file-label]');
    input.addEventListener('change', () => {
      const n = input.files.length;
      if (label) label.textContent = n ? `${n} photo${n === 1 ? '' : 's'} selected` : '';
    });
  });
})();
