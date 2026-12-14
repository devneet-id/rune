<?php

/*
 * RUNTIME
 * The runtimes of The Liberation of Forte, kept in @liberation/.
 *   @liberation/<runtime>@<version>/   e.g. php@8.3.36/ (php / php.exe, ext/, php.ini — the base php.ini of Rune)
 *   @liberation/oath.json              what this root asks for — travels with it:
 *                                      { <runtime>: "<version>" | { version, url: { <os>: <link> } } }
 *   @liberation/bond.json              what this machine holds — stays on it:
 *                                      { updated, <runtime>: { version, os, arch, source, sha256, binary, extensions } }
 *   @liberation/php.d/                 the php.ini of the user (*.ini), read after the base by every launcher — travels
 *   @liberation/.gitignore             written by Rune: only README.md, oath.json and php.d/ travel
 * The bond names no host, no user and no absolute path: its paths are inside @liberation/.
 * An oath version may be short (php 8.2): any kept 8.2.x keeps it.
 * The runtimes Rune knows (runtime_catalog) are found by version; any other one is taken from a link.
 */

require_once __DIR__ . '/../reliquary/relic.php';

#NOTE: Where PHP runtimes are taken from (a runite may define RUNTIME_PHP_WINDOWS / RUNTIME_PHP_STATIC before begin(), e.g. for tests).
function runtime_php_source( String $os ) {
  if ($os === 'windows') {
    return rtrim(defined('RUNTIME_PHP_WINDOWS') ? RUNTIME_PHP_WINDOWS : 'https://windows.php.net/downloads/releases', '/');
  }
  return rtrim(defined('RUNTIME_PHP_STATIC') ? RUNTIME_PHP_STATIC : 'https://dl.static-php.dev/static-php-cli/common', '/');
}

#NOTE: The runtimes Rune knows how to find by version (for now: PHP). Others come from a link (--runtime-url).
function runtime_catalog() {
  return [
    'php'=> [
      'note'=> 'PHP — Windows from windows.php.net (sha256 checked), Linux and macOS from static-php',
      'example'=> 'php@8.3',
    ],
  ];
}

#NOTE: The system a runtime is taken for: [os, arch] — windows|linux|macos and x86_64|aarch64 (default: this machine).
function runtime_target( String $os = '', String $arch = '' ) {
  $os = strtolower($os ?: PHP_OS_FAMILY);
  $os = ($os === 'darwin' || $os === 'mac' || $os === 'macos') ? 'macos' : (str_starts_with($os, 'win') ? 'windows' : 'linux');
  $arch = strtolower($arch ?: php_uname('m'));
  $arch = in_array($arch, ['aarch64', 'arm64']) ? 'aarch64' : 'x86_64';
  return [$os, $arch];
}

#NOTE: Splits "<runtime>@<version>" (php@8.3.36): [runtime, version] — the runtime is lower case, the version may be empty.
function runtime_name( String $name ) {
  $name = trim($name);
  if (!str_contains($name, '@')) {
    return [strtolower($name), ''];
  }
  [$runtime, $version] = explode('@', $name, 2);
  return [strtolower(trim($runtime)), trim($version)];
}

#NOTE: The folder of a runtime in @liberation/ (php@8.3.36).
function runtime_path( String $name ) {
  return LIBERATION . $name . '/';
}

#NOTE: Reads a json file of @liberation/ (empty when there is none).
function runtime_json( String $name ) {
  $file = LIBERATION . $name;
  $data = file_exists($file) ? json_decode((string) file_get_contents($file), true) : null;
  return is_array($data) ? $data : [];
}

