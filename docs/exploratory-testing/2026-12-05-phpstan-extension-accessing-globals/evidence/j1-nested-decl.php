<?php
function outer(): void {
    function inner(): void { global $db; $db = new stdClass(); $_GET['x'] = 1; }
    if (true) { function cond(): void { $_POST['y'] = 2; } }
    $gen = function() { yield $_SESSION['g']; };
    $gen2 = function() use ($gen) { yield from $gen(); };
}
class WithGen { public function g() { yield $_COOKIE['c']; } }
enum Suit { case Hearts; public function m(): void { $_SERVER['s'] = 1; } }
interface I { public function m(): void; }
abstract class Abs { abstract public function m(): void; }
