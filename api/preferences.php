<?php
// preferences.php: save the player's settings.
// JavaScript sends:  POST {"theme_mode": "day", "picture_set": "frosted_pines", "board_size": 6}
require "helpers.php";
require "game_rules.php";
require_method('POST');
$userId = require_login();
$in = read_json();

$themeMode  = get_string($in, 'theme_mode');
$pictureSet = get_string($in, 'picture_set');
$boardSize  = get_int($in, 'board_size');

// in_array() is built in: is this value in the list? (true = exact match only)
if (!in_array($themeMode, ['day', 'night'], true)
    || !in_array($pictureSet, PICTURE_SETS, true)
    || !in_array($boardSize, BOARD_SIZES, true)) {
    send_error(422, 'invalid_input', 'Invalid settings');
}

$stmt = $conn->prepare(
    "UPDATE preferences SET theme_mode = ?, picture_set = ?, board_size = ? WHERE user_id = ?"
);
$stmt->bind_param("ssii", $themeMode, $pictureSet, $boardSize, $userId);
$stmt->execute();

send_json([
    'ok' => true,
    'preferences' => ['theme_mode' => $themeMode, 'picture_set' => $pictureSet, 'board_size' => $boardSize],
]);
