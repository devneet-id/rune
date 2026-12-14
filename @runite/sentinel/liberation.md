# @liberation — The Liberation of Forte

Hello, and welcome to the liberation of Rune.

This folder opened because your runite calls `Rune\Ethereal::liberation();`.
*Forte* is freedom in ability: your app is no longer bound to what the machine it lands on has installed.
Liberation keeps **portable runtimes** next to your runite — any runtime that runs from its own folder, the way PHP does: PHP, Node, Python… PHP is the first one Rune can find by version.

## ✦ What lives here
- `<runtime>@<version>/` — one portable runtime per folder, e.g. `php@8.3.36/` (`php` / `php.exe`, `ext/`, `php.ini`).
  Take PHP with `php cast sentinel --runtime-install=php@8.3`; any other runtime from a link with `--runtime-url`.
- `oath.json` — what this root asks for: a version for each runtime (`"php": "8.3"`). It travels with your repository.
- `bond.json` — what this machine holds: the exact version, OS, architecture, source, sha256 and binary. It stays here.
- `php.d/` — your own php.ini settings (`*.ini`), read after the base `php.ini` of Rune by the launcher. They travel, and survive a change of version.
- `.gitignore` — written by Rune: only `oath.json`, `README.md` and `php.d/` travel.

## ✦ First steps
1. `php cast sentinel --runtime-install` — the PHP you are running now (`php@<version>` for another one).
2. `php cast sentinel --runtime-list` — the runtimes kept here.
   After a fresh clone: `php cast sentinel --runtime-oath` takes every runtime `oath.json` asks for.
3. `@liberation/php@<version>/php cast` — run your runite with it.

Windows runtimes come from windows.php.net, Linux and macOS ones from static-php (dl.static-php.dev).

*This file is only a greeting — Rune does not read it.*