#NOTE: Writes a json file of @liberation/, with the .gitignore and php.d/ of the folder.
function runtime_json_save( String $name, Array $data ) {
  runtime_guard();
  return file_put_contents(LIBERATION . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}

#NOTE: @liberation/.gitignore (only README.md, oath.json and php.d/ travel) and php.d/ (the php.ini of the user).
function runtime_guard() {
  $file = LIBERATION . '.gitignore';
  if (!file_exists($file)) {
    file_put_contents($file, "# written by Rune: the oath and php.d/ travel; the runtimes and bond.json stay on this machine\n*\n!.gitignore\n!README.md\n!oath.json\n!php.d/\n!php.d/**\n");
  }
  if (!is_dir(LIBERATION . 'php.d')) {
    @mkdir(LIBERATION . 'php.d', 0755, true);
  }
}

#NOTE: The oath: the runtimes this root asks for — { <runtime>: "<version>" | { version, url: { <os>: <link> } } }.
function runtime_oath() {
  runtime_migrate();
  return runtime_json('oath.json');
}

#NOTE: Writes oath.json.
function runtime_oath_save( Array $oath ) {
  ksort($oath);
  return runtime_json_save('oath.json', $oath);
}

#NOTE: The version an oath entry asks for ('' when none).
function runtime_oath_version( $entry ) {
  return is_array($entry) ? (string) ($entry['version'] ?? '') : (string) $entry;
}

#NOTE: True when a version keeps what the oath asks: 8.2 is kept by 8.2.36, 8.2.36 only by itself.
function runtime_oath_kept( String $asked, String $version ) {
  return $asked !== '' && ($asked === $version || str_starts_with($version, $asked . '.'));
}

#NOTE: The bond: what this machine holds — { updated, <runtime>: { version, os, arch, source, sha256, binary, extensions } }.
function runtime_bond() {
  runtime_migrate();
  return runtime_json('bond.json');
}

#NOTE: Writes bond.json: { updated, <runtime>: {…} }.
function runtime_bond_save( Array $bond ) {
  unset($bond['updated']);
  ksort($bond);
  $bond = ['updated'=> gmdate('Y-m-d\TH:i:s\Z')] + $bond;
  return runtime_json_save('bond.json', $bond);
}

#NOTE: Old name: the runtimes in use, now the bond (liberation.json became oath.json and bond.json).
function runtime_record() {
  return runtime_bond();
}

#NOTE: The binary of a kept runtime, inside @liberation/ (php@8.3.36/php.exe) — or '' when none is found.
function runtime_binary( String $runtime, String $version ) {
  $name = "$runtime@$version";
  foreach (["$runtime.exe", $runtime, "bin/$runtime", "bin/{$runtime}3", "$runtime.phar"] as $file) {
    if (is_file(runtime_path($name) . $file)) {
      return "$name/$file";
    }
  }
  return '';
}

#NOTE: Binds a runtime on this machine (bond), and makes the oath ask for it — unless the oath is already kept by it.
function runtime_bind( String $runtime, Array $record, ?String $url = null ) {
  $record['binary'] = runtime_binary($runtime, $record['version']);
  $bond = runtime_bond();
  $bond[$runtime] = $record;
  runtime_bond_save($bond);

  $oath = runtime_oath();
  $entry = $oath[$runtime] ?? null;
  $asked = runtime_oath_version($entry);
  if ($url !== null) {
    // a runtime from a link: the oath keeps one link per OS
    $links = (is_array($entry) && $asked === $record['version']) ? (array) ($entry['url'] ?? []) : [];
    $links[$record['os']] = $url;
    ksort($links);
    $oath[$runtime] = ['version'=> $record['version'], 'url'=> $links];
  } elseif (!runtime_oath_kept($asked, $record['version'])) {
    $oath[$runtime] = $record['version'];
  }
  runtime_oath_save($oath);
}

#NOTE: Once: an old liberation.json becomes oath.json (what is asked) and bond.json (what is held), then it goes.
function runtime_migrate() {
  static $done = false;
  $old = LIBERATION . 'liberation.json';
  if ($done || !file_exists($old)) {
    return;
  }
  $done = true;
  $data = json_decode((string) file_get_contents($old), true);
  $oath = [];
  $bond = [];
  foreach (is_array($data) ? $data : [] as $runtime=>$record) {
    if (!is_array($record) || empty($record['version'])) {
      continue;
    }
    $source = (string) ($record['source'] ?? '');
    $oath[$runtime] = (!isset(runtime_catalog()[$runtime]) && preg_match('#^https?://#i', $source))
      ? ['version'=> $record['version'], 'url'=> [($record['os'] ?? 'linux')=> $source]]
      : $record['version'];
    $bond[$runtime] = $record + ['sha256'=> '', 'binary'=> runtime_binary($runtime, $record['version'])];
  }
  if (!file_exists(LIBERATION . 'oath.json')) {
    runtime_oath_save($oath);
  }
  if (!file_exists(LIBERATION . 'bond.json')) {
    runtime_bond_save($bond);
  }
  @unlink($old);
}

#NOTE: The runtimes kept in @liberation/ (folder names, e.g. php@8.3.36, node@20.11.0).
function runtime_list() {
  $list = [];
  foreach (glob(LIBERATION . '*@*', GLOB_ONLYDIR) ?: [] as $dir) {
    $list[] = basename($dir);
  }
  usort($list, function($a, $b) {
    [$name_a, $version_a] = runtime_name($a);
    [$name_b, $version_b] = runtime_name($b);
    return ($name_a === $name_b) ? version_compare($version_a, $version_b) : strcmp($name_a, $name_b);
  });
  return $list;
}

#NOTE: Draws the download bar on one line: a percentage when the size is known, a moving bar when it is not.
function runtime_progress( Int $done, Int $total, Bool $end = false ) {
  static $last = null;
  static $tick = 0;
  $width = 30;
  if ($total > 0) {
    $percent = min(100, (int) floor($done * 100 / $total));
    if ($percent === $last) {
      if ($end) {
        whisper_echo("\n");
        $last = null;
      }
      return;
    }
    $last = $percent;
    $fill = (int) floor($percent * $width / 100);
    $bar = "{{color-warning}}" . str_repeat('/', $fill) . "{{color-secondary}}" . str_repeat('/', $width - $fill);
    $text = str_pad($percent . '%', 4, ' ', STR_PAD_LEFT) . ' ' . aether_formatFileSize($done) . ' / ' . aether_formatFileSize($total);
  } else {
    $tick = ($tick + 1) % $width;
    if ($tick % 3 !== 0 && !$end) {
      return;
    }
    $bar = "{{color-secondary}}" . str_repeat('/', $tick) . "{{color-warning}}///{{color-secondary}}" . str_repeat('/', max(0, $width - $tick - 3));
    $text = aether_formatFileSize($done);
  }
  whisper_echo("\r $bar{{color-end}} $text   ");
  if ($end) {
    whisper_echo("\n");
    $last = null;
  }
}

#NOTE: Downloads a url into a file, drawing the bar while it comes: [true, null] or [false, problem].
function runtime_download( String $url, String $file ) {
  if (stripos($url, 'https://') === 0 && !extension_loaded('openssl') && !extension_loaded('curl')) {
    return [false, 'PHP can not open https: enable openssl (or curl) in php.ini'];
  }
  $handle = fopen($file, 'wb');
  if (!$handle) {
    return [false, "can not write $file"];
  }
  $done = 0;
  $total = 0;

  if (function_exists('curl_init')) {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
      CURLOPT_FILE=> $handle,
      CURLOPT_FOLLOWLOCATION=> true,
      CURLOPT_CONNECTTIMEOUT=> 30,
      CURLOPT_TIMEOUT=> 1800,
      CURLOPT_USERAGENT=> 'rune-sentinel',
      CURLOPT_NOPROGRESS=> false,
      CURLOPT_XFERINFOFUNCTION=> function($curl, $download_total, $download_now) use (&$done, &$total) {
        $done = (int) $download_now;
        $total = (int) $download_total;
        runtime_progress($done, $total);
        return 0;
      },
    ]);
    $ok = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    fclose($handle);
    runtime_progress($done, $total, true);
    if ($ok === false) {
      return [false, "can not be fetched ($error): $url"];
    }
    return ($status === 200) ? [true, null] : [false, "can not be fetched (HTTP $status): $url"];
  }

  if (ini_get('allow_url_fopen')) {
    $context = stream_context_create(['http'=> ['user_agent'=> 'rune-sentinel', 'follow_location'=> 1, 'ignore_errors'=> true, 'timeout'=> 60]]);
    stream_context_set_params($context, ['notification'=> function($code, $severity, $message, $message_code, $transferred, $max) use (&$done, &$total) {
      if ($code === STREAM_NOTIFY_FILE_SIZE_IS) {
        $total = (int) $max;
      }
      if ($code === STREAM_NOTIFY_PROGRESS) {
        $done = (int) $transferred;
        $total = (int) $max ?: $total;
        runtime_progress($done, $total);
      }
    }]);
    $source = @fopen($url, 'rb', false, $context);
    $status = 0;
    foreach ($http_response_header ?? [] as $line) {
      if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $match)) {
        $status = (int) $match[1];
      }
    }
    if ($source) {
      stream_copy_to_stream($source, $handle);
      fclose($source);
    }
    fclose($handle);
    runtime_progress($done, $total, true);
    return ($source && $status === 200) ? [true, null] : [false, "can not be fetched (HTTP $status): $url"];
  }

  fclose($handle);
  return [false, 'PHP can not go online: enable curl (or allow_url_fopen) in php.ini'];
}

