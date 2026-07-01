/* admin.js — CMS Admin Panel Scripts */

// Confirm delete links/forms
document.addEventListener('DOMContentLoaded', function () {

  // Confirm before any delete action
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to delete this? This cannot be undone.';
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // Auto-generate slug from name input
  const nameInputs = document.querySelectorAll('[data-slug-source]');
  nameInputs.forEach(function (src) {
    const target = document.getElementById(src.getAttribute('data-slug-source'));
    if (!target) return;
    src.addEventListener('input', function () {
      // Only auto-fill if slug is empty or was auto-filled
      if (!target.getAttribute('data-manual')) {
        target.value = slugify(src.value);
      }
    });
    target.addEventListener('input', function () {
      target.setAttribute('data-manual', '1');
    });
  });

  // Color picker sync label
  document.querySelectorAll('input[type="color"]').forEach(function (inp) {
    const label = document.getElementById(inp.id + '_label');
    if (label) {
      inp.addEventListener('input', function () {
        label.textContent = inp.value;
      });
    }
  });

  // Textarea auto-height
  document.querySelectorAll('textarea.auto-height').forEach(function (ta) {
    ta.style.height = 'auto';
    ta.style.height = ta.scrollHeight + 'px';
    ta.addEventListener('input', function () {
      this.style.height = 'auto';
      this.style.height = this.scrollHeight + 'px';
    });
  });

  // Dismiss alerts after 5s
  setTimeout(function () {
    document.querySelectorAll('.alert.alert-success').forEach(function (a) {
      if (a.querySelector('.btn-close')) a.querySelector('.btn-close').click();
    });
  }, 5000);
});

// Slugify helper (mirrors PHP slugify)
function slugify(text) {
  return text
    .toString()
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, '')
    .replace(/[\s-]+/g, '-')
    .replace(/^-+|-+$/g, '');
}
