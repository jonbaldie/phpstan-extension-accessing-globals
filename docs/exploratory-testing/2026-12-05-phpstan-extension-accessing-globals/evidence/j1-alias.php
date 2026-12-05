<?php
function aliases(): void {
    $c3 = static function(&$ref) { $ref = 2; };
    $c3($_POST['z']);
    $arr = [&$_GET['a']];
    $arr[0] = 'changed';
    foreach ($_SESSION as $k => $v) { $_SESSION['seen'] = $k; }
    $r =& $_REQUEST['r'];
    $r = 'x';
    global $db;
    $c4 = function() use (&$db) { $db = new stdClass(); };
    $c5 = fn() => $db = new stdClass();
    // arrow fn capturing superglobal by value, then property write on object element?
    $obj = $_SERVER['obj'] ?? null;
    // list assignment to superglobal
    [$_COOKIE['a'], $_COOKIE['b']] = ['1','2'];
    list($_FILES['a']) = ['x'];
    // swap / array destructuring from superglobal
    [$a, $b] = $_ENV['pair'];
    // in-place via ++ on GLOBALS dim via variable variable
    $GLOBALS['n']++;
    // unset whole superglobal element in nested
    unset($_SESSION['gone']);
    unset($GLOBALS['gone2']);
    // static local - not in scope of promises
    static $counter = 0; $counter++;
}
