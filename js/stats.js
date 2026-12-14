// stats.js: the stats page. Uses getStats() from api.js. Login required.

// Put a single "nothing here yet" row into a table body
function emptyRow(body, columns, message) {
  const tr = document.createElement('tr');
  const td = cell(message, 'empty');
  td.colSpan = columns;
  tr.appendChild(td);
  body.appendChild(tr);
}

async function loadStats() {
  const me = await setupPage(true);                // true = send logged-out visitors to login
  if (!me) {
    return;
  }

  const result = await getStats();
  if (!result.ok) {
    showStatus(result.offline ? 'Server unavailable. Try again in a moment.' : result.error, 'error');
    return;
  }

  // ---- By board size ----
  const sizeBody = document.getElementById('size-rows');
  if (result.sizes.length === 0) {
    emptyRow(sizeBody, 8, 'No games yet. Play a puzzle and your stats show up here.');
  }
  for (const s of result.sizes) {
    const tr = document.createElement('tr');
    tr.appendChild(cell(s.board_size + ' x ' + s.board_size));
    tr.appendChild(cell(s.level + ': ' + LEVEL_NAMES[s.level]));
    tr.appendChild(cell(s.started, 'num'));
    tr.appendChild(cell(s.completed, 'num'));
    tr.appendChild(cell(s.abandoned, 'num'));
    tr.appendChild(cell(s.avg_moves === null ? 'none yet' : s.avg_moves + ' moves', 'num'));
    tr.appendChild(cell(s.avg_seconds === null ? 'none yet' : formatTime(Math.round(s.avg_seconds)), 'num'));
    tr.appendChild(cell(s.assisted_runs + ' of ' + s.completed, 'num'));
    sizeBody.appendChild(tr);
  }

  // ---- Level changes ----
  const historyBody = document.getElementById('history-rows');
  if (result.level_history.length === 0) {
    emptyRow(historyBody, 4, 'No level changes yet. Finish 3 games at the same level to get scored.');
  }
  for (const h of result.level_history) {
    const tr = document.createElement('tr');
    tr.appendChild(cell(h.changed_at));
    tr.appendChild(cell(h.board_size + ' x ' + h.board_size));
    tr.appendChild(cell('Level ' + h.old_level + ' to ' + h.new_level));
    tr.appendChild(cell(h.avg_score.toFixed(2), 'num'));
    historyBody.appendChild(tr);
  }
}

loadStats();
