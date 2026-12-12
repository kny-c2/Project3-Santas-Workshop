<?php
// new_puzzle.php: start a game.
//   Shuffle: {"board_size": 4, "picture_set": "moonlit_village", "puzzle_id": null}  -> brand-new board
//   Reset:   {"board_size": 4, "picture_set": "moonlit_village", "puzzle_id": 12}    -> same board again
// Either way, any unfinished game gets marked 'abandoned', so it never counts toward the level.
require "helpers.php";
require "game_rules.php";
require_method('POST');
$userId = require_login();
$in = read_json();

$boardSize  = get_int($in, 'board_size');
$pictureSet = get_string($in, 'picture_set');
$puzzleId   = get_int($in, 'puzzle_id');        // null = shuffle a new one

if (!in_array($boardSize, BOARD_SIZES, true) || !in_array($pictureSet, PICTURE_SETS, true)) {
    send_error(422, 'invalid_input', 'Invalid board size or picture set');
}

$conn->begin_transaction();
try {
    // ---- 1. Abandon any game they left unfinished ----
    $stmt = $conn->prepare(
        "UPDATE game_sessions SET status = 'abandoned', ended_at = NOW()
         WHERE user_id = ? AND status = 'in_progress'"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    if ($puzzleId !== null) {
        // ---- 2a. Reset: load the same board ----
        $stmt = $conn->prepare("SELECT board_size, level, start_board FROM puzzles WHERE puzzle_id = ?");
        $stmt->bind_param("i", $puzzleId);
        $stmt->execute();
        $puzzle = $stmt->get_result()->fetch_assoc();
        if (!$puzzle) {
            $conn->rollback();
            send_error(404, 'not_found', 'That puzzle does not exist');
        }
        $boardSize = (int) $puzzle['board_size'];
        $level     = (int) $puzzle['level'];
        $tiles     = board_from_text($puzzle['start_board']);
    } else {
        // ---- 2b. Shuffle: make a new board at the player's level ----
        $level = get_level($conn, $userId, $boardSize);
        $made  = generate_puzzle($boardSize, $level);
        $tiles = $made['board'];

        $startText    = board_to_text($made['board']);
        $solutionText = board_to_text($made['solution']);
        $stmt = $conn->prepare(
            "INSERT INTO puzzles (board_size, level, start_board, solution_path, par) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iissi", $boardSize, $level, $startText, $solutionText, $made['par']);
        $stmt->execute();
        $puzzleId = $conn->insert_id;
    }

    // ---- 3. Start the new game ----
    $stmt = $conn->prepare(
        "INSERT INTO game_sessions (user_id, puzzle_id, board_size, level, picture_set) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iiiis", $userId, $puzzleId, $boardSize, $level, $pictureSet);
    $stmt->execute();
    $sessionId = $conn->insert_id;

    log_event($conn, $userId, 'puzzle_started', $boardSize, $pictureSet);
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    throw $e;
}

// ---- 4. How many charms they have ----
$stmt = $conn->prepare("SELECT balance FROM user_charms WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$charms = (int) $stmt->get_result()->fetch_assoc()['balance'];

send_json([
    'ok'         => true,
    'session_id' => $sessionId,
    'puzzle'     => ['puzzle_id' => $puzzleId, 'board_size' => $boardSize, 'level' => $level, 'tiles' => $tiles],
    'allowance'  => ['hints' => LEVELS[$level]['hints'], 'previews' => LEVELS[$level]['previews']],
    'charms'     => $charms,
]);
