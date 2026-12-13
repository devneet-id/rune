# Specter

> Enables out-of-process operations through soul-like abstractions—designed for managing complex, asynchronous, or decoupled executions by temporarily separating logic from the main flow while maintaining active control.

Specter works beyond the main flow. It keeps a **soul** that outlives a run, casts commands in another window or as a **detached** process that outlives the runite, watches it (`alive`) and ends it (`kill`), loops with a pause (`loop`), runs a command to its end with a log and a timeout (`run`), watches with the **seer**, observes folders, and starts a development server.

| | |
|---|---|
| **Version** | `1.13` |
| **Mark** | `VOID` |
| **By** | Anwar Achilles |
| **Introduced in** | Act 3 · Evolution of Eidos |
| **Uses** | [Keeper](keeper.md) (ether), [Aether](aether.md) (ether), [Weaver](weaver.md) (entity), [Forger](forger.md) (entity), [Whisper](whisper.md) (entity) |
| **Awaken** | `use Rune\Specter\Manifest as Specter;` · `Specter::ether()::essence()::entity();` |

## When to use
- Soul: `Specter::soul('name', $value)` writes any value (`0`, `''`, `false` too) / `Specter::soul('name')` reads / `Specter::soul('name', null)` removes.
- Another window: `Specter::cast('{{self}} serve', ['visible' => true])`.
- Dev server: `Specter::devserver(['port' => 8000, 'file' => ...])`.
- A worker that outlives the runite: `Specter::cast('{{self}} work', ['detach' => true, 'title' => 'worker'])` → its PID; `Specter::alive('worker')`, `Specter::kill('worker')`.
- A service loop: `Specter::loop(fn($tick) => …, sleep: 100, stop: fn($ticks) => …)`.
- A command to its end: `Specter::run($cmd, timeout: 900, log: $file)` → `['code', 'timeout', 'time']`.

## In code
```php
Chanter::cast('soul --name --value', function() {
  $name = Chanter::spell('name') ?: 'mood';
  $value = Chanter::spell('value');
  if (is_string($value)) {
    Specter::soul($name, $value);                         // .echoes/<runite>/soul.json
  }
  Whisper::echo("$name = " . (Specter::soul($name) ?? '(empty)') . '{{nl}}');
}, 'Keep a soul value. --name=mood --value=calm');

// open another terminal window and run a cast of this runite there
Chanter::cast('beside', function() {
  Specter::cast('{{self}} soul --name=mood', ['visible' => true]);
}, 'Run a cast in another window.');
```

## Manifest
Call from your runite: `Specter::name(...)`.

| Method | Note |
|---|---|
| `end()` | Ends the part of Specter in the flow (nothing to close yet). |
| `observer( $repo, $callback )` | Start observing changes in a directory and trigger callback on modification |
| `devserver( $configure )` | Launch a local PHP development server with configurable host, port, and router |
| `soul( String $name, Mixed ...$value )` | Store or retrieve a named soul value (persistent memory): one argument reads; a second one writes any value (0, "" and false too); null removes it |
| `cast( String $arg, Array $options = [] )` | Register or run a terminal command cast with optional behavior settings; with "detach" => true it outlives the runite and returns its PID (false when its title is still alive) |
| `seer( ?Callable $callback )` | Start a visual loop animation until a stop condition or glitch is met |
| `exit( String $arg )` | Mark a previously casted command as inactive (used to exit the cast lifecycle) |
| `alive( String\|Int $target )` | Whether a detached process (by title or PID) is alive |
| `kill( String\|Int $target )` | Ends a detached process (by title or PID) and what it started; false when nothing was alive |
| `loop( Callable $tick, Int $sleep = 100, ?Callable $stop = null, Float $beat = 5, String $title = "loop" )` | Runs a tick with a pause between (ms) until stop() or a false tick, with a heartbeat soul beat:<title> every $beat seconds; returns the ticks |
| `run( String $arg, Float $timeout = 900, String $log = "", ?Callable $onBeat = null, Float $beat = 5 )` | Runs a child command with a timeout (s), its output streamed to a log and onBeat every $beat seconds; returns ["code", "timeout", "time"] |

## Entity
The logic. Other runes call these functions too.

