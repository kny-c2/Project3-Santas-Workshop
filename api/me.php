<?php
// me.php: everything about the logged-in player, in one request.
// Devin's page calls this when it first loads.     GET
require "helpers.php";
require "game_rules.php";
require_method('GET');
$userId = require_login();

// ---- 1. Name ----
$stmt = $conn->prepare(
    "SELECT u.username, p.display_name
     FROM users u JOIN profiles p ON p.user_id = u.user_id
     WHERE u.user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    // Their account no longer exists: log them out
    $_SESSION = [];
    session_destroy();
    send_error(401, 'not_logged_in', 'Please log in first');
}

// ---- 2. Settings ----
$stmt = $conn->prepare("SELECT theme_mode, picture_set, board_size FROM preferences WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$prefs = $stmt->get_result()->fetch_assoc();
$prefs['board_size'] = (int) $prefs['board_size'];

// ---- 3. Level for every board size (Level 2 if they haven't played that size) ----
$levels = [];
foreach (BOARD_SIZES as $size) {
    $levels[$size] = START_LEVEL;
}
$stmt = $conn->prepare("SELECT board_size, level FROM skill_levels WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $levels[(int) $row['board_size']] = (int) $row['level'];
}

// ---- 4. Starlight Charms ----
$stmt = $conn->prepare("SELECT balance FROM user_charms WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$charms = (int) $stmt->get_result()->fetch_assoc()['balance'];

// ---- 5. All 4 gifts, each marked earned or not ----
// LEFT JOIN keeps every gift, even ones this player hasn't earned (earned_at is then null)
$stmt = $conn->prepare(
    "SELECT g.code, g.name, g.description, ug.earned_at
     FROM gifts g
     LEFT JOIN user_gifts ug ON ug.gift_id = g.gift_id AND ug.user_id = ?
     ORDER BY g.gift_id"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$gifts = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $row['earned'] = ($row['earned_at'] !== null);
    $gifts[] = $row;
}

// ---- 6. Story progress ----
$stmt = $conn->prepare("SELECT highest_unlocked, last_read FROM story_progress WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$story = $stmt->get_result()->fetch_assoc();

send_json([
    'ok'          => true,
    'user'        => ['user_id' => $userId, 'username' => $user['username'], 'display_name' => $user['display_name']],
    'preferences' => $prefs,
    'levels'      => $levels,
    'theme'       => theme_for_level($conn, $levels[$prefs['board_size']]),
    'charms'      => $charms,
    'gifts'       => $gifts,
    'story'       => ['highest_unlocked' => (int) $story['highest_unlocked'], 'last_read' => (int) $story['last_read']],
]);
