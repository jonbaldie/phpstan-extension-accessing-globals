# Exploratory testing of PHPStan rule sets

Date: 2026-12-05

## Setup

PHPStan CLI against the three published configs at commit `e4baaae` (v0.6.10).
PHP 8.5.9, lockfile PHPStan 2.3.4 / PHPUnit 12.5.42, dependencies already
installed in the workspace from `composer.lock`. The `--frozen`/`--locked`
spellings from the run brief do not exist in Composer (both rejected);
plain `composer install` is the lockfile install. The online attempt
failed with exit 11 while fetching Packagist metadata (network/tool
failure, log preserved in [rerun/composer-install.log](evidence/rerun/composer-install.log));
the lockfile install then succeeded offline against the shared cache
(exit 0, "Nothing to install", see
[rerun/composer-install-offline.log](evidence/rerun/composer-install-offline.log)).
All probe fixtures, outputs and logs lived in a scratch directory created
with `mktemp -d "$TMPDIR/et.XXXXXX"` and were copied into `evidence/` for
this report, except for the two deviations below, which were remediated
before completion. No
consumer project was installed (a path-repository install would create a
symlink into this checkout, which the fleet storage policy forbids, and the
consumer journey was covered by the 2026-10-24 pass). No background
processes, browsers, containers or volumes were started. No product code changed.

`vendor/bin/phpunit`: OK (169 tests, 484 assertions), see
[phpunit.txt](evidence/phpunit.txt). Documented fixture totals still match:
36 (basic) / 28 (strict nested) / 11 (opinionated), see
[documented-counts.txt](evidence/documented-counts.txt).

## Journey 1 — Default rules: entry point allowed, nested hidden state caught

Goal: root superglobals allowed, `global`/`$GLOBALS`/nested superglobals caught.

- Ordinary: [j1-basic.php](evidence/j1-basic.php) under `config/rules.neon`
  exits 1 with 22 diagnostics — `access.global`, `modify.global` (both
  `$db` write and `$GLOBALS['key']` writes), `access.superglobal.nested` /
  `modify.superglobal.nested`, including whole-superglobal writes
  (`$_SESSION = []`, `$GLOBALS = []`), closure/arrow defined at root,
  anonymous-class and class-method bodies. See [j1-basic.json](evidence/j1-basic.json).
- Clean variation: [j1-clean.php](evidence/j1-clean.php) (root read/write +
  explicit-argument function) exits 0, no findings.
- Alias/mutation forms: [j1-alias.php](evidence/j1-alias.php) — by-ref closure
  param fed `$_POST['z']`, `[&$_GET['a']]` then `$arr[0] =`, reference
  assignment `$r =& $_REQUEST['r']`, `foreach` over `$_SESSION`, destructuring
  writes to `$_COOKIE`/`$_FILES`, `$GLOBALS['n']++`, `unset()` of superglobal
  and `$GLOBALS` elements, `global $db` captured by-ref in a closure (flagged)
  vs by-value in an arrow fn (correctly not flagged as a global mutation).
  All 27 expected diagnostics present, no false positives on the arrow fn.
- Nested declarations/generators/enum methods: [j1-nested-decl.php](evidence/j1-nested-decl.php)
  all flagged; PHPStan core additionally emits `function.inner` for inner named
  functions (core noise, not this extension).
- Cross-check: same bad code under strict rules also flags the root lines.

Result: **Explored. No bug.**

## Journey 2 — Strict rules and ruleset composition

Goal: strict forbids even root superglobals; combined configs load and behave
as documented; clean DI code passes everywhere.

- [j2-strict.php](evidence/j2-strict.php): root `$_SESSION` read+write flagged
  only under strict (5 diagnostics, including `access.global`/`modify.global`
  for `global $db; $db = ...`, proving `NeverModifyGloballyDeclaredVariablesRule`
  is registered in the strict config — see Finding 2).
- Combined `rules.neon` + `rules-strict.neon` (+ opinionated) on
  [j1-basic.php](evidence/j1-basic.php): loads without crashing, 43 diagnostics.
  Nested superglobals get both `access.superglobal.nested` and
  `access.superglobal` (documented in the README: both pairs are enabled; the
  prior combined-rulesets test only asserts no duplication for the global rules).
- Opinionated probe under basic rules: 0 findings (rulesets are independent).

Result: **Explored. No product bug; one documentation finding (below).**

## Journey 3 — Opinionated rules: detection, clean code, and scope edges

Goal: global constants, static properties, external class constants and impure
functions caught; allowed forms (own `self::`, `::class`, `true/false/null`,
pure functions) not flagged.

- Ordinary: [j3-opinionated.php](evidence/j3-opinionated.php) — 6 diagnostics,
  all expected (`API_KEY`, `Config::$timeout`, `Config::MAX`, `time`, `\time`,
  `TIME()` case-insensitive). Clean function, `Config::class`, `self::MAX`
  silent.
