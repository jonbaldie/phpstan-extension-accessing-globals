<?php
$userId = $_SESSION['user_id'] ?? null;
$_SESSION['last_seen'] = $userId;
function getId(array $s): mixed { return $s['user_id'] ?? null; }
