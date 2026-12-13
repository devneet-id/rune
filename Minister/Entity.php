<?php

/*
 * ENTITY
 * Represents functions related to this domain.
 * Minister — the protocoler (devneet-id/rune#55):
 * it binds to the .echoes of a target runite, reads it and calls it — one way, never writing there.
 */

#NOTE: Main entity.
function minister() {
  return true;
}

#NOTE: Binds Minister to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false when there is none.
function minister_echoes( String $path ) {
  $path = rtrim(str_replace('\\', '/', $path), '/');
  if (!is_dir($path)) {
    return false;
  }
  $GLOBALS['MINISTER_ECHOES'] = str_replace('\\', '/', (string) realpath($path));
  return minister_runite();
}

#NOTE: The runite of the bound .echoes: .echoes/<runite>/ sits next to <runite>; false when it is not there.
function minister_runite() {
  $echoes = $GLOBALS['MINISTER_ECHOES'] ?? '';
  if ($echoes === '') {
    return false;
  }
  $runite = dirname($echoes, 2) . '/' . basename($echoes);
  return is_file($runite) ? $runite : false;
}

#NOTE: Reads an item of the bound .echoes (<name>.json) under a shared lock, so a runite writing it at the same time is waited for; null when missing.
function minister_read( String $name ) {
  $file = ($GLOBALS['MINISTER_ECHOES'] ?? '') . '/' . $name . '.json';
  if (!is_file($file)) {
    return null;
  }
  $handle = fopen($file, 'r');
  if ($handle === false) {
    return null;
  }
  $deadline = microtime(true) + 5;
  while (!flock($handle, LOCK_SH | LOCK_NB) && microtime(true) < $deadline) {
    usleep(20000);
  }
  $datas = stream_get_contents($handle);
  flock($handle, LOCK_UN);
  fclose($handle);
  return json_decode((string) $datas);
}

#NOTE: The souls of the target runite: all of them, or one by name (null when missing).
function minister_soul( String $name = '' ) {
  $soul = minister_read('soul');
  if ($name === '') {
    return $soul;
  }
  return $soul->$name ?? null;
}

#NOTE: The casts the target runite offers, from its rune.json (php <runite> rune --resonance writes it): a list, empty when unknown.
function minister_casts() {
  $rune = minister_read('rune');
  return array_keys((array) ($rune->CAST ?? []));
}

#NOTE: Calls a cast of the target runite (one way: the message goes in as the cast chain, the answer is its output): [code, output, error, time, timeout].
function minister_cast( String $chain, Int $timeout = MINISTER_TIMEOUT ) {
  $runite = minister_runite();
  if ($runite === false) {
    return ['code'=> -1, 'output'=> '', 'error'=> 'no runite bound: Minister::echoes(<path to .echoes/<runite>>)', 'time'=> 0, 'timeout'=> false];
  }
  // only a cast the runite offers (its rune.json); without rune.json every chain goes through
  $words = minister_chain($chain);
  $casts = minister_casts();
  if ($casts !== [] && !in_array($words[0] ?? '', $casts, true)) {
    return ['code'=> -1, 'output'=> '', 'error'=> 'unknown cast: ' . ($words[0] ?? '(none)') . ' (php <runite> rune --resonance after a change to the casts)', 'time'=> 0, 'timeout'=> false];
  }
  $command = array_merge([PHP_BINARY, $runite], $words);
  // machine output: no colour (NO_COLOR); the footer is taken off below
  $env = array_merge(getenv(), ['NO_COLOR'=> '1']);
  $start = microtime(true);
  $process = proc_open($command, [1=> ['pipe', 'w'], 2=> ['pipe', 'w']], $pipes, dirname($runite), $env);
  if (!is_resource($process)) {
    return ['code'=> -1, 'output'=> '', 'error'=> 'the runite could not start', 'time'=> 0, 'timeout'=> false];
  }
  stream_set_blocking($pipes[1], false);
  stream_set_blocking($pipes[2], false);
  $output = $error = '';
  $stopped = false;
  do {
    $output .= (string) stream_get_contents($pipes[1]);
    $error .= (string) stream_get_contents($pipes[2]);
    $status = proc_get_status($process);
    if ($status['running'] && microtime(true) - $start > $timeout) {
      proc_terminate($process);
      $stopped = true;
      break;
    }
    if ($status['running']) {
      usleep(20000);
    }
  } while ($status['running']);
  $output .= (string) stream_get_contents($pipes[1]);
  $error .= (string) stream_get_contents($pipes[2]);
  fclose($pipes[1]);
  fclose($pipes[2]);
  $code = proc_close($process);
  $code = ($status['running'] ?? true) ? $code : $status['exitcode'];
  return [
    'code'=> $stopped ? -1 : (int) $code,
    'output'=> minister_clean($output),
    'error'=> trim($error),
    'time'=> round(microtime(true) - $start, 4),
    'timeout'=> $stopped,
  ];
}

#NOTE: Splits a cast chain into arguments, keeping quoted parts whole (--name="two words").
function minister_chain( String $chain ) {
  // a word may hold quoted parts (--name="two words"): the quotes go, the spaces in them stay
  preg_match_all('/(?:[^\s"\']+|"[^"]*"|\'[^\']*\')+/', trim($chain), $parts);
  return array_map(fn( $part ) => preg_replace('/"([^"]*)"|\'([^\']*)\'/', '$1$2', $part), $parts[0]);
}

#NOTE: Takes the human parts off an output: colour codes, screen clears and the footer line (◇Version=…).
function minister_clean( String $output ) {
  $output = preg_replace('/\e\[[0-9;]*[A-Za-z]/', '', $output);
  $output = preg_replace('/\R?◇Version=.*$/u', '', (string) $output);
  return trim((string) $output);
}
