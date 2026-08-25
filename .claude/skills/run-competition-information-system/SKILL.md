---
name: run-competition-information-system
description: Build, run, and drive the Competition Information System (Laravel 13 + Inertia/Vue 3 + Reverb). Use when asked to start it, seed it, log in as admin or judge, take a screenshot of the dashboard or judge portal, or verify real-time scoring/locking works end to end.
---

Laravel + Inertia/Vue web app served automatically by Laravel Herd at
`http://competitioninformationsystem.test/` — there is no `artisan serve`
step. Drive it headlessly with the Playwright REPL driver at
`.claude/skills/run-competition-information-system/driver.mjs` (built
because `chromium-cli` isn't installed on this machine).

All paths below are relative to the repo root
(`/Users/nocejapatrick/Herd/CompetitionInformationSystem`).

## Prerequisites

This runs on macOS via [Laravel Herd](https://herd.laravel.com) — Herd
provides PHP 8.4 and auto-serves any project directory under `~/Herd/` at
`<dirname>.test`. Verify it's serving:

```bash
curl -s -o /dev/null -w "HTTP %{http_code}\n" http://competitioninformationsystem.test/
# → HTTP 200
```

MySQL 8 runs via Homebrew (`brew services list | grep mysql`), independent
of Herd. Node is managed by `nvm` — **the default `PATH` resolves to an
ancient Node v14**, which breaks `npm`/Vite/Playwright. Always:

```bash
source "$HOME/.nvm/nvm.sh" && nvm use v24.14.1
```

before any `npm`/`npx`/`node` command below.

## Setup

Dependencies are already installed (`vendor/`, `node_modules/`, and this
skill's own `node_modules/`). From a clean clone:

```bash
composer install
source "$HOME/.nvm/nvm.sh" && nvm use v24.14.1
npm install
npm run build                      # or `npm run dev` while iterating
cd .claude/skills/run-competition-information-system && npm install && npx playwright install chromium && cd -
```

`.env` needs real MySQL credentials (`DB_USERNAME`/`DB_PASSWORD`) and
Reverb keys (`REVERB_APP_ID`/`REVERB_APP_KEY`/`REVERB_APP_SECRET` — the
Reverb *installer* normally fills these in, but if it errors out partway,
generate them yourself, e.g. `php -r "echo bin2hex(random_bytes(20));"`).

```bash
php artisan migrate --force
php artisan db:seed --force        # creates the admin user, see Gotchas
```

## Build

No separate build step beyond `npm run build` above (Vite writes to
`public/build/`, which Herd serves directly — no dev server required to
view the app, only to get HMR while iterating on Vue components).

## Run (agent path)

The driver is a small stdin-driven REPL (`chromium-cli`-alike, since that
tool isn't installed here) that keeps one Playwright page alive across
commands. Pipe a script to it:

```bash
source "$HOME/.nvm/nvm.sh" && nvm use v24.14.1
node .claude/skills/run-competition-information-system/driver.mjs <<'EOF'
nav http://competitioninformationsystem.test/login
wait-for input[id=email]
fill input[id=email] pnenoceja@tesda.gov.ph
fill input[id=password] password
click button:has-text("Log in")
wait-for text=Events
screenshot dashboard
console --errors
quit
EOF
```

Screenshots land in
`.claude/skills/run-competition-information-system/screenshots/`
(each named, plus the latest copied to `screenshot.png`).

| command | what it does |
|---|---|
| `nav <url>` | navigate |
| `wait-for <selector-or-text=...>` | wait for visible (Playwright locator syntax — `text=`, CSS, `:has-text()` all work) |
| `click <selector>` | click |
| `fill <selector> <value...>` | fill an input |
| `press <key>` | keyboard press on focused element |
| `set-cookie <name> <value>` | add a cookie to the current page's domain |
| `screenshot [name]` | full-page screenshot |
| `console --errors` | dump captured console/page errors since launch |
| `eval <js>` | evaluate JS in page context, prints JSON result |
| `url` | print current URL |
| `quit` / `exit` | close browser, end session |

**Judge login** needs a per-judge pin code, which only exists in plaintext
for a few seconds right after "Add Judge" (it's hashed in the DB after
that — extract it from the flash banner):

```bash
node .claude/skills/run-competition-information-system/driver.mjs <<'EOF'
... (log in as admin, navigate to the event, as above) ...
fill input[id=judge-name] Some Judge
click button:has-text("Add Judge")
wait-for text=New judge pin code
eval document.querySelector('.font-mono.font-semibold')?.textContent
quit
EOF
# then, in a fresh driver session:
# nav http://competitioninformationsystem.test/events/{id}/judge
# fill input[id=passkey] <the pin> ; click button:has-text("Enter")
```

**Real-time features** (live leaderboard, round activation, judge locks)
need the Reverb server running as a background process:

```bash
php artisan reverb:start &
```

Not required just to view/screenshot pages — Echo simply won't get live
updates without it.

## Run (human path)

Just open `http://competitioninformationsystem.test/` in a browser — Herd
is already serving it. `npm run dev` only matters for Vite HMR while
editing Vue components; stop it with the usual Ctrl-C (kill the port if
it lingers: `lsof -ti:5173 -sTCP:LISTEN | xargs -r kill`).

## Test

```bash
php artisan test
```

32 tests pass (Auth/Profile scaffolding + `RoundLockingTest`, the
round-finalization/lock-cascade coverage). Uses an isolated sqlite
`:memory:` DB per `phpunit.xml` — **see Gotchas before trusting that
isolation blindly.**

---

## Gotchas

- **Two separate stale-cache traps, same root cause.** Herd/Artisan can
  leave `bootstrap/cache/config.php` and `bootstrap/cache/routes-v7.php`
  around from an earlier `artisan optimize` (or similar). When present,
  Laravel ignores live edits to `.env`, `config/*.php`, and
  `routes/*.php` entirely — no error, it just silently runs on stale
  values. This caused a real incident: a stale config pinned `APP_ENV` to
  `local` and `DB_CONNECTION` to the **real** `mysql` connection during a
  `php artisan test` run; `RefreshDatabase`'s first-run `migrate:fresh`
  then executed against the live database instead of the sqlite
  `:memory:` `phpunit.xml` specifies, wiping real seeded data. Confirmed
  via MySQL binlog analysis (`SHOW BINARY LOGS`, `mysqlbinlog -v`) —
  `binlog_format=ROW` and `log_bin=ON` by default in this Homebrew MySQL,
  so if this ever happens again the row-level data is very likely still
  recoverable from the binlog for ~30 days (`binlog_expire_logs_seconds`)
  before deciding data is truly gone.
  → Always `php artisan config:clear && php artisan route:clear` after
  touching `.env`/`config/*`/`routes/*`, **before** running anything that
  writes to the database (tests especially). If edits still don't seem
  to take effect after clearing both caches, PHP-FPM's own OPcache can
  also be holding stale bytecode — `herd restart` resets it.
- **Presence-channel auth silently 403s for any "user" that isn't a real
  Auth guard user** — Laravel's `PusherBroadcaster::auth()` (Reverb uses
  the Pusher protocol) calls `$request->user()` and throws
  `AccessDeniedHttpException` immediately if that's null on a
  private/presence channel, **before your `Broadcast::channel()` closure
  ever runs** — no way for the closure to intervene, and no application
  log entry either (it's not treated as an error). This app's judges
  authenticate via event pin code, not Laravel's default `web` guard, so
  the fix was a dedicated `judge` guard (`config/auth.php`) backed by the
  `Judge` model implementing `Authenticatable`, logged in via
  `Auth::guard('judge')->login($judge)` in `JudgeAuthController`, and
  `Broadcast::channel('event.{eventId}', ..., ['guards' => ['web',
  'judge']])` in `routes/channels.php` so either guard can satisfy
  `retrieveUser()`. If you add another non-`users`-table actor that needs
  channel access, it needs the same treatment — a raw `session()`
  flag is not enough, no matter how solid the closure's own logic is.
- **`npx playwright --version` silently misbehaves under the default
  Node v14** (prints something that looks like an unrelated npm version
  number, not Playwright's) — always `nvm use v24.14.1` first; see
  Prerequisites.
- **Leaderboard shows 0.00 for every contestant while the event is in
  `draft` status.** That's intentional — `EventController::show` only
  runs `ScoringTabulationService::leaderboard()` once `status !==
  'draft'`. Not a bug if you see it on a freshly-created event.

## Troubleshooting

- **`ls: bootstrap/cache/config.php: No such file` after
  `config:clear`**: expected — that's the cache being removed, not an
  error.
- **`POST .../criteria-groups/{id}` (or any admin form) returns 419**:
  almost always the stale-config-cache trap above, not a real CSRF bug —
  `php artisan config:clear` first.
- **A locked round's edit/delete requests return 423**: intentional
  (`CriteriaGroup::isFullyLocked()` guard) — not a driver/harness issue.
- **Playwright `chromium.launch()` hangs or errors "executable doesn't
  exist"**: run `npx playwright install chromium` inside this skill
  directory (it has its own `node_modules`, separate from the app's).
- **`node driver.mjs` throws `ERR_MODULE_NOT_FOUND: playwright`**: you're
  running it from the wrong `node_modules` — either run `node
  .claude/skills/run-competition-information-system/driver.mjs` from the
  **repo root** (the app's `package.json` doesn't have Playwright; the
  skill's own `node_modules` next to `driver.mjs` does), or `cd` into the
  skill directory first if invoking `node` some other way.
