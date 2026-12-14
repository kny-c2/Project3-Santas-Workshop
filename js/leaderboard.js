// leaderboard.js: the leaderboard page. Uses getLeaderboard() from api.js.
// Anyone can see the leaderboard, logged in or not.

const sizeBox = document.getElementById('board-size');
const levelBox = document.getElementById('level');
const assistedBox = document.getElementById('assisted');
const rowsBody = document.getElementById('rows');
const caption = document.getElementById('board-caption');

async function loadLeaderboard() {
  const size = Number(sizeBox.value);
  const level = Number(levelBox.value);
  const assisted = assistedBox.checked;

  caption.textContent = size + ' x ' + size + ', Level ' + level + ' (' + LEVEL_NAMES[level] + '), '
    + (assisted ? 'assisted games' : 'unassisted games');

  const result = await getLeaderboard(size, level, assisted);
  rowsBody.replaceChildren();                      // built in: clear out the old rows

  if (!result.ok) {
    showStatus(result.offline ? 'Server unavailable. Try again in a moment.' : result.error, 'error');
    return;
  }
  showStatus('');

  if (result.rows.length === 0) {
    const tr = document.createElement('tr');
    const td = cell('No finished games here yet. Be the first!', 'empty');
    td.colSpan = 6;
    tr.appendChild(td);
    rowsBody.appendChild(tr);
    return;
  }

  for (const row of result.rows) {
    const tr = document.createElement('tr');
    tr.appendChild(cell(row.rank, 'num'));
    tr.appendChild(cell(row.display_name));         // textContent, so a sneaky name can't run code
    tr.appendChild(cell(row.moves, 'num'));
    tr.appendChild(cell(formatTime(row.seconds), 'num'));
    tr.appendChild(cell(PICTURE_NAMES[row.picture_set] || row.picture_set));
    tr.appendChild(cell(row.finished_at));
    rowsBody.appendChild(tr);
  }
}

// Reload whenever a filter changes
sizeBox.addEventListener('change', loadLeaderboard);
levelBox.addEventListener('change', loadLeaderboard);
assistedBox.addEventListener('change', loadLeaderboard);

setupPage(false);      // false = no login needed for this page
loadLeaderboard();
