# Rename to MD3 AI MCP (MD3-56)

Ticket: [MD3-56](https://md3digitalsolutions.atlassian.net/browse/MD3-56), a subtask of MD3-36 (publish on WordPress.org).

## Why

The WordPress.org slug can't change after approval, and Dariel wants no trademark question in the plugin's name. Plugin Check flags "wp" (as a whole token) and "wordpress" (anywhere) in the plugin name and slug, so "MD3 WP MCP" / `md3-wp-mcp` gets a `trademarked_term` warning. The new name is **MD3 AI MCP**, slug **`md3-ai-mcp`** (free on WordPress.org on 2026-12-21). WordPress, Claude, ChatGPT and other third-party names stay in the description and tags, never in the name.

## Goals

- The public identity is `md3-ai-mcp` everywhere: plugin name, main file, folder, build zip, text domain, translation files, MCP endpoint, OAuth routes, ability names, admin page, discovery documents, scripts and current docs.
- Claude and Muse connect to `/wp-json/md3-ai-mcp/mcp` and run the tools.
- An existing install keeps its settings, clients, keys and log.

## Non-goals

- Renaming internal identifiers: options `md3_wp_mcp_*`, tables `{prefix}md3_mcp_*`, transients `md3_mcp_*`, the cron hook, the filters, the `MD3_WP_MCP_*` constants, the PHP functions `md3_wp_mcp_*` and the namespace `MD3\WPMCP`. None of them is shown to users or checked by Plugin Check, and keeping them avoids a data migration.
- An alias for the old endpoint (see Approaches).
- Renaming the GitHub repository or the local folder.
- Rewriting history: past CHANGELOG entries and the specs and plans in `docs/superpowers/` keep the old name.

## Anti-goals

- Losing data on our own sites during the upgrade.

## Approaches

1. **Rename the endpoint now, no alias (chosen by Dariel).** Every token's audience is `OAuth::resource_url()`, and the discovery paths are built from it, so the old and new URLs can't share tokens. The only installs today are our own sites: each client reconnects once.
2. Keep `md3-wp-mcp` in the endpoint and OAuth namespace. Nothing breaks, but the public URL keeps the old name forever. Rejected.
3. Serve both endpoints. That means two token audiences, two sets of discovery documents and the bearer guard accepting two routes, which is security-sensitive work for a few weeks of compatibility on sites we control. Rejected.

## What changes

| Where | Old | New |
|---|---|---|
| Plugin header | `MD3 WP MCP`, `Text Domain: md3-wp-mcp` | `MD3 AI MCP`, `Text Domain: md3-ai-mcp` |
| Main file, folder, zip | `md3-wp-mcp.php`, `md3-wp-mcp/`, `md3-wp-mcp-X.Y.Z.zip` | `md3-ai-mcp.php`, `md3-ai-mcp/`, `md3-ai-mcp-X.Y.Z.zip` |
| Translations | `languages/md3-wp-mcp*.{pot,po,mo}` | `languages/md3-ai-mcp*.{pot,po,mo}`, and "MD3 WP MCP" inside the strings |
| MCP endpoint | `/wp-json/md3-wp-mcp/mcp` | `/wp-json/md3-ai-mcp/mcp` (`Mcp\Server::ID`, `NAMESPACE`, `OAuth::resource_url()`) |
| OAuth and diagnostics REST namespace | `md3-wp-mcp/v1` | `md3-ai-mcp/v1` |
| Abilities | `md3-wp-mcp/<tool>`, category `md3-wp-mcp` | `md3-ai-mcp/<tool>`, category `md3-ai-mcp` |
| Server and discovery names | `MD3 WP MCP` | `MD3 AI MCP` |
| Admin page | `options-general.php?page=md3-wp-mcp`, title "MD3 WP MCP" | `page=md3-ai-mcp`, "MD3 AI MCP" |
| Discovery files ZIP | `md3-wp-mcp-discovery-files.zip` | `md3-ai-mcp-discovery-files.zip` |
| Redirect reason, log and exception prefixes | `MD3 WP MCP` | `MD3 AI MCP` |
| Contact link | `utm_source=md3-wp-mcp` | `utm_source=md3-ai-mcp` |
| `composer.json` name | `md3/md3-wp-mcp` | `md3/md3-ai-mcp` |
| `bin/build-zip.sh`, `bin/sync-to-site.sh`, sync-claude-md skill | `md3-wp-mcp` | `md3-ai-mcp` |
| README, CLAUDE.md, design.md, development.md, troubleshooting.md | old name and URLs | new name and URLs |

Kept on purpose: `Diagnostics::GUIDE_URL` still points at the GitHub repository `darielcorchado/md3-wp-mcp` (its name is not changing), and the upload path `/md3-mcp/upload/<token>` already has no "wp".

## Upgrade on our own sites

1. `bin/sync-to-site.sh` puts the build in `wp-content/plugins/md3-ai-mcp/`. Remove `wp-content/plugins/md3-wp-mcp/` through the site repo. **Never use "Delete" in wp-admin for the old copy**: it runs `uninstall.php`, which drops the tables and the OAuth keys. Once MD3 AI MCP is active it refuses that uninstall (`Plugin::refuse_old_copy_uninstall()` on `pre_uninstall_plugin`, added after the code review).
2. WordPress deactivates the missing old plugin. Activate "MD3 AI MCP": `Plugin::activate()` runs `Schema::install()` (idempotent) and schedules the cleanup only if it's missing. The options, tables and keys are unchanged, so settings, clients and the log carry over.
3. Sites with firewall exceptions for the old paths (GridPane 7G, Cloudflare, Wordfence, ModSecurity, Sucuri; see docs/troubleshooting.md): change `md3-wp-mcp` to `md3-ai-mcp` in those rules, or the new endpoint stays blocked.
4. Sites that use static discovery files: the old authorization-server document lists the old OAuth endpoints, so download the new ZIP from Diagnostics, upload it, remove the old `/.well-known/oauth-protected-resource/wp-json/md3-wp-mcp/` files, and click "Check again".
5. Reconnect every AI client with the new URL.

In the `md3digitalsolutions` repo, the same PR that syncs the renamed build also changes `md3-wp-mcp` to `md3-ai-mcp` in `scripts/test.sh` (lint path and `wp plugin activate`), `docker-compose.test.yml` (plugin mount), `CLAUDE.md`, `README.md` and `docs/2026-12-20-pr-tests.md`. Otherwise its PR check fails.

The CHANGELOG says this. The README has no upgrade section: Dariel removed it on 2026-12-26 and keeps the steps privately.

## Testing

- Existing tests move to the new names. New tests: the old endpoint and the old OAuth routes are not registered; the text domain loads from `md3-ai-mcp`; the abilities are registered as `md3-ai-mcp/*`; the discovery documents name the new endpoint; `activate()` on an install with existing settings, clients and keys keeps them.
- `bin/test.sh` with no `[ERROR]` lines; `git grep` finds the old name only where "Kept on purpose" and "Non-goals" allow.
- The built zip unpacks to `md3-ai-mcp/md3-ai-mcp.php` with the renamed translation files.
- Local site, then staging: Claude (claude.ai connector) and Muse connect, sign in on the consent screen, and run list, create a draft, update, upload link and trash. The Log tab shows each call, and Diagnostics passes.

## Left to the builder

The order of the edits, and how the translation files are regenerated (the `.pot` via `wp i18n make-pot` in the test container, then `msgmerge` and `msgfmt`).
