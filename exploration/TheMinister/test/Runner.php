<?php


/* The Case
 *
 * dalam kasus ini harusnya Runner.php saat di jalankan akan menjalankan cast
 * lalu menyimpan hasilnya ke Result.txt
 *
 * saat berhasil mekanisme PHP(Native) to (PHP)Runite terbukti bekerja dengan baik
 *
 * */


/* PHP (native) → (PHP) runite — devneet-id/rune#55
 * Plain PHP: no Aether, no flow, no runite of its own. It takes only Minister
 * (ForgeMinister while under forge), binds to the .echoes of the runite and calls its casts.
 *
 *   php cast rune --resonance     (once, from exploration/TheMinister: the list of casts Minister reads)
 *   php test/Runner.php
 */
require_once __DIR__ . '/../../../vendor/autoload.php';                     // only for \Rune\Manifest
require_once __DIR__ . '/../@evolution/ForgeMinister/Manifest.php';       // Minister, nothing else

use Rune\ForgeMinister\Manifest as Minister;

Minister::ether()::essence()::entity();

$lines = [];
$pass = $fail = 0;
$check = function( String $label, Bool $ok, String $seen = '' ) use (&$lines, &$pass, &$fail) {
  $ok ? $pass++ : $fail++;
  $lines[] = ($ok ? ' ✓ ' : ' ✗ ') . $label . ($ok || $seen === '' ? '' : "  — seen: $seen");
};
$section = function( String $title ) use (&$lines) {
  $lines[] = '';
  $lines[] = "# $title";
};
$show = fn( Array $answer ) => "code {$answer['code']}, output '{$answer['output']}', error '{$answer['error']}'";


$section('Bind to a runite by its .echoes');
$check('a folder that is not there binds nothing', Minister::echoes(__DIR__ . '/../.echoes/no-such-runite') === false);
$runite = Minister::echoes(__DIR__ . '/../.echoes/cast');
$check('.echoes/cast binds to the runite next to it', is_string($runite) && basename($runite) === 'cast', (string) $runite);
if ($runite === false) {
  $lines[] = '   run `php cast` once in exploration/TheMinister first';
}

$section('Ask and answer');
$answer = Minister::cast('hello --name=native');
$check('hello: code 0 and the answer', $answer['code'] === 0 && $answer['output'] === 'hello native', $show($answer));
$check('the answer is plain: no colour, no footer', !preg_match('/\e\[|Version=/u', $answer['output']), $answer['output']);
$answer = Minister::cast('hello --name="two words"');
$check('a quoted spell stays whole', $answer['output'] === 'hello two words', $show($answer));
$answer = Minister::cast('sum --a=2 --b=40');
$check('sum: an answer a machine reads (42)', $answer['output'] === '42', $show($answer));

$section('Souls: what the runite keeps, read from outside');
$check('the soul of the last hello is read back', Minister::soul('greeted') === 'two words', json_encode(Minister::soul('greeted')));
$first = (int) Minister::cast('count')['output'];
$second = (int) Minister::cast('count')['output'];
$check('two calls in a row: the runite keeps count between them', $second === $first + 1, "$first → $second");
$check('the soul matches the last answer', (int) Minister::soul('count') === $second, json_encode(Minister::soul('count')));

$section('When it goes wrong');
$answer = Minister::cast('fail');
$check('a failing cast gives its exit code (3) and stderr', $answer['code'] === 3 && str_contains($answer['error'], 'asked to fail'), $show($answer));
$answer = Minister::cast('slow --seconds=5', 1);
$check('a cast past its timeout is stopped', $answer['timeout'] === true && $answer['time'] < 3, $show($answer) . ", {$answer['time']}s");
if (Minister::casts() !== []) {
  $answer = Minister::cast('rm -rf');
  $check('a cast the runite does not offer is refused, not run', $answer['code'] === -1 && str_contains($answer['error'], 'unknown cast'), $show($answer));
} else {
  $lines[] = ' – unknown casts: not checked (no rune.json — php cast rune --resonance)';
}

$section('A worker that outlives the call');
Minister::cast('worker-stop');
$answer = Minister::cast('worker-start');
$check('worker-start answers the PID of the worker', ctype_digit($answer['output']), $show($answer));
usleep(500000);
$check('worker-status: alive, after the call has ended', Minister::cast('worker-status')['output'] === 'alive');
$kept = null;
foreach ((array) Minister::item('cast') as $row) {
  if (($row->title ?? '') === 'minister-worker') { $kept = $row; }
}
$check('its PID is read from cast.json, the same', $kept && (string) ($kept->pid ?? '') === $answer['output'], json_encode($kept));
$check('worker-stop ends it', Minister::cast('worker-stop')['output'] === 'stopped');
$check('worker-status: gone', Minister::cast('worker-status')['output'] === 'gone');


$total = $pass + $fail;
$head = [
  ($fail === 0 ? 'PASS' : 'FAIL') . " — PHP (native) → (PHP) runite: $pass/$total",
  'time:    ' . date('Y-m-d H:i:s'),
  'php:     ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')',
  'runite:  ' . ($runite ?: '(none)'),
];
$result = implode("\n", array_merge($head, $lines)) . "\n";

file_put_contents(__DIR__ . '/Result.txt', $result);
echo $result;
exit($fail === 0 ? 0 : 1);
