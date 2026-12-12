<?php
// logout.php: forget who is logged in.
// JavaScript sends:  POST (no body needed)
require "helpers.php";
require_method('POST');

$_SESSION = [];        // empty the session
session_destroy();     // and throw it away

send_json(['ok' => true]);
