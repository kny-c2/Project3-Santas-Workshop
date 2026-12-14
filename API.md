# API: Santa's Workshop (Silent Night)

How the front end (JavaScript in the browser) talks to the back end (PHP + MySQL on Codd).

- **Front end:** Devin
- **Back end + `js/api.js`:** Kenny
- **Devin never calls `fetch` directly.** Call the functions in `js/api.js`. Each one returns a Promise with the JSON shown below, so use `await`.

The back end is done and running on Codd. Build `index.html`, `css/style.css`, and `js/game.js` against this file and `js/api.js`.

---

## Hooking up the game page (index.html)

Everything else is already in the repo. You only add your three files and these lines.

**1. In `<head>`, load the CSS in this order:**
```html
<link rel="stylesheet" href="css/pages.css">   <!-- Kenny: colors, header, buttons -->
<link rel="stylesheet" href="css/style.css">   <!-- Devin: the board -->
<link rel="stylesheet" href="css/themes.css">  <!-- Kenny: level looks -->
```

**2. At the top of `<body>`, copy the header from `leaderboard.html`** (the `<header class="site-header">` block) and change `aria-current="page"` to the Game link. Add a status line:
```html
<p id="status" class="status" role="status"></p>
```

**3. Somewhere on the page, add an empty rewards panel.** Kenny's `extras.js` fills it in:
```html
<aside id="extras"></aside>
```

**4. At the end of `<body>`, load the scripts in this order:**
```html
<script src="js/api.js"></script>
<script src="js/common.js"></script>
<script src="js/extras.js"></script>
<script src="js/game.js"></script>
```

**5. In `game.js`, start like this:**
```js
document.addEventListener('DOMContentLoaded', async function () {
  const me = await setupPage(true);   // from common.js: sends logged-out players to login.html,
  if (!me) return;                    // applies day/night + level look, wires the Log out button
  // me.preferences.board_size, me.preferences.picture_set, me.levels, etc. are ready to use
  // ...then call newPuzzle(...) and draw the board
});
```

**6. After a win is saved** (`completeGame` returned `ok: true`), refresh the rewards panel:
```js
if (typeof refreshExtras === 'function') refreshExtras();
```

**7. Test it on Codd, not just on your computer.** Log in, solve a 3x3, and check that a `completed` row shows up in `game_sessions`.

---

## Shared rules (both of us follow these)

| Thing | Format |
| --- | --- |
| Board | Array of numbers, row by row, `0` = empty spot. Solved 4×4 = `[1,2,3,...,15,0]` |
| Board sizes | `3`, `4`, `6`, `8`, `10` |
| Picture sets | `"moonlit_village"`, `"candlelit_window"`, `"frosted_pines"` |
| Moves | Array of tile numbers in the order they moved, **one entry per single tile**, e.g. `[9, 13, 6]`. If one click slides several tiles in a row or column, add each tile separately, starting with the one next to the empty spot. Every entry must be a tile that was touching the empty spot at that moment, or the win is rejected (`422 not_solved`) |
| Themes | `"snowfall"` (levels 1–2), `"candlelight"` (level 3), `"starlight"` (level 4). Put class `theme-<name>` on `<body>` |

**Levels**

| Level | Name | Hints | Previews |
| --- | --- | --- | --- |
| 1 | Snowflake | 5 | 3 |
| 2 | Candle (start) | 3 | 2 |
| 3 | Star | 2 | 1 |
| 4 | Silent Night | 1 | 0 |

**Every response has `"ok"`.** Errors look like this:

```json
{ "ok": false, "error": "No hints left", "code": "none_left" }
```

