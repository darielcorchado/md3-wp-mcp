# Changelog

## Unreleased

- **Renamed to MD3 AI MCP** (`md3-ai-mcp`), so the name carries no trademarked term before the WordPress.org submission. The plugin folder, main file (`md3-ai-mcp.php`), text domain, MCP URL (`/wp-json/md3-ai-mcp/mcp`), OAuth routes (`/wp-json/md3-ai-mcp/v1/oauth/…`), tool names (`md3-ai-mcp/<tool>`) and settings page (`Settings → MD3 AI MCP`) all change. Settings, connections, OAuth keys and the log are kept. Every AI client has to reconnect with the new URL, and firewall exceptions for the old paths need updating: see "Upgrading from MD3 WP MCP" in the README. Never delete the old copy from the Plugins screen; its uninstall drops the tables. While MD3 AI MCP is active it refuses that deletion (from wp-admin or WP-CLI).

## 0.3.1 - 2026-11-21

- Development only, nothing changes for sites:
  - GitHub runs the tests on every pull request into `stage` and `master`.
  - The Git flow (feature branches, `stage`, releases, hotfixes) and the branch rules are documented in `docs/development.md`.
  - `bin/test.sh` now waits until PHP can connect to the database, so the first run after starting Docker no longer fails with `db_connect_fail`.

## 0.3.0 - 2026-11-18

- When the web server never passes `/.well-known/` to WordPress (as on GridPane), Diagnostics offers the two discovery documents as files to upload: a ZIP with the folder structure, or each file on its own, with instructions. The plugin never writes the files itself; the ZIP is built in memory, and the download is for administrators only.
- The discovery checks now judge each document by its content: a static file with the expected content passes whatever its headers, and one that is out of date (after the site address or Automatic registration changed) is reported with fresh files.
- New troubleshooting guide, `docs/troubleshooting.md`, for firewall and server blocks Diagnostics can't see (GridPane 7G rules 5 and 10, Cloudflare, Wordfence, ModSecurity, Sucuri), linked from the README and the Diagnostics section.
- Saving the Security tab with a different Automatic registration setting reminds you to download the discovery files again if you serve them from disk.

## 0.2.0 - 2026-11-18

- New tool `create-upload-link`: a one-time page where the user uploads an image from the browser, so the AI can use images attached in the chat. The link works once, expires after 10 minutes, belongs to the connection that made it, and is stored only as a hash.
- New tool `get-upload`: whether the link was used, and the uploaded image's ID and URL.
- New tool `list-media`: finds images in the media library by title, caption or file name, or those still without alt text (`missing_alt`).
- New tool `update-media`: changes the alt text, title, caption or description of an image in the media library. Changing the featured image of, or an image attached to, live content needs `content:publish`.
- `upload-media` now also refuses files whose image header doesn't decode as an image, and returns the image's title, file name, caption, description and date.
- New `uploads` table (database version 2), removed on uninstall.

## 0.1.0 - 2026-11-14

First release.

- A content-only MCP server at `/wp-json/md3-wp-mcp/mcp`, built on the official WordPress MCP adapter and the Abilities API.
- Fourteen tools: list, read, create and update content; publish, schedule, unpublish, trash and restore; terms; media upload and featured images; Rank Math SEO fields; Polylang languages and translation links (the last one only when Polylang is active).
- Its own OAuth 2.1 server (authorization code with PKCE `S256`, refresh token rotation, token revocation), with client registration by Client ID Metadata Documents or Dynamic Client Registration.
- Scopes `content:read`, `content:write`, `content:publish` and `content:delete`, chosen on a consent screen.
- A dedicated Editor "MCP user" that approves every connection and does the work, and an "Author for new content" setting that credits new content to someone else.
- Tokens work only on the MCP endpoint, are stored hashed, and are refused if the MCP user changes or gains administrator rights.
- Settings page with Content, Security, Connections, Log and Connect tabs, a diagnostics check for the web server, an audit log, rate limits and a "Rotate keys" action.
- Spanish (US) translation.