#NOTE: The archive format of a link by its name: zip, tar.gz, tar.bz2, tar — or '' (a single file).
function runtime_format( String $url ) {
  $name = strtolower(parse_url($url, PHP_URL_PATH) ?: $url);
  foreach (['.tar.gz'=> 'tar.gz', '.tgz'=> 'tar.gz', '.tar.bz2'=> 'tar.bz2', '.tar'=> 'tar', '.zip'=> 'zip'] as $end=>$format) {
    if (str_ends_with($name, $end)) {
      return $format;
    }
  }
  return '';
}

#NOTE: Opens an archive into a folder (zip, tar.gz, tar.bz2, tar); a single folder at the top is brought up to the root.
function runtime_open( String $archive, String $path ) {
  if (!class_exists('PharData')) {
    return 'PHP can not open archives here: enable the phar extension';
  }
  try {
    (new PharData($archive))->extractTo($path, null, true);
  } catch (\Throwable $problem) {
    return 'the archive can not be opened: ' . $problem->getMessage();
  }
  // node-v20/…, php-8.3/…: one folder at the top → its content to the root
  $top = array_values(array_diff(scandir($path) ?: [], ['.', '..']));
  if (count($top) === 1 && is_dir($path . $top[0])) {
    $inner = $path . $top[0] . '/';
    foreach (array_diff(scandir($inner) ?: [], ['.', '..']) as $item) {
      rename($inner . $item, $path . $item);
    }
    @rmdir($inner);
  }
  return null;
}