- Variations: [j3-variations.php](evidence/j3-variations.php) — variable
  function `$f = 'time'; $f()`, `constant('GLOBAL_X')` literal and via known
  string all flagged; `$obj::$v` / `Cfg::$v` write flagged; `date`,
  `filemtime`, `gethostname`, `random_bytes`, `getenv` flagged; pure
  `hash`/`strlen` silent. Dynamic class-constant name `Cfg::{$n}` skipped
  (deliberate, #37). `sleep(1)` **not** flagged — see Finding 1.
- Scope edges: [j3-scope.php](evidence/j3-scope.php) /
  [j3-scope2.php](evidence/j3-scope2.php) — global/class constants and
  attribute arguments in property defaults, class-constant initializers and
  parameter defaults are allowed, while static-property access there is
  flagged. **Rejected as a bug:** class-declaration expressions are
  deliberately allowed (pinned by `ScopeClassifierCompatibilityTest` /
  `class-declarations.php`, preserved in #144), and static-property fetches
  are not valid PHP constant expressions in those positions anyway.
- Impure catalog: [j3-impure-gaps.php](evidence/j3-impure-gaps.php) — controls
  `time()`/`date()` flagged, pure `strlen`/`strtoupper` silent, but
  `sleep`, `usleep`, `fputcsv`, `setrawcookie`, `header_remove`,
  `http_response_code`, `session_write_close`, `popen` produce no
  `function.impure`. Replayed twice with cache cleared: identical results
  ([replay-1.txt](evidence/replay-1.txt), [replay-2.txt](evidence/replay-2.txt)).

Result: **Explored. One confirmed gap (Finding 1).**

## Findings (filed)

### 1. Same-category impure functions missing from the catalog — [#146](https://github.com/jonbaldie/phpstan-extension-accessing-globals/issues/146) (enhancement)

`sleep`, `usleep`, `fputcsv`, `setrawcookie`, `header_remove`,
`http_response_code`, `session_write_close`, `popen` are the exact siblings
of listed functions (`date`/`time`, `fgetcsv`/`fwrite`, `setcookie`,
`header`, `session_start`, `exec`/`proc_open`) but are not in
`ImpureFunctionCatalog`. Follows the accepted pattern of #57/#63/#68/#75.
Searched open and closed issues first; none list these eight. Replay and
controls in Journey 3 / evidence above.

### 2. README strict list omits an enabled rule — [#147](https://github.com/jonbaldie/phpstan-extension-accessing-globals/issues/147) (bug, docs)

README says the strict config "enables the following rules:" then lists 4;
`config/rules-strict.neon` registers 5 rules (plus its collector), including
`NeverModifyGloballyDeclaredVariablesRule` (since #34/v0.6.0). The README
never names that rule outside the Default section. Users copying the list
into a custom config silently lose the check. Proof: Journey 2 / strict-proof
probe reports `modify.global` under strict.

## Rejected candidates

- Static-property vs constant scope difference in class declarations:
  deliberate (see Journey 3).
- Dynamic class-constant name `Cfg::{$n}` skipped: deliberate (#37).
- Duplicate nested+strict superglobal diagnostics when both configs loaded:
  documented composition behaviour (README & #108), not a defect. Usability
  note only: it doubles superglobal diagnostics on nested lines.
- Whole `$GLOBALS = []` reported as superglobal modify, plus `$GLOBALS` access:
  multi-rule reporting is documented in the README.
- PHPStan core `function.inner` errors for inner named functions, and
  `function.void` for echoing void functions: core diagnostics, not this extension.

## Blocked / unexplored

- Consumer-project install via Composer/extension-installer: skipped this run
  by fleet policy (no symlinks into another checkout); covered by the
  2026-10-24 pass.
- PHP 8.3/8.4 Docker matrix from CI: not run (local PHP 8.5.9 only).
- `eval()`/string-code global access, `call_user_func('rand')`,
  `array_map('microtime', …)`: not probed; the first is a static-analysis
  limit, the latter two are out of scope per #115.
- `get_defined_vars()` was also unflagged in the catalog probe; treated as
  global-state introspection and deliberately kept out of #146's eight
  same-category functions to keep that issue's scope tight.
- Baseline generation: covered by prior passes, not repeated here.

No unresolved candidates. Product code unchanged; only this report was added.

## Deviation remediation (scratch-directory policy)

Two temporary files were written outside the scratch directory during the
first attempt, contrary to the run brief:

1. `/tmp/et_scratch_path.txt` — a pointer file holding the scratch path
   across shell calls. Probes and outputs themselves were in the scratch
   directory, but the pointer file was misplaced.
2. `/tmp/pr-body.md` — the body file used to create PR #148.

Both files were removed (verified absent: `ls /tmp/et_scratch_path.txt
/tmp/pr-body.md` → No such file or directory), and the affected checks
were rerun from a fresh `mktemp -d "$TMPDIR/et.XXXXXX"` scratch directory
using only the published evidence fixtures as the known starting state:
documented totals 36/28/11, j1-basic 22, j2-strict 5, j3-opinionated 6,
j3-impure-gaps replayed twice (only `time()`/`date()` flagged), and
`vendor/bin/phpunit` OK (169/484) — all identical to the original runs.
See [rerun/summary.txt](evidence/rerun/summary.txt) and the rerun outputs
in `evidence/rerun/`.
The PR #148 body was also recreated inside the scratch directory
([rerun/pr-body.md](evidence/rerun/pr-body.md)) and matches the actual PR
body except for a trailing blank line added by `gh pr view`. The scratch
directory was discovered across shell calls via `ls -td "$TMPDIR"/et.*`
instead of a pointer file outside it.
