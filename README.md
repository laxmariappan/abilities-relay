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

<video src="https://github.com/laxmariappan/abilities-relay/releases/download/v0.1.0-alpha/abilities-relay-demo.mp4" controls width="100%"></video>

---

## How it works

```
WP Ability ──► REST Route ──► Browser ──► AI Agent Tool
(show_in_rest)  /wp-abilities/  navigator.   registerTool()
                v1/             modelContext
```

1. On each `wp-admin` page load the plugin collects public Abilities the current user may run.
2. If `navigator.modelContext` exists, it registers one WebMCP tool per Ability.
3. When an agent calls a **write** tool, a confirm card appears — the user clicks Approve.
4. The JS calls the Abilities REST run endpoint (same-origin, nonce-authenticated).
5. WordPress re-checks permissions, validates input, runs the Ability.

**Zero glue code for plugin authors.** Same WordPress permission model. Human confirm before writes.

---

## Requirements

- WordPress 6.9+ (Abilities API)
- PHP 7.4+
- Chrome with WebMCP origin trial enabled

---

## Installation

1. Download or clone this repo into `wp-content/plugins/abilities-relay`
2. Activate the plugin in **Plugins → Installed Plugins**
3. Go to **Settings → Abilities Relay** and toggle Enable
4. Open Chrome with WebMCP enabled — your site's public Abilities are now registered as AI tools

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
```

### Lint

```bash
npm run lint
npm run format
```

---

## Settings

| Setting | Description |
|---|---|
| Enable WebMCP | Registers Abilities as WebMCP tools on `wp-admin` pages |
| Allowed Abilities | Which `show_in_rest: true` Abilities to expose (default: all) |

---

## REST API

| Method | Route | Description |
|---|---|---|
| `GET` | `/wp-abilities/v1/abilities` | List exposed Abilities as tool descriptors |
| `GET` | `/wp-abilities/v1/abilities/{name}/run` | Run a read-only Ability |
| `POST` | `/wp-abilities/v1/abilities/{name}/run` | Run a write Ability (requires human confirm) |

All routes require a valid nonce. Permissions are re-checked server-side on every call.

---

## Security

- Write operations require an explicit human confirm card before the REST call is made.
- Server always re-validates permissions via `WP_Ability::check_permissions()`.
- Only Abilities with `meta['show_in_rest'] = true` are exposed.
- Nonce-authenticated, same-origin only.

---

## License

GPL-2.0-or-later
