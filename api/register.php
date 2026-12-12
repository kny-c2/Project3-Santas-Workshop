<?php
// register.php: make a new account, then log the player in.
// JavaScript sends:  POST {"username": "...", "password": "...", "display_name": "..."}
require "helpers.php";
require_method('POST');
$in = read_json();

// ---- 1. Pull out the fields ----
$username = trim(get_string($in, 'username'));
$password = get_string($in, 'password');          // not trimmed: spaces can be part of a password
$display  = trim(get_string($in, 'display_name'));
if ($display === '') {
    $display = $username;                          // no display name? use the username
}

// ---- 2. Check them on the server (never trust what the browser sends) ----
if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
    send_error(422, 'invalid_input', 'Username must be 3-30 letters, numbers, or _');
}
if (strlen($password) < 8 || strlen($password) > 72) {
    send_error(422, 'invalid_input', 'Password must be 8-72 characters');
}
if (mb_strlen($display) > 50) {
    send_error(422, 'invalid_input', 'Display name must be 50 characters or fewer');
}

// ---- 3. Scramble the password. We never store the real one. ----
$hash = password_hash($password, PASSWORD_DEFAULT);

// ---- 4. Create every row a new player needs, all-or-nothing (a transaction) ----
$conn->begin_transaction();
try {
    $stmt = $conn->prepare("INSERT INTO users (username) VALUES (?)");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $userId = $conn->insert_id;                    // the user_id MySQL just made

    $stmt = $conn->prepare("INSERT INTO auth_credentials (user_id, password_hash) VALUES (?, ?)");
    $stmt->bind_param("is", $userId, $hash);
    $stmt->execute();

    $stmt = $conn->prepare("INSERT INTO profiles (user_id, display_name) VALUES (?, ?)");
    $stmt->bind_param("is", $userId, $display);
    $stmt->execute();

    // These 3 tables only need the user_id. Every other column uses its DEFAULT.
    // (The table names come from this fixed list, never from the player, so this is safe.)
    foreach (['preferences', 'user_charms', 'story_progress'] as $table) {
        $stmt = $conn->prepare("INSERT INTO $table (user_id) VALUES (?)");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }

    $conn->commit();                               // save all of it
} catch (mysqli_sql_exception $e) {
    $conn->rollback();                             // undo all of it
    if ($e->getCode() === 1062) {                  // 1062 = duplicate value in a UNIQUE column
        send_error(409, 'username_taken', 'That username is already taken');
    }
    throw $e;                                      // anything else: helpers.php sends a 500
}

// ---- 5. Log them in by remembering their user_id in the session ----
session_regenerate_id(true);                       // fresh session ID = harder to hijack
$_SESSION['user_id'] = $userId;

send_json([
    'ok'   => true,
    'user' => ['user_id' => $userId, 'username' => $username, 'display_name' => $display],
]);
