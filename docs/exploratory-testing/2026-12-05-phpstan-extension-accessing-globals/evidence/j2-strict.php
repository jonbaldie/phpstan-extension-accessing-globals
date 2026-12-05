<?php
$u = $_SESSION['user_id'] ?? null;   // strict: flagged even root
$_SESSION['last'] = $u;               // strict modify
function f(array $s): mixed { return $s['id'] ?? null; $_GET['x'] = 1; }
function g(): void { global $db; $db = new stdClass(); } // strict should include modify-globally-declared?
