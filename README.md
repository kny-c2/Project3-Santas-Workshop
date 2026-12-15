# Santa's Workshop: Silent Night

A sliding picture puzzle that adapts to how you play. 

- **Live app (Codd):** https://codd.cs.gsu.edu/~kcao9/webprog/project3/login.html

Log in, pick one of 3 Silent Night pictures and one of 5 board sizes (3x3 to 10x10), and slide the tiles back into place. After every finished puzzle, the server looks at your last 3 finished games and scrambles your next board harder or easier. Accounts, games, levels, and rewards are saved in MySQL on Codd.

---

## Who built what

| Area | Owner | Files |
|---|---|---|
| Database | Kenny | `database/schema.sql`, `database/seed.sql` |
| PHP API (login, puzzles, assists, saving wins, levels, rewards) | Kenny | `api/*.php` |
| Middleman between the browser and PHP | Kenny | `js/api.js` |
| Login, leaderboard, stats, and story pages + rewards panel | Kenny | `login.html`, `leaderboard.html`, `stats.html`, `story.html`, `js/login.js`, `js/leaderboard.js`, `js/stats.js`, `js/story.js`, `js/common.js`, `js/extras.js`, `css/pages.css`, `css/themes.css` |
| Tests | Kenny | `tests/*.php` |
| Game page: board, tiles, moves, timer, hints/previews UI, keyboard, music, layout | Devin | `index.html`, `css/style.css`, `css/puzzle.css`, `css/responsive.css`, `js/board.js`, `js/puzzle.js`, `js/controls.js`, `js/timer.js`, `js/main.js`, `images/`, `audio/` |
| Connecting the game page to the back end | Kenny (found in review on Dec 14) | `js/main.js`, `index.html`, `css/style.css` (see the development journal) |

---

## How it fits together

```
Browser                         Codd server
-------                         -----------
index.html + js/main.js  ┐
login/leaderboard/       ├──>  js/api.js  ──fetch JSON──>  api/*.php  ──>  MySQL (15 tables)
stats/story pages        ┘                                    │
                                                              ├─ helpers.php     (input checks, JSON out, login check)
                                                              ├─ game_rules.php  (moves, shuffle, level rule)
                                                              └─ db.php          (connection, NOT in Git)
```

### The level rule

| Level | Name | Scramble (slides) | Hints | Previews |
|---|---|---|---|---|
| 1 | Snowflake | 1 × n² | 5 | 3 |
| 2 | Candle | 2 × n² | 3 | 2 |
| 3 | Star | 4 × n² | 2 | 1 |
| 4 | Silent Night | 8 × n² | 1 | 0 |

Score = moves ÷ par, where par is the number of slides used to scramble the board. After each win, the server averages the last 3 **completed** games at that board size and level: 2.0 or under with no assists → level up; 4.0 or over → level down; otherwise stay. Everyone starts at Level 2.

### Undergraduate features

| Feature | How it works | Stored in |
|---|---|---|
| Level looks | Page look follows your level: snowfall (L1–2), candlelight (L3), starlight (L4) | `theme_rules` |
| Gifts | 4 achievements: First Light, Steady Hands, Shining Star, Big Night. Each earned once | `gifts`, `user_gifts` |
| Starlight Charms | Earn 1 per unassisted win; spend 1 for +1 hint on the current puzzle. Can't go below 0 | `user_charms` |
| Story mode | 6 chapters; each finished puzzle unlocks the next. Locked chapters are refused (403) | `story_chapters`, `story_progress` |

Assisted games (any hint, preview, or charm) go on a separate leaderboard, can't level you up, and earn no charm.

---

## Set it up yourself (on Codd)

1. **Get the files** into your web folder:
   ```bash
   cd ~/public_html/webprog
   git clone https://github.com/kny-c2/Project3-Santas-Workshop.git project3
   ```
2. **Create the tables** in the MySQL command line:
   ```bash
   cd ~/public_html/webprog/project3
   mysql -u YOUR_USERNAME -p YOUR_DATABASE
   ```
   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seed.sql;
   SELECT COUNT(*) FROM gifts;            -- expect 4
   SELECT COUNT(*) FROM story_chapters;   -- expect 6
   ```
3. **Create `api/db.php`** with your own database settings. This file is in `.gitignore` and must never be committed:
   ```php
   <?php
   mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
   $conn = new mysqli("localhost", "YOUR_USERNAME", "YOUR_PASSWORD", "YOUR_DATABASE");
   $conn->set_charset("utf8mb4");
   ```
4. **Open** `https://codd.cs.gsu.edu/~YOUR_USERNAME/webprog/project3/` and create an account.
5. **Run the tests** from the project3 folder (terminal only; they refuse to run in a browser):

   | Command | What it checks | Expected |
   |---|---|---|
   | `php tests/rules_test.php` | Legal and illegal moves, solved board, every size and level solvable (no database) | `26 passed, 0 failed` |
   | `php tests/difficulty_test.php` | The invariant: 3 completed games + 1 abandoned game, the abandoned one doesn't count | `PASS  quit game ignored, player stays at Level 2` |
   | `php tests/api_test.php` | 25 real requests to the live API: bad JSON, wrong password, unsolved moves, duplicate win, limits, locked chapter | `25 passed, 0 failed` |
   | `php tests/theme_test.php` | Which level gets which look, at the Level 2/3 boundary | `All level looks correct` |

   `api_test.php` uses the Codd URL by default. To test another copy: `php tests/api_test.php https://YOUR-HOST/path/api/`.

