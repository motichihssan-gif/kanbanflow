// Glisser-déposer Kanban + confirmations. JavaScript léger, sans dépendance.
(function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.dataset.confirm)) { ev.preventDefault(); }
    });
  });

  var board = document.querySelector('.board');
  if (!board) { return; }
  var dragged = null, origin = null;

  board.addEventListener('dragstart', function (ev) {
    var card = ev.target.closest('.card');
    if (!card) { return; }
    dragged = card; origin = card.parentNode;
    card.classList.add('dragging');
    ev.dataTransfer.effectAllowed = 'move';
    ev.dataTransfer.setData('text/plain', card.dataset.taskId);
  });
  board.addEventListener('dragend', function () {
    if (dragged) { dragged.classList.remove('dragging'); }
    board.querySelectorAll('.cards.over').forEach(function (c) { c.classList.remove('over'); });
    dragged = null;
  });
  board.querySelectorAll('.cards').forEach(function (zone) {
    zone.addEventListener('dragover', function (ev) { ev.preventDefault(); zone.classList.add('over'); });
    zone.addEventListener('dragleave', function () { zone.classList.remove('over'); });
    zone.addEventListener('drop', function (ev) {
      ev.preventDefault();
      zone.classList.remove('over');
      if (!dragged || zone === origin) { return; }
      var card = dragged, from = origin;
      zone.appendChild(card);
      var body = new URLSearchParams({ task_id: card.dataset.taskId, column_id: zone.dataset.columnId });
      fetch(board.dataset.moveUrl, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error(); } updateCounts(); })
        .catch(function () { from.appendChild(card); updateCounts(); window.alert('Le déplacement a échoué. Rechargez la page.'); });
    });
  });
  function updateCounts() {
    board.querySelectorAll('.col').forEach(function (col) {
      col.querySelector('.count').textContent = col.querySelectorAll('.card').length;
    });
  }
})();
