<?php
// story.php: read one chapter of "The Lamplighter's Silent Night".
// GET story.php?chapter=2
// Locked chapters are refused, and the player's progress doesn't change.
require "helpers.php";
require_method('GET');
$userId = require_login();

$chapter = get_query_int('chapter');
if ($chapter === null || $chapter < 1) {
    send_error(422, 'invalid_input', 'Need a chapter number');
}

$stmt = $conn->prepare("SELECT highest_unlocked FROM story_progress WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$highest = (int) $stmt->get_result()->fetch_assoc()['highest_unlocked'];

if ($chapter > $highest) {
    send_error(403, 'locked', 'Finish more puzzles to unlock this chapter');
}

$stmt = $conn->prepare("SELECT chapter_no, title, body FROM story_chapters WHERE chapter_no = ?");
$stmt->bind_param("i", $chapter);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    send_error(404, 'not_found', 'That chapter does not exist');
}

// Remember where they are, so the story page can pick up here next time
$stmt = $conn->prepare("UPDATE story_progress SET last_read = ? WHERE user_id = ?");
$stmt->bind_param("ii", $chapter, $userId);
$stmt->execute();

send_json([
    'ok'               => true,
    'chapter'          => ['chapter_no' => (int) $row['chapter_no'], 'title' => $row['title'], 'body' => $row['body']],
    'highest_unlocked' => $highest,
]);