| Function | Note |
|---|---|
| `specter()` | main entity |
| `specter_soul_set( String $name, Mixed $value )` | Sets a soul value and persists it through the keeper, under one lock (several processes may write souls at once). |
| `specter_soul_get( String $name )` | Retrieves a soul value (false when it is not there) and refreshes the in-memory state; it only reads. |
| `specter_soul_save( $name, $value = null )` | Loads soul data from keeper; with a value (any, 0 and false too) it also writes it, under one lock. |
| `specter_soul_remove( String $name )` | Removes a soul value from both memory and keeper storage, under one lock. |
| `specter_cast_set( string $arg, array $options = [] )` | Executes a command with given options across platforms and logs the cast state. |
| `specter_cast_get( string $arg )` | Retrieves cast state by argument from keeper storage. |
| `specter_cast_save( $arg, $alive = true, $option = [] )` | Saves the cast command and its metadata to keeper storage. |
| `specter_seer_set(?Callable $condition)` | Continuously calls a condition callback with spinner frames until stopped or glitch is detected. |
| `specter_exit( String $arg )` | Marks a casted specter command as no longer active. |
| `specter_detach( String $arg, Array $options = [] )` | Starts a command detached from the runite (it goes on when the runite ends), by title: its PID, or false when that title is still alive. |
| `specter_process_save( String $arg, String $title, Int $pid, Bool $alive )` | Keeps a process in cast.json (title, PID, alive), under one lock. |
| `specter_process_find( String\|Int $target )` | Finds a kept process by title or PID: [arg, entry] — the alive one first — or null. |
| `specter_pid_alive( Int $pid )` | Whether a PID runs on this machine (a zombie counts as ended). |
| `specter_alive( String\|Int $target )` | Whether a process kept by title (or a PID) is alive; cast.json follows what is found. |
| `specter_kill( String\|Int $target )` | Ends a process kept by title (or a PID), with what it started: true when it was alive and is ended, false when there was nothing to end. |
| `specter_loop( Callable $tick, Int $sleep = 100, ?Callable $stop = null, Float $beat = 5, String $title = "loop" )` | Runs a tick again and again with a pause of $sleep ms between (no loop without a pause) until stop() is true, the tick returns false or a glitch is written; writes a heartbeat soul beat:<title> every $beat seconds; returns the number of ticks. |
| `specter_run( String $arg, Float $timeout = 900, String $log = "", ?Callable $onBeat = null, Float $beat = 5 )` | Runs a command and waits for it: its output (stdout and stderr) goes to $log as it comes, onBeat(seconds) is called every $beat seconds, and past $timeout seconds it is stopped; returns ["code", "timeout", "time"]. |

## Ether
Constants — truth that never changes.

| Constant | Note |
|---|---|
| `SPECTER` | main ether |
| `SPECTER_ECHOES_SOUL` | Path to the file where Specter soul data (state/configuration) is stored. |
| `SPECTER_ECHOES_CAST` | Path to the file where Specter cast data (execution history/config) is stored. |
| `SPECTER_CAST_DEFAULT` | Default structure for a Specter cast, indicating execution state and options. |
| `SPECTER_CAST_ARG_DEFAULT` | Default command-line options for Specter cast executions. |
| `SPECTER_SEER_OPTION` | Default configuration for Specter Seer, mainly controlling loop speed and delays. |

## Essence
Globals — state that changes as the flow goes on.

| Global | Note |
|---|---|
| `$SPECTER` | main essence |
| `$SPECTER_ITEMS` | Holds the list of all registered Specter items. |
| `$SPECTER_STATS` | Stores runtime statistics for Specter items. |
| `$SPECTER_SOUL` | Stores the soul data of the Specter, usually persistent state or configuration. |
| `$SPECTER_CAST` | Contains casting records and arguments used when Specter runs external processes. |

## Notes
- `{{self}}` becomes `php <runite>`.
- Visible casts open `cmd` on Windows, Terminal on macOS, `gnome-terminal` on Linux (no other Linux terminal yet — devneet-id/rune#26).
- `'blocking' => false` returns at once; hidden on Linux and macOS the command runs with `nohup sh -c '…' &`, so it goes on when the runite ends.
- **Detach** (1.13, devneet-id/rune#50): `['detach' => true]` returns the PID, or `false` while that title is still alive — one title, one process. Linux/macOS: `nohup` in its own session (`setsid` where there is one), so the whole group can be ended; Windows: `Start-Process -PassThru` (`'minimized' => true`, or hidden). `'log' => $file` gets its output. Kept in `cast.json` with `title`, `pid`, `alive`.
- `alive($title|$pid)` / `kill($title|$pid)`: the group first, TERM then KILL after 2 s (Windows `taskkill /T /F`); a zombie counts as ended.
- `loop($tick, sleep: 100, stop: null, beat: 5, title: 'loop')` — a pause between ticks, stops on `stop($ticks)`, on a tick that returns `false` or on a glitch; it keeps a heartbeat soul `beat:<title>` = `{at, ticks, pid}`.
- `run($cmd, timeout: 900, log: '', onBeat: null, beat: 5)` — stdout and stderr go to the log as they come; past the timeout the command itself is stopped; returns `['code', 'timeout', 'time']`.
- Souls are written under Keeper's lock (`keeper_item_update()`), so processes writing souls at once lose none; reading a soul no longer writes `soul.json`.
- Detach, alive and kill are confirmed on Linux and Windows (devneet-id/rune#59); macOS is written, not run yet ([Known Issues](../acts/4-the-beyond/known-issues.md)).
- The soul lives in `.echoes/<runite>/soul.json`, so Keeper must be engraved. One argument reads (`false` when not there), a second one writes whatever it is, `null` removes (devneet-id/rune#46, 1.21.140).

---
*Generated from `Specter/Phantasm.php` (version 1.13). Read it live with `php cast grimoire --runic=Specter`.*
