<?php
// theme_test.php: tests the level looks (undergraduate feature: festive theme system).
// The rule comes from the theme_rules table: Level 1-2 = snowfall, 3 = candlelight, 4 = starlight.
// This checks the boundary: Level 2 is still snowfall, and Level 3 switches to candlelight.
// Run it from the project3 folder on Codd:    php tests/theme_test.php

// Only run from the terminal, never from a browser visiting this URL
if (php_sapi_name() !== 'cli') {
    exit('Run this from the terminal.');
}

require __DIR__ . '/../api/db.php';
require __DIR__ . '/../api/game_rules.php';

$expected = [1 => 'snowfall', 2 => 'snowfall', 3 => 'candlelight', 4 => 'starlight'];
$failed = 0;

foreach ($expected as $level => $look) {
    $actual = theme_for_level($conn, $level);
    $pass = ($actual === $look);
    echo ($pass ? "PASS" : "FAIL") . "  Level $level -> $actual (expected $look)\n";
    if (!$pass) {
        $failed++;
    }
}

echo $failed === 0 ? "\nAll level looks correct\n" : "\n$failed wrong\n";
exit($failed === 0 ? 0 : 1);
