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
 * (ForgeMinister while under forge), binds to the .echoes of the runite and calls a cast there.
 *
 *   php test/Runner.php                     (from exploration/TheMinister)
 *   php test/Runner.php "hello --name=you"  (another chain)
 */
require_once __DIR__ . '/../../../vendor/autoload.php';                     // only for \Rune\Manifest
require_once __DIR__ . '/../@evolution/ForgeMinister/Manifest.php';       // Minister, nothing else

use Rune\ForgeMinister\Manifest as ForgeMinister;

ForgeMinister::ether()::essence()::entity();

$chain = $argv[1] ?? 'hello --name=native';
$runite = ForgeMinister::echoes(__DIR__ . '/../.echoes/cast');

if ($runite === false) {
  $result = "FAIL — no runite at .echoes/cast: run `php cast` once in exploration/TheMinister\n";
} else {
  $answer = ForgeMinister::cast($chain);
  $result = implode("\n", [
    ($answer['code'] === 0 ? 'PASS' : 'FAIL') . ' — PHP (native) → (PHP) runite',
    'time:    ' . date('Y-m-d H:i:s'),
    'php:     ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')',
    'runite:  ' . $runite,
    'cast:    ' . $chain,
    'code:    ' . $answer['code'] . ($answer['timeout'] ? ' (stopped: timeout)' : ''),
    'took:    ' . $answer['time'] . 's',
    'output:  ' . $answer['output'],
    'error:   ' . ($answer['error'] !== '' ? $answer['error'] : '-'),
    'souls:   ' . json_encode(ForgeMinister::soul()),
  ]) . "\n";
}

file_put_contents(__DIR__ . '/Result.txt', $result);
echo $result;
