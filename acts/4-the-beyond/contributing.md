# Contributing

> From an issue to a merged change.

Anyone who keeps the laws can keep Rune. You do not need its first creator — you need a trial that proves the problem, a change that keeps the contract, and a clear pull request.

## 1. Set up
- PHP 8.1 or newer, Composer, Git.
- Fork `devneet-id/rune` and clone it next to a workshop folder of your own that loads it from disk — see [The Workshop](the-workshop.md).
- In the workshop, make one normal runite (Awakening) and one in evolution mode (`Rune\Ethereal::evolution();`).

## 2. Find the work
- [Known Issues](known-issues.md) — bugs with their files.
- A failing trial in your workshop.
- A Phantasm that no longer matches the code (`grimoire --runic=X` vs the source).
- An issue on GitHub. Open one if none exists: what you ran, what you saw, what you expected.

## 3. Prove it
Write the check before the fix: a `trial(...)` in an existing scenario, or a new scenario folder with its own `test` cast. Run it and watch it fail.

## 4. Change it — keep the laws
- Logic goes into **Entity**; the **Manifest** only forwards and records arcane.
- A `#NOTE` above every new node.
- New constants, globals, functions use the rune prefix.
- Do not stretch a rune into another rune's purpose.
- Keep LF (never commit CRLF); `php -l`.

The upstream `CONTRIBUTING.md` shows a handy way to build a new node: write its Ether, Essence, Entity and a small Manifest inside a test cast first, run it, then move each part into the right file of the rune.

## 5. Update the contract
From your evolution runite:
```bash
php evolve sentinel --phantasm-repair=Whisper --mode=node   # nodes from the code
php evolve sentinel --phantasm-repair=Whisper --mode=note   # #NOTE → nodes
php evolve sentinel --phantasm-repair=Whisper --mode=link   # runes it uses
php evolve sentinel --phantasm-upgrade=Whisper              # raise the version
php evolve grimoire --runic=Whisper                         # read it back
```
`--phantasm-repair=Whisper` runs node + link + note + version at once; `--phantasm-repair --all` does it for every rune.

## 6. Test again
Your trial passes, and nothing else broke: run every trial in your workshop again.

## 7. Pull request
- Branch from `1.x`, one commit per change ([Release](release.md) has the commit format).
- Title: like a commit (`fix: ...`, `fix(sentinel): ...`).
- Description:
```markdown
## Summary
What changes, in two sentences.

## Commits
- fix(chanter): ... (issue)

## Why
| # | Problem |
|---|---|

## Test
- php cast test → n/n (the trial you added)
- every other trial → n/n
```
- Include the trial (or the test cast) so the reviewer can run it.

## A new origin rune?
New runes start as **evolution runes** in `@evolution/` ([Create a Rune](../3-evolution-of-eidos/create-rune.md)). An origin rune is added only when an evolution rune has proved a purpose no origin rune has. Propose it in an issue first, with its Phantasm and its runites.

## Contributing to the lore
Changed behaviour → the pull request says which lore pages change (a short *Lore* line); the realm is updated after the release, in one pass. See [Keeping the Lore](keeping-the-lore.md) and the law [docs follow the release](https://github.com/devneet-id/lore/blob/main/covenant/workflow.md#docs-follow-the-release).
