<?php
define('SCOPE_CONST', 1);
class Cfg2 { public static $sv = 1; public const LC = 2;
    public $propDefault = SCOPE_CONST;                      // property default (outside function?)
    public static $staticDefault = SCOPE_CONST;
    public function m($p = SCOPE_CONST): int { return $p; } // param default
}
function withDefault($p = SCOPE_CONST): int { return $p; }
#[\Attribute] class Attr { public function __construct(public $v = SCOPE_CONST) {} }
$anon = new class { public function m(): void { echo SCOPE_CONST; echo Cfg2::$sv; echo Cfg2::LC; echo time(); } };
