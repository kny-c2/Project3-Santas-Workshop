<?php
// stats.php: the logged-in player's stats page.     GET
// Everything is computed from their real saved games, per board size.
require "helpers.php";
require "game_rules.php";
require_method('GET');
$userId = require_login();

// SUM(status = 'completed') counts the rows where that's true (true = 1, false = 0)
// AVG(CASE WHEN ... END) averages only the completed games
$stmt = $conn->prepare(
    "SELECT board_size,
            COUNT(*)                                            AS started,
            SUM(status = 'completed')                           AS completed,
            SUM(status = 'abandoned')                           AS abandoned,
            AVG(CASE WHEN status = 'completed' THEN moves END)   AS avg_moves,
            AVG(CASE WHEN status = 'completed' THEN seconds END) AS avg_seconds,
            SUM(status = 'completed' AND assisted)              AS assisted_runs
     FROM game_sessions
     WHERE user_id = ?
     GROUP BY board_size
     ORDER BY board_size"
);
$stmt->bind_param("i", $userId);
$stmt->execute();

$sizes = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $size = (int) $row['board_size'];
    $sizes[] = [
        'board_size'    => $size,
        'level'         => get_level($conn, $userId, $size),
        'started'       => (int) $row['started'],
        'completed'     => (int) $row['completed'],
        'abandoned'     => (int) $row['abandoned'],
        'avg_moves'     => $row['avg_moves']   === null ? null : round((float) $row['avg_moves'], 1),
        'avg_seconds'   => $row['avg_seconds'] === null ? null : round((float) $row['avg_seconds'], 1),
        'assisted_runs' => (int) $row['assisted_runs'],
    ];
}

$stmt = $conn->prepare(
    "SELECT board_size, old_level, new_level, avg_score, created_at
     FROM skill_history WHERE user_id = ?
     ORDER BY created_at DESC, history_id DESC LIMIT 20"
);
$stmt->bind_param("i", $userId);
$stmt->execute();

$history = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $history[] = [
        'board_size' => (int) $row['board_size'],
        'old_level'  => (int) $row['old_level'],
        'new_level'  => (int) $row['new_level'],
        'avg_score'  => (float) $row['avg_score'],
        'changed_at' => $row['created_at'],
    ];
}

send_json(['ok' => true, 'sizes' => $sizes, 'level_history' => $history]);
