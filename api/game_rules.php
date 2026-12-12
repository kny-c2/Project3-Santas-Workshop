<?php
// game_rules.php: the game's rules, on the server side.
// Used by new_puzzle.php, use_assist.php, complete.php, me.php, stats.php, and the tests.
// Opening this file directly does nothing. It only defines settings and functions.

// ---------- Settings ----------

const BOARD_SIZES  = [3, 4, 6, 8, 10];
const PICTURE_SETS = ['moonlit_village', 'candlelit_window', 'frosted_pines'];

// The 4 levels. Shuffle size = 'scramble' x (board size squared) single-tile moves.
// Example: Level 2 on a 4x4 = 2 x 16 = 32 moves.
const LEVELS = [
    1 => ['name' => 'Snowflake',    'scramble' => 1, 'hints' => 5, 'previews' => 3],
    2 => ['name' => 'Candle',       'scramble' => 2, 'hints' => 3, 'previews' => 2],
    3 => ['name' => 'Star',         'scramble' => 4, 'hints' => 2, 'previews' => 1],
    4 => ['name' => 'Silent Night', 'scramble' => 8, 'hints' => 1, 'previews' => 0],
];
const START_LEVEL   = 2;
const LEVEL_UP_AT   = 2.0;   // average score at or below this (and no assists) = level up
const LEVEL_DOWN_AT = 4.0;   // average score at or above this = level down

// ---------- Boards ----------
// A board is an array of numbers, row by row. 0 = the empty spot.

// The solved board for a size. For 3: [1,2,3,4,5,6,7,8,0]
function solved_board($size) {
    $board = range(1, $size * $size - 1);   // range() is built in: [1, 2, ..., n]
    $board[] = 0;                            // $array[] = x adds x to the end (like JS push)
    return $board;
}

function is_solved($board, $size) {
    return $board === solved_board($size);
}

// "10,2,7,3" (how MySQL stores it) <-> [10, 2, 7, 3] (how the code uses it)
function board_from_text($text) {
    return array_map('intval', explode(',', $text));   // explode() is built in: like JS split()
}
function board_to_text($board) {
    return implode(',', $board);                         // implode() is built in: like JS join()
}

// How far every tile is from its home spot, added up. Bigger = more scrambled.
function manhattan($board, $size) {
    $total = 0;
    foreach ($board as $index => $tile) {
        if ($tile === 0) {
            continue;
        }
        $home = $tile - 1;
        $total += abs(intdiv($index, $size) - intdiv($home, $size))   // rows apart
                + abs($index % $size - $home % $size);                 // columns apart
    }
    return $total;
}

// Slide one tile into the empty spot. Returns the new board, or null if that move is illegal.
function move_tile($board, $size, $tile) {
    if (!is_int($tile) || $tile <= 0) {
        return null;
    }
    $tilePos  = array_search($tile, $board, true);   // array_search() is built in: like JS indexOf()
    $blankPos = array_search(0, $board, true);
    if ($tilePos === false) {
        return null;
    }
    $distance = abs(intdiv($tilePos, $size) - intdiv($blankPos, $size))
              + abs($tilePos % $size - $blankPos % $size);
    if ($distance !== 1) {
        return null;                                  // not next to the empty spot = illegal
    }
    $board[$blankPos] = $tile;
    $board[$tilePos]  = 0;
    return $board;
}

// Replay a whole list of moves. Returns the final board, or null if any move was illegal.
function apply_moves($board, $size, $moves) {
    foreach ($moves as $tile) {
        $board = move_tile($board, $size, $tile);
        if ($board === null) {
            return null;
        }
    }
    return $board;
}