#NOTE: Finds a PHP build online: [build, null] or [null, problem]; build = { version, url, sha256 }.
function runtime_php_find( String $version, String $os, String $arch ) {
  $version = trim($version);
  if (!preg_match('/^\d+\.\d+(\.\d+)?$/', $version)) {
    return [null, "'$version' is not a PHP version (8.3 or 8.3.14)"];
  }
  $source = runtime_php_source($os);

  // Windows: releases.json of windows.php.net (newest of each branch, with sha256), older ones from archives/
  if ($os === 'windows') {
    if ($arch !== 'x86_64') {
      return [null, 'windows.php.net has no PHP for Windows on ARM'];
    }
    [$major, $minor] = explode('.', $version);
    $branch = "$major.$minor";
    $vs = version_compare($branch, '8.4', '>=') ? 'vs17' : (version_compare($branch, '8.0', '>=') ? 'vs16' : 'vc15');
    $releases = reliquary_fetch_json("$source/releases.json");
    $release = $releases[$branch] ?? null;
    $latest = $release ? preg_replace('/-\d+$/', '', (string) ($release['version'] ?? '')) : '';
    if ($release && ($version === $branch || $version === $latest)) {
      $zip = $release["nts-$vs-x64"]['zip'] ?? null;
      if (!$zip) {
        return [null, "no NTS x64 build of PHP $branch in releases.json"];
      }
      return [['version'=> $latest, 'url'=> "$source/" . $zip['path'], 'sha256'=> $zip['sha256'] ?? ''], null];
    }
    if ($version === $branch) {
      return [null, $releases === null ? "$source/releases.json can not be read" : "PHP $branch is not in releases.json, give the full version (php@$branch.<patch>)"];
    }
    return [['version'=> $version, 'url'=> "$source/archives/php-$version-nts-Win32-$vs-x64.zip", 'sha256'=> ''], null];
  }

  // Linux and macOS: a static PHP cli of static-php, by its full version
  if (substr_count($version, '.') === 1) {
    if (str_starts_with(PHP_VERSION, "$version.")) {
      $version = preg_replace('/[^0-9.].*$/', '', PHP_VERSION);
    } else {
      return [null, "give the full version for $os (php@$version.<patch>)"];
    }
  }
  return [['version'=> $version, 'url'=> "$source/php-$version-cli-$os-$arch.tar.gz", 'sha256'=> ''], null];
}

