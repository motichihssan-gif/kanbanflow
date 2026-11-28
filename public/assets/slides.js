// Diaporama Accueil · Connexion · Inscription. Sans dépendance ; sans JS, les liens classiques fonctionnent toujours.
(function () {
  var root = document.querySelector('[data-slider]');
  if (!root) { return; }
  var track = root.querySelector('[data-track]');
  var slides = [].slice.call(root.querySelectorAll('[data-slide]'));
  var names = slides.map(function (s) { return s.dataset.slide; });
  var tabs = [].slice.call(root.querySelectorAll('[role=tab]'));
  var prev = root.querySelector('[data-prev]'), next = root.querySelector('[data-next]');
  var fine = window.matchMedia('(pointer: fine)').matches;
  var idx = parseInt(root.dataset.start, 10) || 0;

  function go(i, user) {
    i = Math.max(0, Math.min(slides.length - 1, i));
    idx = i;
    track.style.transform = 'translateX(' + (-100 * i) + '%)';
    slides.forEach(function (s, k) {
      s.classList.toggle('is-active', k === i);
      s.inert = (k !== i);                       // les champs hors écran ne reçoivent pas le focus clavier
      s.setAttribute('aria-hidden', k === i ? 'false' : 'true');
    });
    tabs.forEach(function (t) { t.setAttribute('aria-selected', t.dataset.go === names[i] ? 'true' : 'false'); });
    prev.disabled = (i === 0); next.disabled = (i === slides.length - 1);
    try { if (window.history && history.replaceState) { history.replaceState(null, '', slides[i].dataset.url); } } catch (err) { /* contexte sans URL réelle : on ignore */ }
    if (user && fine) {
      setTimeout(function () {
        var f = slides[i].querySelector('input:not([type=hidden])');
        if (f) { f.focus({ preventScroll: true }); }
      }, 700);
    }
    window.scrollTo({ top: 0 });
  }

  // Initialisation sans animation
  root.classList.add('no-anim'); go(idx, false);
  requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.remove('no-anim'); }); });

  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-go]');
    if (t && names.indexOf(t.dataset.go) > -1) { e.preventDefault(); go(names.indexOf(t.dataset.go), true); }
  });
  // Liens de l'en-tête (Connexion / Créer un compte / logo) : on glisse au lieu de recharger
  document.querySelectorAll('.topbar a[href]').forEach(function (a) {
    var path = a.getAttribute('href').split('?')[0].split('/').pop();
    var map = { 'login.php': 'login', 'register.php': 'register', 'index.php': 'home', '': 'home' };
    if (map.hasOwnProperty(path) && names.indexOf(map[path]) > -1) {
      a.addEventListener('click', function (e) { e.preventDefault(); go(names.indexOf(map[path]), true); });
    }
  });
  prev.addEventListener('click', function () { go(idx - 1, true); });
  next.addEventListener('click', function () { go(idx + 1, true); });

  document.addEventListener('keydown', function (e) {
    if (/^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName || ''))) { return; }
    if (e.key === 'ArrowRight') { go(idx + 1, true); } else if (e.key === 'ArrowLeft') { go(idx - 1, true); }
  });

  // Balayage tactile
  var sx = 0, sy = 0, tracking = false;
  root.addEventListener('touchstart', function (e) {
    tracking = !/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName || '');
    sx = e.touches[0].clientX; sy = e.touches[0].clientY;
  }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (!tracking) { return; }
    var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
    if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.4) { go(idx + (dx < 0 ? 1 : -1), true); }
  }, { passive: true });
})();
