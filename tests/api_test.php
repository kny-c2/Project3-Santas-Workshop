<?php
// api_test.php: tests every PHP file the way Devin's page will use them, over the web.
// Run it from the project3 folder on Codd:    php tests/api_test.php
// (To test a different address:              php tests/api_test.php http://other/address/api/)
//
// It makes a throwaway player, plays a full game, checks every rejection,
// then deletes the throwaway player.
// Only run from the terminal, never from a browser visiting this URL
if (php_sapi_name() !== 'cli') {
    exit('Run this from the terminal.');
}

require __DIR__ . '/../api/db.php';
require __DIR__ . '/../api/game_rules.php';

$base = $argv[1] ?? 'https://codd.cs.gsu.edu/~kcao9/webprog/project3/api/';
$cookie = '';      // the "membership card" (session cookie) PHP gives us at login

// Send one request. Returns [HTTP status, decoded JSON]
function call($method, $file, $body = null) {
    global $base, $cookie;
    $headers = "Content-Type: application/json\r\n";
    if ($cookie !== '') {
        $headers .= "Cookie: $cookie\r\n";
    }
    $options = ['http' => ['method' => $method, 'header' => $headers, 'ignore_errors' => true]];
    if ($body !== null) {
        $options['http']['content'] = is_string($body) ? $body : json_encode($body);
    }
    $text = file_get_contents($base . $file, false, stream_context_create($options));

    // $http_response_header is filled in by PHP with the response's headers
    $status = (int) explode(' ', $http_response_header[0])[1];
    foreach ($http_response_header as $line) {
        if (stripos($line, 'Set-Cookie: PHPSESSID=') === 0) {
            $cookie = explode(';', substr($line, 12))[0];   // keep "PHPSESSID=..."
        }
    }
    return [$status, json_decode($text, true)];
}

$passed = 0;
$failed = 0;
function check($name, $condition) {
    global $passed, $failed;
    echo ($condition ? "PASS  " : "FAIL  ") . $name . "\n";
    $condition ? $passed++ : $failed++;
}

$username = 'zz_api_test_' . time();
$password = 'snowfall123';

// ---- Accounts ----
list($s, $r) = call('POST', 'register.php', ['username' => $username, 'password' => $password, 'display_name' => 'Test Elf']);
check("register makes an account", $s === 200 && $r['ok'] === true);

list($s, $r) = call('POST', 'register.php', ['username' => $username, 'password' => $password]);
check("same username again is rejected (409)", $s === 409 && $r['code'] === 'username_taken');

list($s, $r) = call('POST', 'register.php', ['username' => 'ab', 'password' => 'short']);
check("bad username/password is rejected (422)", $s === 422);

list($s, $r) = call('POST', 'login.php', 'this is not json');
check("broken JSON is rejected (400)", $s === 400 && $r['code'] === 'bad_json');

list($s, $r) = call('POST', 'login.php', ['username' => $username, 'password' => 'wrongpass1']);
check("wrong password is rejected (401)", $s === 401 && $r['code'] === 'bad_login');

list($s, $r) = call('POST', 'login.php', ['username' => $username, 'password' => $password]);
check("right password logs in", $s === 200 && $r['ok'] === true);

list($s, $r) = call('GET', 'me.php');
check("me.php shows Level 2, 0 charms, chapter 1", $s === 200 && $r['levels']['4'] === 2
      && $r['charms'] === 0 && $r['story']['highest_unlocked'] === 1 && count($r['gifts']) === 4);

list($s, $r) = call('POST', 'preferences.php', ['theme_mode' => 'day', 'picture_set' => 'frosted_pines', 'board_size' => 3]);
check("preferences save", $s === 200 && $r['preferences']['board_size'] === 3);

list($s, $r) = call('POST', 'preferences.php', ['theme_mode' => 'day', 'picture_set' => 'frosted_pines', 'board_size' => 5]);
check("a 5x5 board size is rejected (422)", $s === 422);

// ---- Game 1: abandoned ----
list($s, $r) = call('POST', 'new_puzzle.php', ['board_size' => 3, 'picture_set' => 'frosted_pines', 'puzzle_id' => null]);
check("new 3x3 puzzle has 9 tiles", $s === 200 && count($r['puzzle']['tiles']) === 9);
$abandonedSession = $r['session_id'];
$puzzleIds = [$r['puzzle']['puzzle_id']];

// Game 2 (Reset = same puzzle). Starting it should abandon game 1.
list($s, $r) = call('POST', 'new_puzzle.php', ['board_size' => 3, 'picture_set' => 'frosted_pines', 'puzzle_id' => $puzzleIds[0]]);
check("reset gives the same puzzle", $s === 200 && $r['puzzle']['puzzle_id'] === $puzzleIds[0]);
$sessionId = $r['session_id'];

