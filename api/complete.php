<?php
// complete.php: save a solved game, update the level, hand out rewards.
// JavaScript sends:  POST {"session_id": 57, "moves": [9, 13, 6, ...], "seconds": 94}
// Call this ONCE, when the board is solved.
require "helpers.php";
require "game_rules.php";
require_method('POST');
$startTime = microtime(true);          // built in: the time right now, in seconds (for analytics)
$userId = require_login();
$in = read_json();

// ---- 1. Check the input ----
$sessionId = get_int($in, 'session_id');
$seconds   = get_int($in, 'seconds');
$moves     = $in['moves'] ?? null;     // ?? = "use null if it's missing"

if ($sessionId === null || $seconds === null || $seconds < 0 || $seconds > 86400) {
    send_error(422, 'invalid_input', 'Need a session_id and seconds between 0 and 86400');
}
if (!is_array($moves) || count($moves) > 100000) {
    send_error(422, 'invalid_input', 'moves must be a list of tile numbers');
}
foreach ($moves as $tile) {
    if (!is_int($tile)) {
        send_error(422, 'invalid_input', 'moves must be a list of tile numbers');
    }
}

$conn->begin_transaction();
try {
    // ---- 2. Load the game + its starting board (locked until we commit) ----
    $stmt = $conn->prepare(
        "SELECT s.user_id, s.board_size, s.level, s.status, s.assisted, s.picture_set,
                p.start_board, p.par
         FROM game_sessions s JOIN puzzles p ON p.puzzle_id = s.puzzle_id
         WHERE s.session_id = ? FOR UPDATE"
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
        // Already completed or abandoned. This also stops the same win from being saved twice.
        $conn->rollback();
        send_error(409, 'game_over', 'That game is already over');
    }

    $size     = (int) $game['board_size'];
    $assisted = (bool) $game['assisted'];

    // ---- 3. Don't trust the browser: replay the moves on the real starting board ----
    $finalBoard = apply_moves(board_from_text($game['start_board']), $size, $moves);
    if ($finalBoard === null || !is_solved($finalBoard, $size)) {
        $conn->rollback();
        send_error(422, 'not_solved', 'Those moves do not solve this puzzle');
    }

    $moveCount = count($moves);
    $score     = round($moveCount / (int) $game['par'], 2);
    $moveLog   = implode(',', $moves);

    // ---- 4. Mark the game completed ----
    $stmt = $conn->prepare(
        "UPDATE game_sessions
         SET status = 'completed', ended_at = NOW(), moves = ?, seconds = ?, move_log = ?
         WHERE session_id = ?"
    );
    $stmt->bind_param("iisi", $moveCount, $seconds, $moveLog, $sessionId);
    $stmt->execute();

    // ---- 5. Level check (only completed games count: see compute_next_level) ----
    $change = compute_next_level($conn, $userId, $size);
    save_level_change($conn, $userId, $size, $change);

    // ---- 6. Gifts ----
    $qualifies = ['first_light'];                    // any finished puzzle
    if (!$assisted) {
        $qualifies[] = 'steady_hands';               // no hints, previews, or charms
    }
    if ($change['new'] >= 3) {
        $qualifies[] = 'shining_star';               // reached Level 3
    }
    if ($size >= 8) {
        $qualifies[] = 'big_night';                  // 8x8 or 10x10
    }
    // INSERT IGNORE skips the row if they already have that gift (the PRIMARY KEY blocks duplicates)
    $newGifts = [];
    foreach ($qualifies as $code) {
        $stmt = $conn->prepare(
            "INSERT IGNORE INTO user_gifts (user_id, gift_id, session_id)
             SELECT ?, gift_id, ? FROM gifts WHERE code = ?"
        );
        $stmt->bind_param("iis", $userId, $sessionId, $code);
        $stmt->execute();
        if ($stmt->affected_rows === 1) {            // 1 row added = brand-new gift
            $stmt = $conn->prepare("SELECT code, name FROM gifts WHERE code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $newGifts[] = $stmt->get_result()->fetch_assoc();
        }
    }

    // ---- 7. Starlight Charm: earned by finishing without any assists ----
    $charmEarned = false;
    if (!$assisted) {
        $stmt = $conn->prepare("UPDATE user_charms SET balance = balance + 1 WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $charmEarned = true;
    }
    $stmt = $conn->prepare("SELECT balance FROM user_charms WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $charms = (int) $stmt->get_result()->fetch_assoc()['balance'];

    // ---- 8. Story: unlock the next chapter (there are 6) ----
    $chapterUnlocked = null;
    $stmt = $conn->prepare(
        "UPDATE story_progress SET highest_unlocked = highest_unlocked + 1
         WHERE user_id = ? AND highest_unlocked < 6"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    if ($stmt->affected_rows === 1) {
        $stmt = $conn->prepare("SELECT highest_unlocked FROM story_progress WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $chapterUnlocked = (int) $stmt->get_result()->fetch_assoc()['highest_unlocked'];
    }

    // ---- 9. Analytics: what happened + how long this request took ----
    $ms = (int) round((microtime(true) - $startTime) * 1000);
    log_event($conn, $userId, 'puzzle_completed', $size, $game['picture_set'], $ms);

    $conn->commit();                                 // save ALL of the above together
} catch (Throwable $e) {
    $conn->rollback();                               // or none of it
    throw $e;
}

send_json([
    'ok'      => true,
    'result'  => ['moves' => $moveCount, 'seconds' => $seconds, 'score' => $score, 'assisted' => $assisted],
    'level'   => ['board_size' => $size, 'old' => $change['old'], 'new' => $change['new']],
    'theme'   => theme_for_level($conn, $change['new']),
    'rewards' => [
        'gifts'            => $newGifts,
        'charm_earned'     => $charmEarned,
        'charms'           => $charms,
        'chapter_unlocked' => $chapterUnlocked,
    ],
]);
