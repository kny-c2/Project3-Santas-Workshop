// common.js: shared setup for Kenny's pages (login, leaderboard, stats, story).
// Load it after api.js. Every function here is ours.

// Show a message in the page's status area. role="status" makes screen readers read it out.
function showStatus(message, kind) {
  const box = document.getElementById('status');
  if (!box) {
    return;
  }
  box.textContent = message;                       // textContent = plain text, never runs as HTML
  box.className = 'status' + (kind ? ' ' + kind : '');
}

// Apply the player's saved look: day/night + their level look
function applyLook(me) {
  document.body.classList.toggle('day', me.preferences.theme_mode === 'day');
  document.body.classList.remove('theme-snowfall', 'theme-candlelight', 'theme-starlight');
  document.body.classList.add('theme-' + me.theme);
}

// Run this when a page loads. Returns the player's info, or null if nobody is logged in.
// requireLogin = true sends logged-out visitors to the login page.
async function setupPage(requireLogin) {
  const me = await getMe();

  if (me.ok) {
    applyLook(me);
    document.getElementById('who').textContent = 'Signed in as ' + me.user.display_name;
  } else if (me.offline) {
    showStatus(me.error + '. Try again in a moment.', 'error');
  } else if (requireLogin) {
    location.href = 'login.html';                  // built in: go to another page
    return null;
  }

  const logoutButton = document.getElementById('logout');
  logoutButton.hidden = !me.ok;                    // only show "Log out" to logged-in players
  logoutButton.addEventListener('click', async function () {
    await logout();
    location.href = 'login.html';
  });

  return me.ok ? me : null;
}

// 125 seconds -> "2:05"
function formatTime(seconds) {
  const minutes = Math.floor(seconds / 60);
  const rest = seconds % 60;
  return minutes + ':' + String(rest).padStart(2, '0');
}

// Display names for the picture sets and levels
const PICTURE_NAMES = {
  moonlit_village: 'Moonlit Village',
  candlelit_window: 'Candlelit Window',
  frosted_pines: 'Frosted Pines',
};
const LEVEL_NAMES = { 1: 'Snowflake', 2: 'Candle', 3: 'Star', 4: 'Silent Night' };

// Make one table cell with plain text in it
function cell(text, className) {
  const td = document.createElement('td');
  td.textContent = text;
  if (className) {
    td.className = className;
  }
  return td;
}
