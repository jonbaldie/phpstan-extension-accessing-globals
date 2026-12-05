<?php
define('SC', 1);
class Cfg { public static $sv = 1; public const LC = 2; }
class Subject {
    public $a = SC;                    // 4 global const in prop default
    public $b = Cfg::$sv;              // 5 static prop in prop default
    public $c = Cfg::LC;               // 6 class const in prop default
    public const D = SC;               // 7 global const in class const init
    public const E = Cfg::LC;          // 8 class const in class const init
    public function m($p = SC, $q = Cfg::$sv, $r = Cfg::LC): void {}  // 9 defaults
}
function f2($p = SC, $q = Cfg::$sv, $r = Cfg::LC): void {} // 11 defaults outside class
#[\Attribute] class A { public function __construct($v = SC, $w = Cfg::LC) {} } // attr ctor defaults
#[A(SC)] class B {} // 14 attribute argument at class declaration