#NOTE: Downloads a runtime and opens it into @liberation/<runtime>@<version>/, then records it: [path, null] or [null, problem].
function runtime_install( String $runtime, String $version, Array $build, String $os, String $arch ) {
  $name = "$runtime@$version";
  $path = runtime_path($name);
  if (is_dir($path)) {
    return [null, "$name is already in @liberation/ (remove it first: --runtime-remove=$name)"];
  }

  // download (with the bar) and check the seal
  $format = runtime_format($build['url']);
  $download = LIBERATION . '.' . $name . ($format ? '.' . $format : '.download');
  [$ok, $problem] = runtime_download($build['url'], $download);
  if (!$ok) {
    @unlink($download);
    return [null, $problem];
  }
  $sha256 = hash_file('sha256', $download);
  if (!empty($build['sha256']) && !hash_equals(strtolower($build['sha256']), $sha256)) {
    @unlink($download);
    return [null, 'the seal is broken (sha256 does not match)'];
  }

  // open it: an archive into the folder, a single file as it is
  mkdir($path, 0755, true);
  if ($format) {
    $problem = runtime_open($download, $path);
    @unlink($download);
    if ($problem) {
      forger_clean($path, true);
      @rmdir($path);
      return [null, $problem];
    }
  } else {
    $file = basename(parse_url($build['url'], PHP_URL_PATH) ?: $runtime);
    rename($download, $path . $file);
    if ($os !== 'windows') {
      @chmod($path . $file, 0755);
    }
  }

  $record = ['version'=> $version, 'os'=> $os, 'arch'=> $arch, 'source'=> $build['url'], 'sha256'=> $sha256];
  if ($runtime === 'php') {
    $problem = runtime_php_prepare($path, $os, $record);
    if ($problem) {
      forger_clean($path, true);
      @rmdir($path);
      return [null, $problem];
    }
  }

  // the runtime in use: bound here, asked by the oath (with its link when Rune does not know it)
  runtime_bind($runtime, $record, isset(runtime_catalog()[$runtime]) ? null : $build['url']);
  return [$path, null];
}

#NOTE: Makes a PHP runtime ready: the binary at the root (executable) and the base php.ini of Rune; fills $record['extensions'].
function runtime_php_prepare( String $path, String $os, Array &$record ) {
  $binary = $path . ($os === 'windows' ? 'php.exe' : 'php');
  if (!file_exists($binary)) {
    foreach (glob($path . '*/' . basename($binary)) ?: [] as $found) {
      rename($found, $binary);
      break;
    }
  }
  if (!file_exists($binary)) {
    return 'no ' . basename($binary) . ' in the archive';
  }
  if ($os !== 'windows') {
    @chmod($binary, 0755);
  }

  // Windows: the extensions Rune reaches for (static builds carry theirs inside)
  $extensions = [];
  if ($os === 'windows') {
    foreach (['curl', 'fileinfo', 'mbstring', 'openssl', 'phar', 'zip'] as $extension) {
      if (file_exists($path . "ext/php_$extension.dll")) {
        $extensions[] = $extension;
      }
    }
  }

  // the base php.ini of Rune, on every OS: only what Rune needs (the user's own settings go in @liberation/php.d/)
  if (!file_exists($path . 'php.ini')) {
    $ini = "; the base php.ini of Rune (sentinel --runtime-install): it may be written again\n"
      . "; your own settings: @liberation/php.d/*.ini, read after this one by the launcher\n"
      . ($os === 'windows' ? "extension_dir = \"ext\"\n" . implode('', array_map(fn($extension) => "extension=$extension\n", $extensions)) : '')
      . "date.timezone = UTC\n";
    file_put_contents($path . 'php.ini', $os === 'windows' ? str_replace("\n", "\r\n", $ini) : $ini);
  }
  $record['extensions'] = $extensions;
  return null;
}

