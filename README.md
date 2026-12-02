# Abilities Relay

> Relay WordPress Abilities to browser AI agents via WebMCP.

Exposes every public, permission-checked Ability registered on a WordPress site as a [WebMCP](https://github.com/WICG/webmcp) tool, so any plugin that registers Abilities becomes browser-agent-ready with zero extra code.

**Status:** early development. Requires WordPress 6.9+ (Abilities API) and Chrome with WebMCP enabled.

## How it works

1. On each `wp-admin` page load the plugin collects public Abilities the current user may run.
2. If `navigator.modelContext` exists, it registers one WebMCP tool per Ability.
3. When an agent calls a tool, write operations show a confirm card; the user clicks Approve.
4. The JS calls the Abilities REST run endpoint (same-origin, nonce-authenticated).
5. WordPress re-checks permissions, validates input, runs the Ability.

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

## Open questions (verify before shipping)

- [ ] Exact WebMCP API names (`registerTool`, `provideContext`, confirm hook) — check latest spec.
- [ ] Abilities REST route (`/wp/v2/abilities/{name}/run`) — verify against WP 6.9.
- [ ] Annotation keys (`meta.annotations.readonly`, `meta.annotations.destructive`) — verify.
- [ ] Tool name character set — does the spec accept `__` as `/` replacement?

## License

GPL-2.0-or-later
