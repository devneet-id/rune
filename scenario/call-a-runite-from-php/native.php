<?php
/*
 * PHP (native) → runite — the caller of the scenario call-a-runite-from-php.
 * Plain PHP: no Aether, no flow, no runite of its own. It takes only Minister,
 * binds to the .echoes of the runite next to it and calls its casts.
 * It prints its checks as JSON ([label, ok, seen]) for the trial, and keeps them in .proof/native.txt.
 *
 *   php native.php
 */
require_once __DIR__ . '/../../vendor/autoload.php';

use Rune\Minister\Manifest as Minister;

Minister::ether()::essence()::entity();

$checks = [];
$check = function( String $label, Bool $ok, String $seen = '' ) use (&$checks) {
  $checks[] = [$label, $ok, $ok ? '' : $seen];
};
$show = fn( Array $answer ) => "code {$answer['code']}, output '{$answer['output']}', error '{$answer['error']}'";

// bind
$check('native: a folder that is not there binds nothing', Minister::echoes(__DIR__ . '/.echoes/no-such-runite') === false);
$runite = Minister::echoes(__DIR__ . '/.echoes/cast');
$check('native: .echoes/cast binds to the runite next to it', is_string($runite) && basename($runite) === 'cast', (string) $runite);
$check('native: no Aether flow in this process', !defined('AETHER_REPO') && !function_exists('aether_version'));

// ask and answer
$answer = Minister::cast('hello --name=native');
$check('native: hello answers, code 0', $answer['code'] === 0 && $answer['output'] === 'hello native', $show($answer));
$check('native: the answer is plain (no colour, no footer)', !preg_match('/\e\[|Version=/u', $answer['output']), $answer['output']);
$answer = Minister::cast('hello --name="two words"');
$check('native: a quoted spell stays whole', $answer['output'] === 'hello two words', $show($answer));
$answer = Minister::cast('sum --a=2 --b=40');
$check('native: sum answers 42, a number a machine reads', $answer['output'] === '42', $show($answer));

// souls
$check('native: the soul of the last hello is read back', Minister::soul('greeted') === 'two words', json_encode(Minister::soul('greeted')));
$first = (int) Minister::cast('count')['output'];
$second = (int) Minister::cast('count')['output'];
$check('native: the runite keeps count between two calls', $second === $first + 1, "$first → $second");
$check('native: the soul "count" matches the last answer', (int) Minister::soul('count') === $second, json_encode(Minister::soul('count')));

// when it goes wrong
$answer = Minister::cast('fail');
$check('native: a failing cast gives its exit code (3) and stderr', $answer['code'] === 3 && str_contains($answer['error'], 'asked to fail'), $show($answer));
$answer = Minister::cast('slow --seconds=5', 1);
$check('native: a cast past its timeout is stopped', $answer['timeout'] === true && $answer['time'] < 3, $show($answer) . ", {$answer['time']}s");
$answer = Minister::cast('rm -rf');
$check('native: a cast the runite does not offer is refused, not run', $answer['code'] === -1 && str_contains($answer['error'], 'unknown cast'), $show($answer));

// a worker that outlives the call
Minister::cast('worker-stop');
$answer = Minister::cast('worker-start');
$check('native: worker-start answers the PID of the worker', ctype_digit($answer['output']), $show($answer));
usleep(500000);
$check('native: the worker is alive after the call has ended', Minister::cast('worker-status')['output'] === 'alive');
$kept = null;
foreach ((array) Minister::item('cast') as $row) {
  if (($row->title ?? '') === 'minister-worker') { $kept = $row; }
}
$check('native: its PID is read from cast.json, the same', $kept && (string) ($kept->pid ?? '') === $answer['output'], json_encode($kept));
$check('native: worker-stop ends it', Minister::cast('worker-stop')['output'] === 'stopped');
$check('native: and it is gone', Minister::cast('worker-status')['output'] === 'gone');

// proof, then the checks for the trial
if (!is_dir(__DIR__ . '/.proof')) {
  mkdir(__DIR__ . '/.proof', 0777, true);
}
file_put_contents(__DIR__ . '/.proof/native.txt', implode("\n", array_map(fn($c) => ($c[1] ? ' ✓ ' : ' ✗ ') . $c[0] . ($c[2] !== '' ? "  — seen: {$c[2]}" : ''), $checks)) . "\n");
echo json_encode($checks);
