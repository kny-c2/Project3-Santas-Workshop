<?php
// difficulty_test.php: OUR ARCHITECTURE ANCHOR TEST (from the proposal).
// Proves the invariant: a quit (abandoned) game never changes a player's level.
// Run it from the project3 folder on Codd:    php tests/difficulty_test.php
//
// Scenario (fixture board F1, 4x4, Level 2, par 32):
//   game 1: completed, 80 moves  -> score 2.50
//   game 2: completed, 72 moves  -> score 2.25
//   game 3: completed, 88 moves  -> score 2.75
//   game 4: QUIT after 10 moves  -> must not count
// Expected: average of games 1-3 = 2.50 -> player STAYS at Level 2.
// If the quit game counted, games 2-4 would average 1.77 -> wrongly Level 3.
//
// The FAILING/PASSING pair for the video:
//   1. In api/game_rules.php, delete the line  AND s.status = 'completed'  -> run this -> FAIL (Level 3)
//   2. Put the line back -> run this -> PASS (Level 2)
// Only run from the terminal, never from a browser visiting this URL
if (php_sapi_name() !== 'cli') {
    exit('Run this from the terminal.');
}

require __DIR__ . '/../api/db.php';
require __DIR__ . '/../api/game_rules.php';

$F1 = '10,2,7,3,6,13,9,0,1,15,5,4,14,11,12,8';
$username = 'zz_anchor_test';

// ---- Set up a fake player with the 4 games (cleaned up at the end) ----
$conn->query("DELETE FROM users WHERE username = '$username'");   // leftovers from an old run
$conn->query("INSERT INTO users (username) VALUES ('$username')");
$userId = $conn->insert_id;

$conn->query("INSERT INTO puzzles (board_size, level, start_board, solution_path, par)
              VALUES (4, 2, '$F1', 'fixture', 32)");
$puzzleId = $conn->insert_id;

$games = [
    ['completed', 80, 'NOW() - INTERVAL 4 MINUTE'],
    ['completed', 72, 'NOW() - INTERVAL 3 MINUTE'],
    ['completed', 88, 'NOW() - INTERVAL 2 MINUTE'],
    ['abandoned', 10, 'NOW() - INTERVAL 1 MINUTE'],   // newest, so it WOULD count if the rule broke
];
foreach ($games as $g) {
    $conn->query("INSERT INTO game_sessions
                    (user_id, puzzle_id, board_size, level, picture_set, status, ended_at, moves, seconds)
                  VALUES ($userId, $puzzleId, 4, 2, 'moonlit_village', '{$g[0]}', {$g[2]}, {$g[1]}, 60)");
}

// ---- Run the real function from game_rules.php ----
$result = compute_next_level($conn, $userId, 4);

echo "Games counted: {$result['games']}\n";
echo "Average score: {$result['avg']}\n";
echo "Level: {$result['old']} -> {$result['new']}\n";

$pass = ($result['games'] === 3 && $result['avg'] == 2.5 && $result['new'] === 2);
echo $pass ? "PASS  quit game ignored, player stays at Level 2\n"
           : "FAIL  expected 3 games, average 2.50, Level 2\n";

// ---- Clean up (deleting the user also deletes their games) ----
$conn->query("DELETE FROM users WHERE user_id = $userId");
$conn->query("DELETE FROM puzzles WHERE puzzle_id = $puzzleId");

exit($pass ? 0 : 1);
