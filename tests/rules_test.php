<?php
// rules_test.php: tests the puzzle rules. No database needed.
// Run it from the project3 folder on Codd:    php tests/rules_test.php
//
// __DIR__ is built into PHP: it means "the folder THIS file is in" (tests/).
// We need it here because you run this from the terminal, where plain
// require "../api/..." would depend on which folder you happen to be in.
// Only run from the terminal, never from a browser visiting this URL
if (php_sapi_name() !== 'cli') {
    exit('Run this from the terminal.');
}

require __DIR__ . '/../api/game_rules.php';

$passed = 0;
$failed = 0;
function check($name, $condition) {
    global $passed, $failed;            // use the counters from outside this function
    if ($condition) {
        echo "PASS  $name\n";
        $passed++;
    } else {
        echo "FAIL  $name\n";
        $failed++;
    }
}

// Fixture board F1 from our proposal (4x4, Level 2, par 32). 0 = empty spot.
$F1 = [10, 2, 7, 3,
        6, 13, 9, 0,
        1, 15, 5, 4,
       14, 11, 12, 8];

// 1. Legal move: tile 9 is right next to the empty spot
$after = move_tile($F1, 4, 9);
check("tile 9 can move into the empty spot", $after !== null && $after[7] === 9 && $after[6] === 0);

// 2. Illegal move: tile 10 is far from the empty spot, so it's rejected and the board is untouched
check("tile 10 is rejected (not next to the empty spot)", move_tile($F1, 4, 10) === null);
check("the board did not change after the rejected move", $F1[0] === 10 && $F1[7] === 0);

// 3. Solved-board detection
check("solved 3x3 is detected", is_solved([1, 2, 3, 4, 5, 6, 7, 8, 0], 3));
check("unsolved board is not called solved", !is_solved($F1, 4));

// 4. Solvability: every generated board, at every size and level, replays to solved
foreach (BOARD_SIZES as $size) {
    foreach (array_keys(LEVELS) as $level) {
        $made = generate_puzzle($size, $level);
        $expectedPar = LEVELS[$level]['scramble'] * $size * $size;
        $replayed = apply_moves($made['board'], $size, $made['solution']);
        check("{$size}x{$size} level $level: scrambled, $expectedPar moves, and the solution path solves it",
              !is_solved($made['board'], $size)
              && $made['par'] === $expectedPar
              && $replayed !== null && is_solved($replayed, $size));
    }
}

// 5. A wrong move list does not count as a solve
$made = generate_puzzle(3, 2);
$replayed = apply_moves($made['board'], 3, array_slice($made['solution'], 1));   // skip the first move
check("a wrong move list is rejected or leaves the board unsolved",
      $replayed === null || !is_solved($replayed, 3));

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
