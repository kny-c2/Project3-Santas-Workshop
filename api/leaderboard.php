<?php
// leaderboard.php: top 25 completed games for one board size + level.
// GET leaderboard.php?board_size=4&level=2&assisted=0
// Ranked by fewest moves, then fewest seconds, then whoever finished first.
// Assisted and unassisted games are kept separate, so they're never compared.
require "helpers.php";
require "game_rules.php";
require_method('GET');

$boardSize = get_query_int('board_size');
$level     = get_query_int('level');
$assisted  = get_query_int('assisted');

if (!in_array($boardSize, BOARD_SIZES, true) || !in_array($level, array_keys(LEVELS), true) || !in_array($assisted, [0, 1], true)) {
    send_error(422, 'invalid_input', 'Need board_size, level (1-4), and assisted (0 or 1)');
}

$stmt = $conn->prepare(
    "SELECT p.display_name, s.moves, s.seconds, s.picture_set, s.ended_at
     FROM game_sessions s JOIN profiles p ON p.user_id = s.user_id
     WHERE s.status = 'completed' AND s.board_size = ? AND s.level = ? AND s.assisted = ?
     ORDER BY s.moves ASC, s.seconds ASC, s.ended_at ASC, s.session_id ASC
     LIMIT 25"
);
$stmt->bind_param("iii", $boardSize, $level, $assisted);
$stmt->execute();

$rows = [];
$rank = 1;
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $rows[] = [
        'rank'         => $rank++,
        'display_name' => $row['display_name'],
        'moves'        => (int) $row['moves'],
        'seconds'      => (int) $row['seconds'],
        'picture_set'  => $row['picture_set'],
        'finished_at'  => $row['ended_at'],
    ];
}

send_json(['ok' => true, 'rows' => $rows]);
