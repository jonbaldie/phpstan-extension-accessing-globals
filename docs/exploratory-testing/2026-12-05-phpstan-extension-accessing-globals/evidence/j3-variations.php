<?php
define('GLOBAL_X', 1);
class Cfg { public static $v = 1; public const L = 2; }
function variations(): void {
    // parameter-default / property-default / attribute forms are probed in separate file
    $f = 'time'; echo $f();                 // variable function known string?
    $g = 'constant'; echo $g('GLOBAL_X');   // variable constant() known string?
    echo constant('GLOBAL_X');              // literal constant()
    echo Cfg::{$n ?? 'L'};                  // dynamic class const name - skipped by design #37?
    $obj = new Cfg(); echo $obj::$v;        // static via object
    echo Cfg::$v;                           // static read
    Cfg::$v = 9;                            // static write - same rule?
    echo date('Y');                         // impure date
    echo sleep(1);                          // impure? not in catalog?
    echo filemtime(__FILE__);               // impure in catalog
    echo gethostname();                     // in catalog
    echo random_bytes(4);                   // in catalog
    echo hash('sha256', 'x');               // pure - should NOT flag
    echo strlen('x');                       // pure - should NOT flag
    echo getenv('HOME');                    // impure
}