| HTTP status | When |
| --- | --- |
| 200 | Worked |
| 400 | Request wasn't valid JSON |
| 401 | Not logged in, or wrong password |
| 403 | Not allowed (someone else's game, locked story chapter) |
| 404 | Not found |
| 409 | Conflict (username taken, no hints left, game already finished) |
| 422 | Bad values (wrong board size, moves don't solve the board) |
| 500 | Server or database problem |

**If the server is down:** `api.js` returns `{ "ok": false, "offline": true, "code": "offline" }` (or `"code": "timeout"` after 8 seconds). Show **"Not saved: server unavailable."** Keep the result in memory for this visit only. Don't save it to localStorage.

---

## Endpoints at a glance

All require login except `register`, `login`, and `leaderboard`.

| Function in `api.js` | PHP file | Method | What it does |
| --- | --- | --- | --- |
| `register(username, password, displayName)` | `api/register.php` | POST | Make an account (logs you in) |
| `login(username, password)` | `api/login.php` | POST | Log in |
| `logout()` | `api/logout.php` | POST | Log out |
| `getMe()` | `api/me.php` | GET | Everything about the logged-in player |
| `savePreferences(prefs)` | `api/preferences.php` | POST | Save day/night, picture set, board size |
| `newPuzzle(boardSize, pictureSet, puzzleId)` | `api/new_puzzle.php` | POST | Shuffle (new board) or Reset (same board) |
| `useAssist(sessionId, type)` | `api/use_assist.php` | POST | Use a hint, preview, or charm |
| `completeGame(sessionId, moves, seconds)` | `api/complete.php` | POST | Save a solved game |
| `getLeaderboard(boardSize, level, assisted)` | `api/leaderboard.php` | GET | Top scores |
| `getStats()` | `api/stats.php` | GET | Player's stats page data |
| `getStory(chapter)` | `api/story.php` | GET | Read a story chapter |

---

## Details

### register(username, password, displayName)
Send:
```json
{ "username": "kenny", "password": "snowfall123", "display_name": "Kenny" }
```
Get:
```json
{ "ok": true, "user": { "user_id": 1, "username": "kenny", "display_name": "Kenny" } }
```
Rules: username is 3–30 letters, numbers, or `_`. Password is 8+ characters.
Errors: `409 username_taken`, `422 invalid_input`

### login(username, password)
Send `{ "username": "kenny", "password": "snowfall123" }`. You get the same `user` object as register.
Errors: `401 bad_login`

### logout()
Get `{ "ok": true }`

### getMe()
Call this on page load. A `401` means show the login screen.
```json
{
  "ok": true,
  "user": { "user_id": 1, "username": "kenny", "display_name": "Kenny" },
  "preferences": { "theme_mode": "night", "picture_set": "moonlit_village", "board_size": 4 },
  "levels": { "3": 2, "4": 2, "6": 2, "8": 2, "10": 2 },
  "theme": "snowfall",
  "charms": 1,
  "gifts": [
    { "code": "first_light", "name": "First Light", "description": "Finish your first puzzle", "earned": true, "earned_at": "2026-12-10 21:04:00" },
    { "code": "big_night", "name": "Big Night", "description": "Finish an 8x8 or 10x10", "earned": false, "earned_at": null }
  ],
  "story": { "highest_unlocked": 2, "last_read": 1 }
}
```
`theme` is based on the player's level at their current board size.

### savePreferences(prefs)
Send `{ "theme_mode": "day", "picture_set": "frosted_pines", "board_size": 6 }`. You get back `{ "ok": true, "preferences": { ... } }`.
Errors: `422 invalid_input`

### newPuzzle(boardSize, pictureSet, puzzleId)
- **Shuffle:** pass `puzzleId` as `null` to get a new scrambled board at the player's level.
- **Reset:** pass the current `puzzleId` to get the same board again with fresh counters.
- Either way, any unfinished game gets marked **abandoned**, so it never counts toward the level.

Send:
```json
{ "board_size": 4, "picture_set": "moonlit_village", "puzzle_id": null }
```
Get:
```json
{
  "ok": true,
  "session_id": 57,
  "puzzle": { "puzzle_id": 12, "board_size": 4, "level": 2,
              "tiles": [10,2,7,3, 6,13,9,0, 1,15,5,4, 14,11,12,8] },
  "allowance": { "hints": 3, "previews": 2 },
  "charms": 1
}
```
Keep `session_id` and `puzzle_id`. You need them for the calls below. (`api.js` also saves the session in `currentSessionId`, which the charm button in `extras.js` uses.)
The server never sends the solution. Hints have to be worked out in `game.js` (for example, suggest a move that puts a tile closer to where it belongs).
Errors: `422 invalid_input`, `404 not_found`

### useAssist(sessionId, type)
`type` is `"hint"`, `"preview"`, or `"charm"`. A charm spends 1 Starlight Charm and adds 1 hint.
**Ask first, then show the hint or preview only if `ok` is true.**

Send `{ "session_id": 57, "type": "hint" }`. Get:
```json
{ "ok": true, "remaining": { "hints": 2, "previews": 2 }, "charms": 1 }
```
Any assist marks the game as **assisted**, which puts it on a separate leaderboard.
Errors: `409 none_left`, `409 game_over`, `403 not_your_game`

### completeGame(sessionId, moves, seconds)
Call this **once**, when the board is solved.

Send:
```json
{ "session_id": 57, "moves": [9, 13, 6, 1, 14], "seconds": 94 }
```
Get:
```json
{
  "ok": true,
  "result": { "moves": 64, "seconds": 94, "score": 2.0, "assisted": false },
  "level": { "board_size": 4, "old": 2, "new": 2 },
  "theme": "snowfall",
  "rewards": {
    "gifts": [ { "code": "first_light", "name": "First Light" } ],
    "charm_earned": true,
    "charms": 2,
    "chapter_unlocked": 2
  }
}
```
PHP replays the moves on the stored board. If they don't solve it, nothing is saved.
Errors: `422 not_solved`, `409 game_over` (already saved), `403 not_your_game`

### getLeaderboard(boardSize, level, assisted)
`GET api/leaderboard.php?board_size=4&level=2&assisted=0`
```json
{ "ok": true, "rows": [
  { "rank": 1, "display_name": "Kenny", "moves": 58, "seconds": 71, "picture_set": "moonlit_village", "finished_at": "2026-12-10 21:04:00" }
] }
```
Ranked by fewest moves, then fewest seconds, then earliest. Top 25.

### getStats()
```json
{
  "ok": true,
  "sizes": [
    { "board_size": 4, "level": 2, "started": 7, "completed": 5, "abandoned": 2,
      "avg_moves": 71.4, "avg_seconds": 88.2, "assisted_runs": 1 }
  ],
  "level_history": [
    { "board_size": 4, "old_level": 2, "new_level": 3, "avg_score": 1.85, "changed_at": "2026-12-11 19:30:00" }
  ]
}
```

### getStory(chapter)
`GET api/story.php?chapter=2`
```json
{ "ok": true, "chapter": { "chapter_no": 2, "title": "The First Lantern", "body": "..." }, "highest_unlocked": 2 }
```
Errors: `403 locked`. The player hasn't unlocked it yet, and their progress doesn't change.
