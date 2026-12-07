# Keeper

> Keeper is the memory of a runite. With it, the app remembers — and `.echoes` appears for the first time.

→ Reference: [Keeper](../../runes/keeper.md)

## Remember the notes
Replace the empty array with what Keeper holds, and keep the notes after every change:

```php
// the notes live in .echoes/<runite>/notes.json
$NOTES = (array) (Keeper::item('notes') ?: []);
function notes_keep() {
  global $NOTES;
  return Keeper::item('notes', (object) $NOTES);
}
```

Then call `notes_keep();` after each add, edit and remove.

- `Keeper::item('notes')` reads. It gives an **object** (or `null` when there is nothing yet) — `(array)` turns it back.
- `Keeper::item('notes', $data)` writes `notes.json`.
- Shared by several processes at once (workers, two terminals)? `Keeper::item('notes', fn($old) => …)` reads, changes and writes under one lock — see [Keep Data (CRUD)](../../engravings/crud.md).
- Write `(object) $NOTES` so `notes.json` is always a JSON object, whatever the keys — even when the list is empty (`{}`). (`Keeper::item()` reads only when the second argument is left out; the Entity `keeper_item()` treats any empty value as a read.)

Make sure `Keeper::begin()` / `Keeper::end()` are in place ([Sentinel](sentinel.md#keeper-needs-begin-and-end)).

## It remembers
```bash
php cast note --add="Buy milk"
php cast note --add="Call mom"
php cast notes
```
```
[√] Added #1
[√] Added #2
#1 Buy milk
#2 Call mom
```

Three runs, one memory.

## `.echoes` appears
```
notes/
├── cast
├── weaver/
└── .echoes/
    └── cast/                 one folder per runite
        ├── notes.json        your item
        ├── arcane.txt        the trace of the last run
        ├── arcanes/          the trace of every run, by date
        ├── glitch.txt        the last error, if any
        └── shard.json        files that travel with the relic
```

```json
{
  "0": "Buy oat milk"
}
```

Now the Grimoire can read the flow:

```bash
php cast grimoire --arcane
```
```
 103 | λ2026-10-23 12:55:45 ϟ0.0087s ϟ0.00000s   .::BURST::.   [ϻ] Keeper.manifest.end:

CURRENT ARCANE STATS:
  Execute »   Process = 105, End in = 0.0087s
  Module »    Manifest = 13, Entity = 21
```

Reading the arcane is [Act 2](../2-understanding-its-flow/arcane.md). For now: every step of the run is there.

## Cast it from anywhere
`.echoes` always lives next to the runite, not in the folder you run from. From the parent folder:

```bash
cd ..
php notes/cast notes
```

…reads the same `notes/.echoes/cast/` — the same memory, no second `.echoes` in the parent.

## Its own settings
`.echoes` is also where the runite keeps what belongs to this machine only — an API URL, a token, a choice. Rune has no `.env`: `Keeper::item('config', …)` is the place, and `.echoes/` stays out of git (`php cast sentinel --gitignore`). Recipe: [Keep Settings in `.echoes`](../../engravings/settings.md).

## Trap
`Keeper::echo('note.txt', 'text')` writes a plain file in the echoes; `Keeper::echo('note.txt')` reads it back. Use `Keeper::item()` for data.

Next: [Forger](forger.md).
