# A Runite as a Server Service

> A worker that keeps running after the runite returns: start it, check it, stop it, and run jobs with a time limit.

**Runes:** Chanter, Whisper, Keeper, Specter · **From:** Act 3 · **Since:** 1.21.142

```php
// php cast start | status | stop | job --cmd="php build.php"
// (Keeper::begin() / Keeper::end() in the runite: casts and souls live in .echoes)

Chanter::cast('start', function() {
  $pid = Specter::cast('{{self}} work', [
    'detach'=> true,
    'title'=> 'worker',
    'log'=> __DIR__ . '/worker.log',
  ]);
  Whisper::echo($pid ? "worker started (pid $pid){{nl}}" : "worker is already alive{{nl}}");
}, 'Start the worker; it outlives this runite.');

Chanter::cast('status', function() {
  $beat = Specter::soul('beat:worker');
  Whisper::echo(Specter::alive('worker')
    ? "alive — {$beat->ticks} ticks, last at {$beat->at}{{nl}}"
    : "not running{{nl}}");
}, 'Is the worker alive?');

Chanter::cast('stop', function() {
  Whisper::echo(Specter::kill('worker') ? "worker stopped{{nl}}" : "no worker{{nl}}");
}, 'Stop the worker and its children.');

Chanter::cast('work', function() {
  Specter::loop(function($tick) {
    // one unit of work: read a queue item, answer it, write a report…
    print("tick $tick\n");
  }, sleep: 1000, title: 'worker');
}, 'The worker itself — started by start, not by hand.');

Chanter::cast('job --cmd', function() {
  $result = Specter::run(Chanter::spell('cmd'), timeout: 600, log: __DIR__ . '/job.log');
  Whisper::echo($result['timeout'] ? "stopped after 600s{{nl}}" : "exit {$result['code']} in {$result['time']}s{{nl}}");
}, 'Run one command to its end, with a log and a time limit.');
```

## How it works
- `'detach' => true` starts the command in its own session (`nohup` + `setsid` on Linux, `Start-Process` on Windows) and returns its **PID**. Specter keeps it in `.echoes/<runite>/cast.json` with its title.
- **One title, one process:** while `worker` is alive, a second `start` returns `false` and starts nothing.
- `Specter::alive('worker')` checks the PID; a zombie counts as ended. `Specter::kill('worker')` ends the whole group — TERM, then KILL after 2 s.
- `Specter::loop()` pauses between ticks (`sleep` in ms) and stops on `stop: fn($ticks) => …`, on a tick that returns `false`, or on a glitch. Every `beat` seconds it writes the soul `beat:<title>` = `{at, ticks, pid}` — that is what `status` reads.
- `Specter::run()` is for a job, not a service: it waits for the command, writes stdout and stderr to the log as they come, stops it past the timeout, and returns `['code', 'timeout', 'time']`. `onBeat: fn($seconds) => …` is called while it waits.
- Souls are written under Keeper's lock, so the worker and the runite can write souls at the same time.

## Traps
- Keeper must be engraved (`Keeper::begin()` / `Keeper::end()`): without `.echoes`, there is no `cast.json` and no soul.
- A tick that never returns blocks the loop: keep one tick short.
- Confirmed on Linux and Windows (devneet-id/rune#59). macOS is written, not run yet — see [Known Issues](../acts/4-the-beyond/known-issues.md).

Scenario: `serve-beyond-the-runite` on the `dev` branch.
