<?php
// helpers.php: shared tools that every API file uses.
// Every API file starts with require "helpers.php"

// While we're building, put the real error message in the JSON so we can debug.
// Change this to false before submitting, so players never see server details.
const DEBUG = true;

// Never print PHP warnings onto the page. A warning is HTML, and HTML mixed into
// our JSON breaks it. (That's the "Unexpected token '<'" error on the course demo.)
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Tell the browser that everything these files send back is JSON
header('Content-Type: application/json; charset=utf-8');

// Send data back to the JavaScript as JSON, then stop the script
function send_json($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Send an error in our standard shape:  {"ok": false, "code": "...", "error": "..."}
function send_error($status, $code, $message) {
    send_json(['ok' => false, 'code' => $code, 'error' => $message], $status);
}

// If anything crashes (like the database), send a clean JSON error instead of a broken page
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    $body = ['ok' => false, 'code' => 'server_error', 'error' => 'Something went wrong on the server'];
    if (DEBUG) {
        $body['detail'] = $e->getMessage();
    }
    http_response_code(500);
    echo json_encode($body);
});

// Only allow one kind of request (GET or POST) for a file
function require_method($method) {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        send_error(405, 'wrong_method', "Use $method for this request");
    }
}

// Read the JSON that JavaScript sent with fetch() and turn it into a PHP array
function read_json() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        send_error(400, 'bad_json', 'Request was not valid JSON');
    }
    return $data;
}

// Get one text field from the request. Returns '' if it's missing or not text.
function get_string($in, $key) {
    if (isset($in[$key]) && is_string($in[$key])) {
        return $in[$key];
    }
    return '';
}

// Get one whole-number field from the request. Returns null if it's missing or not a whole number.
function get_int($in, $key) {
    if (isset($in[$key]) && is_int($in[$key])) {
        return $in[$key];
    }
    return null;
}

// Get one whole number from the URL (like leaderboard.php?board_size=4). Returns null if it's not one.
function get_query_int($key) {
    if (!isset($_GET[$key])) {
        return null;
    }
    $value = filter_var($_GET[$key], FILTER_VALIDATE_INT);
    return ($value === false) ? null : $value;
}

// Stop with a 401 if nobody is logged in. Otherwise return their user_id.
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        send_error(401, 'not_logged_in', 'Please log in first');
    }
    return (int) $_SESSION['user_id'];
}

// Start (or pick back up) the PHP session, same as Chez Session
session_start();
// Connect to MySQL. This gives every API file the $conn variable.
require "db.php";