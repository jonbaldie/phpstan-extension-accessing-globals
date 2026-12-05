<?php
// J1 ordinary + variations, basic ruleset
$db = null;
$cleanRoot = $_SESSION['user_id'] ?? null;   // root: allowed basic
$_SESSION['last'] = 1;                        // root write: allowed basic
function cleanDi(array $cfg): int { return (int)($cfg['x'] ?? 0); }

function badGlobal(): void {
    global $db;                                // access.global
    $db = new stdClass();                      // modify.global
    $GLOBALS['cache'] = new stdClass();        // modify via GLOBALS
    $x = $_GET['q'];                           // nested superglobal access
    $_POST['y'] = $x;                          // nested superglobal modify
    $GLOBALS['whole'] = [];                    // GLOBALS dim
    $_SESSION = [];                            // whole superglobal assign
    $_SERVER['argv'] = [];                     // whole array dim
    $GLOBALS = [];                             // whole GLOBALS assign
}
$closure = function(): void { $_COOKIE['c'] = '1'; }; // root-defined closure = nested
$arrow = fn() => $_REQUEST['r'];               // root-defined arrow = nested
class Service { public function m(): void { $_ENV['E'] = '1'; } } // class method nested
