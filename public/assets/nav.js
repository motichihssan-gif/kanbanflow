// Panneau de notifications de l'en-tête.
(function () {
  var toggle = document.getElementById('notification-toggle');
  var panel = document.getElementById('notification-panel');
  if (!toggle || !panel) return;
  function open(state) { panel.hidden = !state; toggle.setAttribute('aria-expanded', String(state)); }
  toggle.addEventListener('click', function (ev) { ev.stopPropagation(); open(panel.hidden); });
  panel.addEventListener('click', function (ev) { ev.stopPropagation(); });
  document.addEventListener('click', function () { open(false); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !panel.hidden) { open(false); toggle.focus(); } });
})();
