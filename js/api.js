// api.js: the ONLY file that talks to the PHP back end.
// Devin's code calls these functions. Each one returns a Promise, so use await:
//     const result = await login('kenny', 'snowfall123');
//     if (result.ok) { ... } else { show(result.error); }
//
// Every result has "ok". If the server can't be reached, you get
//     { ok: false, offline: true, error: "..." }
// and the page should say "Not saved: server unavailable" (keep the result in memory only).

const API_BASE = 'api/';        // the PHP files live in the api folder next to index.html
const TIMEOUT_MS = 8000;        // give up after 8 seconds
let currentSessionId = null;    // the game in progress (set by newPuzzle). extras.js uses it for charms

// Send one request and unpack the JSON answer.
// fetch, AbortController, setTimeout, and response.json() are all built into JavaScript.
async function apiRequest(file, options) {
  options = options || {};
  const controller = new AbortController();                         // lets us cancel the request
  const timer = setTimeout(function () { controller.abort(); }, TIMEOUT_MS);
  options.signal = controller.signal;
  options.credentials = 'same-origin';                              // send the login cookie

  let response;
  try {
    response = await fetch(API_BASE + file, options);
  } catch (err) {
    // No answer at all: the network is down, or it took longer than 8 seconds
    const timedOut = (err.name === 'AbortError');
    return {
      ok: false,
      offline: true,
      code: timedOut ? 'timeout' : 'offline',
      error: timedOut ? 'The server took too long to answer' : 'Server unavailable',
    };
  } finally {
    clearTimeout(timer);
  }

  try {
    return await response.json();                                   // unpack the JSON box
  } catch (err) {
    // The server answered, but not with JSON (a PHP crash page, for example)
    return { ok: false, code: 'bad_response', error: 'The server sent an unexpected answer' };
  }
}

// Shortcut for POST requests that send JSON
function postJson(file, body) {
  return apiRequest(file, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body || {}),                               // pack the JSON box
  });
}

// ---------- Accounts ----------

function register(username, password, displayName) {
  return postJson('register.php', { username: username, password: password, display_name: displayName });
}

function login(username, password) {
  return postJson('login.php', { username: username, password: password });
}

function logout() {
  return postJson('logout.php');
}

// Everything about the logged-in player. A 401 (result.code === 'not_logged_in') = show the login screen.
function getMe() {
  return apiRequest('me.php');
}

// prefs = { theme_mode: 'day' or 'night', picture_set: 'moonlit_village' (etc.), board_size: 4 }
function savePreferences(prefs) {
  return postJson('preferences.php', prefs);
}

// ---------- Games ----------

// Shuffle: newPuzzle(4, 'moonlit_village', null)
// Reset:   newPuzzle(4, 'moonlit_village', currentPuzzleId)
async function newPuzzle(boardSize, pictureSet, puzzleId) {
  const result = await postJson('new_puzzle.php', {
    board_size: boardSize,
    picture_set: pictureSet,
    puzzle_id: (puzzleId === undefined) ? null : puzzleId,
  });
  if (result.ok) {
    currentSessionId = result.session_id;     // remember the game in progress
  }
  return result;
}

// type = 'hint', 'preview', or 'charm'. Only show the hint/preview if result.ok is true.
function useAssist(sessionId, type) {
  return postJson('use_assist.php', { session_id: sessionId, type: type });
}

// moves = list of tile numbers in the order the player moved them. Call ONCE when solved.
async function completeGame(sessionId, moves, seconds) {
  const result = await postJson('complete.php', { session_id: sessionId, moves: moves, seconds: Math.round(seconds) });
  if (result.ok) {
    currentSessionId = null;                  // that game is over
  }
  return result;
}

// ---------- Other pages ----------

// assisted = true or false (they're separate leaderboards)
function getLeaderboard(boardSize, level, assisted) {
  const query = 'board_size=' + boardSize + '&level=' + level + '&assisted=' + (assisted ? 1 : 0);
  return apiRequest('leaderboard.php?' + query);
}

function getStats() {
  return apiRequest('stats.php');
}

function getStory(chapter) {
  return apiRequest('story.php?chapter=' + chapter);
}
