(function () {
  var meta = document.querySelector('meta[name="sleekier_nt_admin_email"]');
  if (!meta) return;
  var email = meta.getAttribute('content') || '';
  if (!email) return;
  var footer = document.querySelector('#footer, footer, .footer');
  if (!footer) return;
  var span = document.createElement('span');
  span.className = 'sleekier-nt-admin-email';
  span.setAttribute('role', 'button');
  span.setAttribute('tabindex', '0');
  span.title = 'Click to show or hide email';
  span.textContent = email;
  span.addEventListener('click', function () { span.classList.toggle('is-visible'); });
  span.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      span.classList.toggle('is-visible');
    }
  });
  footer.appendChild(document.createElement('br'));
  footer.appendChild(span);
})();
