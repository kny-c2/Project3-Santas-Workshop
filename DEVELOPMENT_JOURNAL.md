# Development Journal: Santa's Workshop

---

## Milestones

| Date | Milestone | Owner | Evidence |
|---|---|---|---|
| Nov 18 | Read the assignment, chose Version 01 (Santa's Workshop) and the Silent Night theme | Both | Proposal |
| Nov 23 | Proposal submitted: version, roster, track, architecture anchor (only completed games change a level), planned evidence | Kenny | iCollege |
| Dec 8 | Plan and split: Kenny = database, PHP API, api.js, the four supporting pages, tests. Devin = game page. Agreed to build both halves against one contract (API.md) | Both | `API.md` |
| Dec 9 | Database: 15 tables written by hand and run in the Codd MySQL CLI; seed data (4 gifts, 6 story chapters, 3 level looks) | Kenny | `database/schema.sql`, `database/seed.sql` |
| Dec 10–11 | PHP API + tests; all tests passing | Kenny |  |
| Dec 12–13 | Login, leaderboard, stats, story pages, rewards panel, level looks; `.gitignore` fix | Kenny | |
| Dec 13–14 | Game page: layout, board, tiles, timer, previews, controls, responsive CSS, music | Devin | pull request #1 |
| Dec 14 | Integration review: game page connected to the back end; full test run on Codd | Kenny | Integration commit, test output below |

## First sprint goal

**Database + login first**, because every other feature needs a logged in player and somewhere to save. The order after that was start a puzzle, save a finished game, then assists and rewards.

Acceptance check for the goal (from `tests/api_test.php`): "register makes an account", "same username again is rejected (409)", "wrong password is rejected (401)", "right password logs in".

---

## Failed approaches and fixes

### 1. Back end was overbuilt (Dec 10, review)
- **What happened:** reviewing the back end for "is this more than the rubric needs," we found extra machinery.
- **Change:** dropped the `charm_transactions` table (the balance in `user_charms` plus the `CHECK (balance >= 0)` was enough), removed a custom PHP error handler, and simplified the level query (removed a subquery that only counted games since the last level change).
- **Evidence:** all tests rerun and passing afterward.

### 2. `.gitignore` stopped ignoring `db.php` (Dec 13) — the bug for D2
- **What happened:** `git add` showed `api/db.php` as **A** (about to be committed with the password).
- **Root cause:** `.gitignore` ended with `api/db.php` and no newline. Appending with `echo ".DS_Store" >> .gitignore` glued the two together into one rule, `api/db.php.DS_Store`, which matches neither file.
- **Fix:** one rule per line (`api/db.php`, then `.DS_Store`), committed in `2c2a080`.
- **Regression check:** `git check-ignore -v api/db.php` prints nothing before the fix (not ignored) and prints the rule after (ignored). Reproducible in a scratch folder; commands are in the video script.

### 3. Smaller fixes
- A UI test first matched the wrong "Log in" text on the page; fixed by targeting the form's submit button.

## Test run on Codd (Dec 14)
```
php tests/rules_test.php       26 passed, 0 failed
php tests/theme_test.php       All level looks correct (4/4)
php tests/difficulty_test.php  PASS  quit game ignored, player stays at Level 2
php tests/api_test.php         25 passed, 0 failed
```

---

