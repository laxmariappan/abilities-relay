# Abilities Relay

> Relay WordPress Abilities to browser AI agents via WebMCP.

[![CI](https://github.com/laxmariappan/abilities-relay/actions/workflows/ci.yml/badge.svg)](https://github.com/laxmariappan/abilities-relay/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)](https://php.net)
[![WordPress](https://img.shields.io/badge/WordPress-6.9%2B-blue)](https://wordpress.org)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE)

Exposes every public, permission-checked Ability registered on a WordPress site as a [WebMCP](https://github.com/WICG/webmcp) tool, so any plugin that registers Abilities becomes browser-agent-ready with zero extra code.

**Status:** early development. Requires WordPress 6.9+ (Abilities API) and Chrome with WebMCP enabled.

---

## Demo

[![Abilities Relay explainer (animated; click for the MP4)](docs/demo.gif)](https://github.com/laxmariappan/abilities-relay/releases/download/v0.1.0-alpha/abilities-relay-demo.mp4)

The video is an illustration, not a screen recording: the ability names and screens in it are simplified.

---

## How it works

```
WP Ability ──► manifest ──► WebMCP tool ──► core Abilities REST run endpoint
(show_in_rest)  (inlined     registerTool()   /wp-abilities/v1/abilities/{name}/run
                 by PHP)
```

1. On each `wp-admin` page load the plugin collects public Abilities the current user may run.
2. If `document.modelContext` (or the older `navigator.modelContext`) exists, it registers one WebMCP tool per Ability.
3. When an agent calls any tool that is not read-only, a confirm card appears. Page scripts have no hook to skip it.
4. The script calls the core Abilities REST run endpoint (same-origin, nonce-authenticated).
5. WordPress re-checks permissions, validates input, and runs the Ability.

**Zero glue code for plugin authors.** Same WordPress permission model. Human confirm before writes.

---

## Requirements

- WordPress 6.9+ (Abilities API)
- PHP 7.4+
- Chrome with WebMCP enabled

---

## Installation

The built script is not committed, so build it first:

```bash
git clone https://github.com/laxmariappan/abilities-relay.git
cd abilities-relay
npm install
npm run plugin-zip
```

1. Upload `abilities-relay.zip` in **Plugins → Add New → Upload Plugin** and activate it.
2. The relay is on by default. Choose which Abilities to expose under **Settings → Abilities Relay**.
3. Open `wp-admin` in Chrome with WebMCP enabled.

---

## Dev setup

Requires Docker + Node 18+.

```bash
npm install
npm run env:start   # starts WordPress at http://localhost:8888
npm run dev         # watch + build JS
```

Admin: `http://localhost:8888/wp-admin/` — user `admin`, password `password`.

```bash
npm run env:stop
```

### Tests

```bash
composer install
./vendor/bin/phpunit --testsuite unit
npm run test:e2e   # needs the wp-env site running
```

`.wp-env.json` maps `tests/e2e/mu-plugins` into the dev site, which adds `relay-test/*` fixture Abilities there.

### Lint

```bash
./vendor/bin/phpcs
```

---

## Settings

| Setting | Description |
|---|---|
| Enable relay | Registers Abilities as WebMCP tools on `wp-admin` pages (default: on) |
| Public Abilities | Which `show_in_rest` Abilities to expose. All are exposed until you first save; after that only the checked ones, so new Abilities start unchecked |

---

## REST API

The plugin adds no routes. It calls the core run endpoint, choosing the method from the Ability's annotations:

| Annotations | Method | Input |
|---|---|---|
| `readonly` | `GET` | `input[...]` query parameters |
| `destructive` and `idempotent` | `DELETE` | `input[...]` query parameters |
| anything else | `POST` | JSON body `{"input": ...}` |

---

## Activity log

**Settings → Relay Activity Log** shows the last 100 runs made by the relay script, including failed ones. Calls cancelled at the confirm card never reach the server and are not logged. Runs are identified by a request header, so this is a usage log, not a security audit trail.

---

## Security

- Every tool that is not read-only (and any marked destructive) waits for the confirm card.
- Read-only status comes from the Ability's own `annotations.readonly`.
- WordPress checks the user's permission on every run.
- Only Abilities with `meta['show_in_rest']` are exposed.
- The confirm card and the Ability checkboxes limit what the relay does. They are not a security boundary: any script running in your `wp-admin` session, or an agent that can click the page, can still act with your permissions.

---

## License

GPL-2.0-or-later