#NOTE: Keeps the PHP that runs now in @liberation/ (no download): Windows copies its whole folder, Linux and macOS the binary.
function runtime_php_local() {
  $version = preg_replace('/[^0-9.].*$/', '', PHP_VERSION);
  $name = "php@$version";
  $path = runtime_path($name);
  if (is_dir($path)) {
    return [null, "$name is already in @liberation/ (remove it first: --runtime-remove=$name)"];
  }
  [$os, $arch] = runtime_target();
  $binary = realpath(PHP_BINARY);
  if (!$binary || !is_file($binary)) {
    return [null, 'the PHP binary that runs now can not be found'];
  }
  mkdir($path, 0755, true);
  if ($os === 'windows') {
    // php.exe, its DLLs, ext/ and php.ini sit in one folder
    $from = dirname($binary) . DIRECTORY_SEPARATOR;
    $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
      $target = $path . substr($item->getPathname(), strlen($from));
      $item->isDir() ? @mkdir($target, 0755, true) : copy($item->getPathname(), $target);
    }
  } else {
    copy($binary, $path . 'php');
    @chmod($path . 'php', 0755);
  }

  $record = ['version'=> $version, 'os'=> $os, 'arch'=> $arch, 'source'=> 'local', 'sha256'=> '', 'extensions'=> get_loaded_extensions()];
  runtime_bind('php', $record);
  return [$path, null];
}

#NOTE: Writes the launcher next to the runite for the PHP in use: <runite>.bat on Windows, <runite>.sh elsewhere: [file, null] or [null, problem].
function runtime_launcher( String $runite ) {
  $php = runtime_bond()['php'] ?? null;
  if (!$php || empty($php['version']) || !is_dir(runtime_path('php@' . $php['version']))) {
    return [null, 'no PHP runtime in use: php ' . basename($runite) . ' sentinel --runtime-install'];
  }
  runtime_guard();
  $folder = '@liberation/php@' . $php['version'];
  $name = basename($runite);
  $base = AETHER_REPO . '/' . preg_replace('/\.php$/i', '', $name);
  $ini = file_exists(runtime_path('php@' . $php['version']) . 'php.ini');
  // php.d/ is added to the scan list of the build (the leading separator keeps the build's own)
  if (($php['os'] ?? '') === 'windows') {
    $file = $base . '.bat';
    $windows = str_replace('/', '\\', $folder);
    $launcher = "@echo off\r\nrem written by Rune (sentinel --runtime-launcher)\r\nsetlocal\r\nset \"PHP_INI_SCAN_DIR=;%~dp0@liberation\\php.d\"\r\n"
      . "\"%~dp0$windows\\php.exe\"" . ($ini ? " -c \"%~dp0$windows\\php.ini\"" : '') . " \"%~dp0$name\" %*\r\n";
  } else {
    $file = $base . '.sh';
    $launcher = "#!/bin/sh\n# written by Rune (sentinel --runtime-launcher)\nDIR=\"\$(cd \"\$(dirname \"\$0\")\" && pwd)\"\n"
      . "PHP_INI_SCAN_DIR=\":\$DIR/@liberation/php.d\" exec \"\$DIR/$folder/php\"" . ($ini ? " -c \"\$DIR/$folder/php.ini\"" : '') . " \"\$DIR/$name\" \"\$@\"\n";
  }
  if ($file === AETHER_REPO . '/' . $name) {
    return [null, 'the launcher would replace the runite itself'];
  }
  file_put_contents($file, $launcher);
  if (str_ends_with($file, '.sh')) {
    @chmod($file, 0755);
  }
  return [$file, null];
}