// Make a new scrambled board for a size and level, using row/column slides.
// A slide pushes 1 or more tiles in the empty spot's row or column over by one.
// Every slide is just a chain of legal single moves, so the board is ALWAYS solvable,
// and playing the moves backwards (the solution path) solves it.
function generate_puzzle($size, $level) {
    $board   = solved_board($size);
    $target  = LEVELS[$level]['scramble'] * $size * $size;
    $moved   = [];          // every tile that moved, in order
    $lastDir = null;
    $directions = ['up' => [-1, 0], 'down' => [1, 0], 'left' => [0, -1], 'right' => [0, 1]];
    $opposite   = ['up' => 'down', 'down' => 'up', 'left' => 'right', 'right' => 'left'];

    while (count($moved) < $target) {
        $blank = array_search(0, $board, true);
        $row = intdiv($blank, $size);
        $col = $blank % $size;
        $options = [];

        foreach ($directions as $dir => $step) {
            if ($lastDir !== null && $dir === $opposite[$lastDir]) {
                continue;                              // never just undo the last slide
            }
            // Try sliding 1 tile, then 2, then 3... in this direction
            for ($k = 1; $k < $size; $k++) {
                $r = $row + $step[0] * $k;
                $c = $col + $step[1] * $k;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    break;                             // ran off the edge of the board
                }
                if (count($moved) + $k > $target) {
                    break;                             // would go past the target number of moves
                }
                $newBoard = $board;
                $tiles = [];
                $pos = $blank;
                for ($s = 1; $s <= $k; $s++) {
                    $next = ($row + $step[0] * $s) * $size + ($col + $step[1] * $s);
                    $tiles[] = $newBoard[$next];
                    $newBoard[$pos]  = $newBoard[$next];
                    $newBoard[$next] = 0;
                    $pos = $next;
                }
                $options[] = ['board' => $newBoard, 'tiles' => $tiles, 'dir' => $dir,
                              'mess' => manhattan($newBoard, $size)];
            }
        }
        if (count($options) === 0) {
            break;
        }

        // "Strategic": sort by most scrambled, then pick randomly from the top 3
        usort($options, function ($a, $b) {
            return $b['mess'] - $a['mess'];
        });
        $pick = $options[random_int(0, min(2, count($options) - 1))];

        $board   = $pick['board'];
        $moved   = array_merge($moved, $pick['tiles']);
        $lastDir = $pick['dir'];
    }

    return ['board' => $board, 'solution' => array_reverse($moved), 'par' => count($moved)];
}

// ---------- Levels (the Santa part) ----------

// A player's current level for one board size (Level 2 if they've never played it)
function get_level($conn, $userId, $size) {
    $stmt = $conn->prepare("SELECT level FROM skill_levels WHERE user_id = ? AND board_size = ?");
    $stmt->bind_param("ii", $userId, $size);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int) $row['level'] : START_LEVEL;
}

// THE RULE WE PROTECT (our invariant): only COMPLETED games can change a player's level.
// This query only reads rows with status = 'completed', so abandoned and in-progress games
// never count. It's only called from complete.php, after PHP confirms the puzzle was solved.
// Returns ['old' => level now, 'new' => next level, 'avg' => average score or null, 'games' => how many counted]
function compute_next_level($conn, $userId, $size) {
    $current = get_level($conn, $userId, $size);

    // The last 3 COMPLETED games at this level and board size
    $stmt = $conn->prepare(
        "SELECT s.moves, s.assisted, p.par
         FROM game_sessions s
         JOIN puzzles p ON p.puzzle_id = s.puzzle_id
         WHERE s.user_id = ? AND s.board_size = ? AND s.level = ?
           AND s.status = 'completed'
         ORDER BY s.ended_at DESC, s.session_id DESC
         LIMIT 3"
    );
    $stmt->bind_param("iii", $userId, $size, $current);
    $stmt->execute();
    $games = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);   // all rows as a list of arrays

    if (count($games) < 3) {
        return ['old' => $current, 'new' => $current, 'avg' => null, 'games' => count($games)];
    }

    // Score for each game = moves used / scramble moves (lower is better)
    $total = 0;
    $anyAssist = false;
    foreach ($games as $game) {
        $total += $game['moves'] / $game['par'];
        if ($game['assisted']) {
            $anyAssist = true;
        }
    }
    $avg = $total / 3;

    $new = $current;
    if ($avg <= LEVEL_UP_AT && !$anyAssist) {
        $new = min(4, $current + 1);
    } elseif ($avg >= LEVEL_DOWN_AT) {
        $new = max(1, $current - 1);
    }
    return ['old' => $current, 'new' => $new, 'avg' => round($avg, 2), 'games' => 3];
}

// Save a level change (only if the level actually changed)
function save_level_change($conn, $userId, $size, $change) {
    if ($change['new'] === $change['old']) {
        return;
    }
    $stmt = $conn->prepare(
        "INSERT INTO skill_levels (user_id, board_size, level) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE level = VALUES(level)"
    );
    $stmt->bind_param("iii", $userId, $size, $change['new']);
    $stmt->execute();

    $stmt = $conn->prepare(
        "INSERT INTO skill_history (user_id, board_size, old_level, new_level, avg_score)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iiiid", $userId, $size, $change['old'], $change['new'], $change['avg']);
    $stmt->execute();
}

// Which "level look" goes with a level (from the theme_rules table)
function theme_for_level($conn, $level) {
    $stmt = $conn->prepare(
        "SELECT theme_key FROM theme_rules WHERE min_level <= ? ORDER BY min_level DESC LIMIT 1"
    );
    $stmt->bind_param("i", $level);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? $row['theme_key'] : 'snowfall';
}

// Record one analytics event (player behavior, popularity, speed)
function log_event($conn, $userId, $type, $size = null, $pictureSet = null, $ms = null) {
    $stmt = $conn->prepare(
        "INSERT INTO analytics_events (user_id, event_type, board_size, picture_set, api_ms)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("isisi", $userId, $type, $size, $pictureSet, $ms);
    $stmt->execute();
}
