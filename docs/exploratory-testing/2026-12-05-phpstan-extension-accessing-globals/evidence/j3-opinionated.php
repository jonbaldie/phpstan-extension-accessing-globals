<?php
define('API_KEY', 'k');
const MODE = 'prod';
class Config { public static $timeout = 30; public const MAX = 3; public function own(): int { return self::MAX; } }
function bad(): void {
    echo API_KEY;                  // constant.global
    echo Config::$timeout;         // property.static
    echo Config::MAX;              // constant.class
    echo time();                   // function.impure
    echo \time();                  // impure FQ
    echo TIME();                   // impure case
}
function clean(string $k, int $t, int $m): void {
    echo $k, $t, $m;
    echo true, false, null;
    echo Config::class;
}
class SelfUser { public const V = 1; public function m(): int { return self::V; } }