#NOTE: Makes a kept runtime the one in use (bond.json; the oath asks for it unless already kept): [record, null] or [null, problem].
function runtime_use( String $name ) {
  [$runtime, $version] = runtime_name($name);
  $path = runtime_path("$runtime@$version");
  if ($runtime === '' || $version === '' || !is_dir($path)) {
    return [null, "$runtime@$version is not in @liberation/"];
  }
  $data = runtime_bond();
  [$os, $arch] = runtime_target();
  if ($runtime === 'php') {
    $os = file_exists($path . 'php.exe') ? 'windows' : (($data['php']['os'] ?? '') === 'macos' ? 'macos' : ($os === 'windows' ? 'linux' : $os));
  }
  $same = (($data[$runtime]['version'] ?? '') === $version) ? $data[$runtime] : [];
  $record = ['version'=> $version, 'os'=> $os, 'arch'=> $data[$runtime]['arch'] ?? $arch, 'source'=> $same['source'] ?? 'kept', 'sha256'=> $same['sha256'] ?? ''];
  if ($runtime === 'php') {
    $record['extensions'] = [];
    foreach (['curl', 'fileinfo', 'mbstring', 'openssl', 'phar', 'zip'] as $extension) {
      if (file_exists($path . "ext/php_$extension.dll")) {
        $record['extensions'][] = $extension;
      }
    }
  }
  runtime_bind($runtime, $record);
  return [runtime_bond()[$runtime], null];
}

#NOTE: Removes a runtime from this machine (the oath is left as it is); when it was in use, the newest kept version that keeps the oath takes its place.
function runtime_remove( String $name ) {
  [$runtime, $version] = runtime_name($name);
  $path = runtime_path("$runtime@$version");
  if ($runtime === '' || $version === '' || !preg_match('/^[a-z0-9._-]+$/', $runtime) || !preg_match('/^[A-Za-z0-9._-]+$/', $version) || !is_dir($path)) {
    return false;
  }
  forger_clean($path, true);
  @rmdir($path);
  $bond = runtime_bond();
  if (($bond[$runtime]['version'] ?? '') === $version) {
    unset($bond[$runtime]);
    runtime_bond_save($bond);
    $asked = runtime_oath_version(runtime_oath()[$runtime] ?? null);
    $left = array_values(array_filter(runtime_list(), fn($kept) => runtime_name($kept)[0] === $runtime && runtime_oath_kept($asked, runtime_name($kept)[1])));
    if ($left) {
      runtime_use(end($left));
    }
  }
  return !is_dir($path);
}

#NOTE: Keeps the oath on this machine: every runtime it asks for is bound — a kept one, or one fetched now.
#NOTE: Returns [ [runtime, asked, state, note], … ] — state: bound | kept | installed | problem.
function runtime_oath_keep( String $os = '', String $arch = '' ) {
  [$os, $arch] = runtime_target($os, $arch);
  $done = [];
  foreach (runtime_oath() as $runtime=>$entry) {
    $asked = runtime_oath_version($entry);
    if (!preg_match('/^[a-z0-9._-]+$/', (string) $runtime) || !preg_match('/^[A-Za-z0-9._-]+$/', $asked)) {
      $done[] = [$runtime, $asked, 'problem', 'not a runtime and version'];
      continue;
    }
    $bound = runtime_bond()[$runtime]['version'] ?? '';
    if (runtime_oath_kept($asked, $bound) && is_dir(runtime_path("$runtime@$bound"))) {
      $done[] = [$runtime, $asked, 'bound', "$runtime@$bound"];
      continue;
    }
    $kept = array_values(array_filter(runtime_list(), fn($name) => runtime_name($name)[0] === $runtime && runtime_oath_kept($asked, runtime_name($name)[1])));
    if ($kept) {
      runtime_use(end($kept));
      $done[] = [$runtime, $asked, 'kept', end($kept)];
      continue;
    }
    if ($runtime === 'php') {
      [$build, $problem] = runtime_php_find($asked, $os, $arch);
    } else {
      $link = is_array($entry) ? (string) (($entry['url'] ?? [])[$os] ?? '') : '';
      [$build, $problem] = $link !== '' ? [['version'=> $asked, 'url'=> $link, 'sha256'=> ''], null] : [null, "the oath has no link for $os"];
    }
    if ($build) {
      [$path, $problem] = runtime_install($runtime, $build['version'], $build, $os, $arch);
    }
    $done[] = ($build && $path) ? [$runtime, $asked, 'installed', "$runtime@{$build['version']}"] : [$runtime, $asked, 'problem', $problem];
  }
  return $done;
}
