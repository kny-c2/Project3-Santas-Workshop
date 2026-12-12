<?php
// use_assist.php: use a hint, a preview, or a Starlight Charm (which adds 1 extra hint).
// JavaScript sends:  POST {"session_id": 57, "type": "hint"}     type = "hint", "preview", or "charm"
// Ask FIRST, then show the hint/preview only if this says ok.
require "helpers.php";
require "game_rules.php";
require_method('POST');
$userId = require_login();
$in = read_json();

$sessionId = get_int($in, 'session_id');
$type      = get_string($in, 'type');
if ($sessionId === null || !in_array($type, ['hint', 'preview', 'charm'], true)) {
    send_error(422, 'invalid_input', 'Need a session_id and a type of hint, preview, or charm');
}

$conn->begin_transaction();
try {
    // FOR UPDATE locks this row until we commit, so two clicks at once can't both spend the last hint
    $stmt = $conn->prepare(
        "SELECT user_id, level, status, hints_used, previews_used, charms_used
         FROM game_sessions WHERE session_id = ? FOR UPDATE"
    );
    $stmt->bind_param("i", $sessionId);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();

    if (!$game) {
        $conn->rollback();
        send_error(404, 'not_found', 'That game does not exist');
    }
    if ((int) $game['user_id'] !== $userId) {
        $conn->rollback();
        send_error(403, 'not_your_game', 'That is not your game');
    }
    if ($game['status'] !== 'in_progress') {
        $conn->rollback();
        send_error(409, 'game_over', 'That game is already over');
    }

    $level      = (int) $game['level'];
    $hintsUsed  = (int) $game['hints_used'];
    $prevUsed   = (int) $game['previews_used'];
    $charmsUsed = (int) $game['charms_used'];
    $hintsAllowed = LEVELS[$level]['hints'] + $charmsUsed;   // each charm adds 1 hint
    $prevAllowed  = LEVELS[$level]['previews'];

    if ($type === 'hint') {
        if ($hintsUsed >= $hintsAllowed) {
            $conn->rollback();
            send_error(409, 'none_left', 'No hints left');
        }
        $hintsUsed++;
    } elseif ($type === 'preview') {
        if ($prevUsed >= $prevAllowed) {
            $conn->rollback();
            send_error(409, 'none_left', 'No previews left');
        }
        $prevUsed++;
    } else {
        // Charm: take 1 from their balance (CHECK (balance >= 0) in the table backs this up)
        $stmt = $conn->prepare("SELECT balance FROM user_charms WHERE user_id = ? FOR UPDATE");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $balance = (int) $stmt->get_result()->fetch_assoc()['balance'];
        if ($balance < 1) {
            $conn->rollback();
            send_error(409, 'none_left', 'No Starlight Charms left');
        }
        $stmt = $conn->prepare("UPDATE user_charms SET balance = balance - 1 WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $charmsUsed++;
        $hintsAllowed++;
    }

    // Any assist marks the game as assisted (it goes on the separate leaderboard)
    $stmt = $conn->prepare(
        "UPDATE game_sessions
         SET hints_used = ?, previews_used = ?, charms_used = ?, assisted = TRUE
         WHERE session_id = ?"
    );
    $stmt->bind_param("iiii", $hintsUsed, $prevUsed, $charmsUsed, $sessionId);
    $stmt->execute();

    $stmt = $conn->prepare("SELECT balance FROM user_charms WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $charms = (int) $stmt->get_result()->fetch_assoc()['balance'];

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    throw $e;
}

send_json([
    'ok'        => true,
    'remaining' => ['hints' => $hintsAllowed - $hintsUsed, 'previews' => $prevAllowed - $prevUsed],
    'charms'    => $charms,
]);