$stmt = $conn->prepare("SELECT status FROM game_sessions WHERE session_id = ?");
$stmt->bind_param("i", $abandonedSession);
$stmt->execute();
check("the unfinished game was marked abandoned", $stmt->get_result()->fetch_assoc()['status'] === 'abandoned');

// ---- Finishing ----
list($s, $r) = call('POST', 'complete.php', ['session_id' => $sessionId, 'moves' => [1, 2, 3], 'seconds' => 30]);
check("moves that don't solve it are rejected (422)", $s === 422 && $r['code'] === 'not_solved');

list($s, $r) = call('POST', 'use_assist.php', ['session_id' => $sessionId, 'type' => 'charm']);
check("using a charm with 0 charms is rejected (409)", $s === 409 && $r['code'] === 'none_left');

// Get the real solution straight from MySQL (only this test can do that; players can't)
$stmt = $conn->prepare("SELECT solution_path FROM puzzles WHERE puzzle_id = ?");
$stmt->bind_param("i", $puzzleIds[0]);
$stmt->execute();
$solution = board_from_text($stmt->get_result()->fetch_assoc()['solution_path']);

list($s, $r) = call('POST', 'complete.php', ['session_id' => $sessionId, 'moves' => $solution, 'seconds' => 45]);
$codes = array_column($r['rewards']['gifts'] ?? [], 'code');   // just the gift codes
check("solving it saves the game", $s === 200 && $r['ok'] === true);
check("unassisted win earns First Light + Steady Hands, 1 charm, chapter 2",
      in_array('first_light', $codes) && in_array('steady_hands', $codes)
      && $r['rewards']['charms'] === 1 && $r['rewards']['chapter_unlocked'] === 2);

list($s, $r) = call('POST', 'complete.php', ['session_id' => $sessionId, 'moves' => $solution, 'seconds' => 45]);
check("saving the same win twice is rejected (409)", $s === 409 && $r['code'] === 'game_over');

list($s, $r) = call('GET', 'leaderboard.php?board_size=3&level=2&assisted=0');
$names = array_column($r['rows'] ?? [], 'display_name');
check("the win shows on the unassisted leaderboard", $s === 200 && in_array('Test Elf', $names));

// ---- Game 3: assisted ----
list($s, $r) = call('POST', 'new_puzzle.php', ['board_size' => 3, 'picture_set' => 'moonlit_village', 'puzzle_id' => null]);
$sessionId = $r['session_id'];
$puzzleIds[] = $r['puzzle']['puzzle_id'];

list($s, $r) = call('POST', 'use_assist.php', ['session_id' => $sessionId, 'type' => 'charm']);
check("spending the 1 charm works and adds a hint (3 -> 4)", $s === 200 && $r['charms'] === 0 && $r['remaining']['hints'] === 4);

list($s, $r) = call('POST', 'use_assist.php', ['session_id' => $sessionId, 'type' => 'preview']);
list($s, $r) = call('POST', 'use_assist.php', ['session_id' => $sessionId, 'type' => 'preview']);
check("2 previews allowed at Level 2", $s === 200 && $r['remaining']['previews'] === 0);
list($s, $r) = call('POST', 'use_assist.php', ['session_id' => $sessionId, 'type' => 'preview']);
check("a 3rd preview is rejected (409)", $s === 409 && $r['code'] === 'none_left');

// ---- Story ----
list($s, $r) = call('GET', 'story.php?chapter=2');
check("chapter 2 is unlocked", $s === 200 && $r['chapter']['title'] === 'The First Lantern');
list($s, $r) = call('GET', 'story.php?chapter=6');
check("chapter 6 is still locked (403)", $s === 403 && $r['code'] === 'locked');

// ---- Stats ----
list($s, $r) = call('GET', 'stats.php');
check("stats: 3 started, 1 completed, 1 abandoned on 3x3", $s === 200 && $r['sizes'][0]['started'] === 3
      && $r['sizes'][0]['completed'] === 1 && $r['sizes'][0]['abandoned'] === 1);

// ---- Logout ----
call('POST', 'logout.php');
list($s, $r) = call('GET', 'me.php');
check("after logout, me.php says not logged in (401)", $s === 401);

// ---- Clean up the throwaway player and their puzzles ----
$stmt = $conn->prepare("DELETE FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
foreach ($puzzleIds as $pid) {
    $stmt = $conn->prepare("DELETE FROM puzzles WHERE puzzle_id = ?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
}

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
