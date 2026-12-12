<?php
// login.php: check a username + password and log the player in.
// JavaScript sends:  POST {"username": "...", "password": "..."}
require "helpers.php";
require_method('POST');
$in = read_json();

$username = trim(get_string($in, 'username'));
$password = get_string($in, 'password');
if ($username === '' || $password === '') {
    send_error(422, 'invalid_input', 'Enter a username and password');
}

// Find the player. JOIN glues the matching rows from 3 tables into one result row.
$stmt = $conn->prepare(
    "SELECT u.user_id, u.username, p.display_name, a.password_hash
     FROM users u
     JOIN auth_credentials a ON a.user_id = u.user_id
     JOIN profiles p         ON p.user_id = u.user_id
     WHERE u.username = ?"
);
$stmt->bind_param("s", $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();         // one row as an array, or null if no match

// Same message whether the username OR the password was wrong,
// so nobody can use this page to find out which usernames exist.
if (!$row || !password_verify($password, $row['password_hash'])) {
    send_error(401, 'bad_login', 'Wrong username or password');
}

$userId = (int) $row['user_id'];

$stmt = $conn->prepare("UPDATE auth_credentials SET last_login_at = NOW() WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();

session_regenerate_id(true);
$_SESSION['user_id'] = $userId;

send_json([
    'ok'   => true,
    'user' => ['user_id' => $userId, 'username' => $row['username'], 'display_name' => $row['display_name']],
]);
