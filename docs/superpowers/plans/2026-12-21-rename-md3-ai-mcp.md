# Rename to MD3 AI MCP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give the plugin the public identity "MD3 AI MCP" / `md3-ai-mcp` (name, file, folder, text domain, endpoint, routes, abilities, admin page, build, docs) while existing installs keep their data.

**Architecture:** A rename of string identifiers only. Public identifiers move to `md3-ai-mcp`; internal storage names (`md3_wp_mcp_*` options, `md3_mcp_*` tables and transients, `MD3_WP_MCP_*` constants, `md3_wp_mcp_*` functions, the `MD3\WPMCP` namespace) stay, so no migration code is needed. No alias for the old endpoint.

**Tech Stack:** PHP 8.2, WordPress 6.9+ Abilities API, wordpress/mcp-adapter, league/oauth2-server, PHPUnit via `bin/test.sh` (Docker), gettext (`wp i18n make-pot` in the test container, `msgmerge`/`msgfmt` on the host).

**Spec:** `docs/superpowers/specs/2026-12-21-rename-md3-ai-mcp-design.md` (ticket MD3-56)

## Global Constraints

- New name `MD3 AI MCP`; slug, text domain, folder and main file `md3-ai-mcp` / `md3-ai-mcp.php`.
- MCP endpoint `/wp-json/md3-ai-mcp/mcp`; REST namespace `md3-ai-mcp/v1`; abilities `md3-ai-mcp/<tool>`, category `md3-ai-mcp`.
- Unchanged: options `md3_wp_mcp_*`, tables `{prefix}md3_mcp_*`, transients `md3_mcp_*`, cron hook, filters (`md3_wp_mcp_client_ip`, `md3_wp_mcp_redirect_schemes`, `md3_mcp_trash_enabled`), constants `MD3_WP_MCP_*`, functions `md3_wp_mcp_*`, namespace `MD3\WPMCP`, upload path `/md3-mcp/upload/<token>`, `Diagnostics::GUIDE_URL` (GitHub repo name unchanged), past CHANGELOG entries, `docs/superpowers/` history.
- No alias for `/md3-wp-mcp/mcp` or `md3-wp-mcp/v1`.
- **Git (CLAUDE.md overrides the skill):** no commit at the end of a task. Everything goes in one commit `MD3-56 Rename the plugin to MD3 AI MCP`, made only after Dariel approves it.

## Review Focus

1. A client still calling the old endpoint `/md3-wp-mcp/mcp` with a valid token: expect `404 rest_no_route` and no authenticated user (Task 1 test `test_old_endpoint_is_not_served_even_with_a_valid_token`).
2. A token minted for the old audience `…/md3-wp-mcp/mcp`: refused on the new endpoint (Task 1 test `test_token_for_the_old_endpoint_is_refused`).
3. Spanish strings whose source text contains the name: still translated after the msgid change, no fuzzy or untranslated entries (Task 2 test `test_renamed_strings_are_translated` and the `msgfmt --statistics` step).
4. Reactivation on an existing install: settings, clients and OAuth keys survive (Task 3).
5. The build: unpacks to `md3-ai-mcp/` with the main file and translations, and nothing named `md3-wp-mcp` inside (Task 4 verification).

---

### Task 1: Public identifiers in code (endpoint, routes, abilities, admin page, names)

**Files:**
- Create: `tests/integration/test-rename.php`
- Modify: `includes/abilities/class-ability.php:16-17,23`, `includes/abilities/class-registry.php:44` (comment), `includes/mcp/class-server.php:19-20,48`, `includes/oauth/class-oauth.php:12,18`, `includes/oauth/class-discovery.php:29`, `includes/oauth/class-registration.php:24`, `includes/oauth/class-token-endpoint.php:27,51` (comments), `includes/oauth/class-authorize.php:453`, `includes/oauth/class-bearer-guard.php:226`, `includes/oauth/class-keys.php:44,102,160`, `includes/admin/class-settings-page.php:12,16,38-39,210`, `includes/admin/class-discovery-files.php:17`, `includes/admin/class-diagnostics.php:24`, `includes/uploads/class-upload-page.php:366`
- Modify (tests to the new names): `tests/helpers/class-test-case.php:91,114,188,198`, `tests/integration/test-bearer-guard.php`, `tests/integration/test-admin.php` (all but line 581, `GUIDE_URL`), `tests/integration/test-discovery-files.php`, `tests/integration/test-mcp-server.php`, `tests/integration/test-media-translation-abilities.php`, `tests/integration/test-oauth-core.php`, `tests/integration/test-oauth-endpoints.php`, `tests/integration/test-update-media.php`

**Interfaces:**
- Produces: `Ability::PREFIX = 'md3-ai-mcp/'`, `Ability::CATEGORY = 'md3-ai-mcp'`, `Mcp\Server::ID = 'md3-ai-mcp'`, `Mcp\Server::NAMESPACE = 'md3-ai-mcp'`, `OAuth::REST_NAMESPACE = 'md3-ai-mcp/v1'`, `OAuth::resource_url()` → `rest_url( 'md3-ai-mcp/mcp' )`, `Settings_Page::SLUG = 'md3-ai-mcp'`, `Discovery_Files::ZIP_NAME = 'md3-ai-mcp-discovery-files.zip'`, `Diagnostics::CONTACT_URL = 'https://www.md3digitalsolutions.com/contact/?utm_source=md3-ai-mcp'`, display name `'MD3 AI MCP'` (server name, `resource_name`, menu and page titles, redirect reasons, log and exception prefixes).

- [ ] **Step 1: Write the failing tests in `tests/integration/test-rename.php`** (class `Test_Rename extends Test_Case`)

```php
public function test_new_routes_are_registered_and_old_ones_are_not() {
	$routes = rest_get_server()->get_routes();
	$this->assertArrayHasKey( '/md3-ai-mcp/mcp', $routes );
	$this->assertArrayHasKey( '/md3-ai-mcp/v1/oauth/token', $routes );
	$this->assertArrayHasKey( '/md3-ai-mcp/v1/oauth/register', $routes );
	foreach ( array_keys( $routes ) as $route ) {
		$this->assertStringNotContainsString( 'md3-wp-mcp', $route );
	}
}

public function test_abilities_use_the_new_prefix() {
	$names = array_keys( wp_get_abilities() );
	$this->assertContains( 'md3-ai-mcp/create-content', $names );
	$this->assertEmpty( array_filter( $names, fn ( $n ) => str_starts_with( $n, 'md3-wp-mcp/' ) ) );
	$this->assertSame( 'md3-ai-mcp', wp_get_ability( 'md3-ai-mcp/create-content' )->get_category() );
}

public function test_discovery_names_the_new_endpoint() {
	$meta = Discovery::protected_resource_metadata();
	$this->assertSame( 'MD3 AI MCP', $meta['resource_name'] );
	$this->assertStringEndsWith( '/md3-ai-mcp/mcp', untrailingslashit( $meta['resource'] ) );
	$this->assertSame( home_url( '/.well-known/oauth-protected-resource/wp-json/md3-ai-mcp/mcp' ), Discovery::protected_resource_url() );
}

public function test_admin_page_slug_and_zip_name() {
	$this->assertSame( 'md3-ai-mcp', Settings_Page::SLUG );
	$this->assertSame( 'md3-ai-mcp-discovery-files.zip', Discovery_Files::ZIP_NAME );
	$this->assertSame( 'https://www.md3digitalsolutions.com/contact/?utm_source=md3-ai-mcp', Diagnostics::CONTACT_URL );
}

public function test_old_endpoint_is_not_served_even_with_a_valid_token() {
	// Valid token for the new endpoint, sent to the old route.
	// Use issue_token() and mcp_call( 'tools/list', [], '/md3-wp-mcp/mcp' ).
	// Expect status 404, code 'rest_no_route', and get_current_user_id() === 0.
}

public function test_token_for_the_old_endpoint_is_refused() {
	// Mint a token whose aud is rest_url( 'md3-wp-mcp/mcp' ) the way test-bearer-guard.php's mint() does,
	// call the new endpoint: expect 401 with the same invalid-token response as the existing 'wrong audience' case.
}
```

The last two bodies follow the existing patterns in `tests/integration/test-bearer-guard.php` (`mint()`, `assert_invalid_token()`); reuse those helpers by moving them to `Test_Case` if they are private to that class.

- [ ] **Step 2: Run them to see them fail**

Run: `bin/test.sh --filter Test_Rename`
Expected: FAIL. The new routes and abilities are missing, and the names are wrong.

- [ ] **Step 3: Change the identifiers listed under Interfaces, plus the comments and messages listed under Files.** Text-domain arguments (`'md3-wp-mcp' )`) are left for Task 2.

- [ ] **Step 4: Move the existing tests to the new names**

Replace the route, ability and name strings in the test files listed under Files. Keep `test-admin.php`'s `GUIDE_URL` assertion as it is.

- [ ] **Step 5: Run the whole suite**

Run: `bin/test.sh`
Expected: OK, no `[ERROR]` lines.

- [ ] **Step 6: Checkpoint (no commit)**

Run: `git grep -n "md3-wp-mcp/\|'md3-wp-mcp'\s*;\|MD3 WP MCP" -- includes tests`
Expected: only the text-domain arguments and the translatable strings that contain "MD3 WP MCP", which Task 2 handles.

---

### Task 2: Main file, text domain and translations

**Files:**
- Rename: `md3-wp-mcp.php` → `md3-ai-mcp.php` (`git mv`); `languages/md3-wp-mcp.pot` → `languages/md3-ai-mcp.pot`; `languages/md3-wp-mcp-es_ES.po` → `languages/md3-ai-mcp-es_ES.po`; `languages/md3-wp-mcp-es_ES.mo` → `languages/md3-ai-mcp-es_ES.mo`
- Modify: every `'md3-wp-mcp'` text-domain argument under `includes/` and in the main file; the header (`Plugin Name: MD3 AI MCP`, `Text Domain: md3-ai-mcp`); the translatable strings that say "MD3 WP MCP" (the requirements notice and the others `git grep` finds)
- Modify: `tests/bootstrap.php:22`, `tests/integration/test-activation.php:38-61` (copy and require `md3-ai-mcp.php`), `tests/integration/test-admin.php:640` (`WP_UNINSTALL_PLUGIN` = `'md3-ai-mcp/md3-ai-mcp.php'`), `tests/integration/test-i18n.php` (domain `md3-ai-mcp`, file `md3-ai-mcp-es_ES.mo`)

**Interfaces:**
- Consumes: Task 1's names.
- Produces: text domain `md3-ai-mcp`; `MD3_WP_MCP_FILE` still points at the main file (now `md3-ai-mcp.php`).

- [ ] **Step 1: Write the failing tests** (add to `tests/integration/test-i18n.php`, after switching its existing tests to `md3-ai-mcp`)

```php
public function test_header_declares_the_new_name_and_text_domain() {
	$data = get_file_data( MD3_WP_MCP_FILE, [ 'name' => 'Plugin Name', 'domain' => 'Text Domain' ] );
	$this->assertSame( 'MD3 AI MCP', $data['name'] );
	$this->assertSame( 'md3-ai-mcp', $data['domain'] );
	$this->assertSame( 'md3-ai-mcp.php', basename( MD3_WP_MCP_FILE ) );
}

public function test_renamed_strings_are_translated() {
	unload_textdomain( 'md3-ai-mcp', true );
	switch_to_locale( 'es_ES' );
	$this->assertTrue( load_textdomain( 'md3-ai-mcp', MD3_WP_MCP_DIR . 'languages/md3-ai-mcp-es_ES.mo' ) );
	$notice = 'MD3 AI MCP requires PHP 8.2 or newer and WordPress 6.9 or newer (the Abilities API), or the plugin\'s vendor folder is missing: install the release build. The plugin is inactive until the requirements are met.';
	$this->assertNotSame( $notice, __( $notice, 'md3-ai-mcp' ) );
	$this->assertStringContainsString( 'MD3 AI MCP', __( $notice, 'md3-ai-mcp' ) );
}
```

- [ ] **Step 2: Run them to see them fail**

Run: `bin/test.sh --filter Test_I18n`
Expected: FAIL. The file, header and `.mo` don't exist yet under the new names.

- [ ] **Step 3: Rename the files and replace the text domain**

`git mv` the four files. Replace `'md3-wp-mcp'` text-domain arguments, the header and "MD3 WP MCP" in translatable strings. Update `load_plugin_textdomain( 'md3-ai-mcp', … )` and the test files listed above.

- [ ] **Step 4: Regenerate the translations**

```bash
docker compose -f docker-compose.test.yml run --rm php wp i18n make-pot . languages/md3-ai-mcp.pot --exclude=vendor,tests --allow-root
msgmerge --update --no-fuzzy-matching languages/md3-ai-mcp-es_ES.po languages/md3-ai-mcp.pot
```

In the `.po`: set `"X-Domain: md3-ai-mcp"` if present. Translate each new msgid; for strings whose only change is the name, the old Spanish text with "MD3 AI MCP" in place of "MD3 WP MCP". Remove any obsolete `#~` entries. Then:

```bash
msgfmt --check --statistics -o languages/md3-ai-mcp-es_ES.mo languages/md3-ai-mcp-es_ES.po
```

Expected: `N translated messages.`, with no fuzzy or untranslated count.

- [ ] **Step 5: Run the whole suite**

Run: `bin/test.sh`
Expected: OK, no `[ERROR]` lines.

---

### Task 3: Existing installs keep their data

**Files:**
- Modify: `tests/integration/test-activation.php`

**Interfaces:**
- Consumes: `Plugin::activate()`, `Test_Case::issue_token()`, `Keys` (the stored key options `md3_wp_mcp_private_key`, `md3_wp_mcp_encryption_key`).

- [ ] **Step 1: Write the test `test_reactivation_keeps_settings_clients_and_keys`**

Set `md3_wp_mcp_security` and `md3_wp_mcp_default_author` to non-default values and register a client (via `issue_token()`). Read the two key options. Call `Plugin::deactivate()` then `Plugin::activate()`. Assert that both settings, the client row in `Schema::table( 'clients' )` and both key options are identical, and that the token issued before still lists tools on `/md3-ai-mcp/mcp` (same keys).

- [ ] **Step 2: Run it**

Run: `bin/test.sh --filter test_reactivation_keeps_settings_clients_and_keys`
Expected: PASS without code changes. This pins the upgrade guarantee. If it fails, stop and report: the spec assumes no migration is needed.

---

### Task 4: Build, scripts and tooling

**Files:**
- Modify: `bin/build-zip.sh` (main file, stage dir `md3-ai-mcp`, zip `md3-ai-mcp-${VERSION}.zip`, messages), `bin/sync-to-site.sh` (target `wp-content/plugins/md3-ai-mcp/`, main file; print a reminder when `wp-content/plugins/md3-wp-mcp/` still exists: "Remove wp-content/plugins/md3-wp-mcp/ through the site repo; never Delete it in wp-admin, uninstall.php drops the tables."), `composer.json` (`"name": "md3/md3-ai-mcp"`, then `composer update --lock`), `.claude/skills/sync-claude-md/SKILL.md` and `check.sh` (main file name and description)
- Delete: the stale `md3-wp-mcp-0.3.1.zip` in the repo root (untracked, ignored)

- [ ] **Step 1: Make the changes listed above**

- [ ] **Step 2: Verify the build**

Run: `bin/build-zip.sh && unzip -l md3-ai-mcp-0.3.1.zip | grep -E "md3-ai-mcp/(md3-ai-mcp.php|languages/)" && unzip -l md3-ai-mcp-0.3.1.zip | grep -c md3-wp-mcp`
Expected: lists `md3-ai-mcp/md3-ai-mcp.php` and the three `languages/md3-ai-mcp*` files, then `0`.

- [ ] **Step 3: Verify the claude-md check**

Run: `.claude/skills/sync-claude-md/check.sh`
Expected: reports no drift other than the docs Task 5 updates.

---

### Task 5: Docs and CHANGELOG

**Files:**
- Modify: `README.md` (name, URLs, connect commands such as `claude mcp add --transport http md3 <site>/wp-json/md3-ai-mcp/mcp`, plus an "Upgrading from MD3 WP MCP" section with the four upgrade steps from the spec), `CLAUDE.md`, `docs/design.md`, `docs/development.md`, `docs/troubleshooting.md`, `docs/implementation-plan.md` (current-state references only), `CHANGELOG.md` (under `## Unreleased`: "Changed: renamed to MD3 AI MCP (`md3-ai-mcp`). The MCP endpoint is now `/wp-json/md3-ai-mcp/mcp`; reconnect every client. See Upgrading in the README.")

- [ ] **Step 1: Update the docs**

- [ ] **Step 2: Run the `sync-claude-md` skill**, and fix what it reports.

- [ ] **Step 3: Check that the old name is gone**

Run: `git grep -n "md3-wp-mcp\|MD3 WP MCP" -- . ':!docs/superpowers' ':!CHANGELOG.md'`
Expected: only `Diagnostics::GUIDE_URL` and its test (`github.com/darielcorchado/md3-wp-mcp`), the README and CLAUDE.md upgrade notes naming the old folder, and `sync-to-site.sh`'s old-folder reminder. In `CHANGELOG.md`, the old name appears only in released entries and the rename line.

- [ ] **Step 4: Run the whole suite**

Run: `bin/test.sh`
Expected: OK, no `[ERROR]` lines.

---

### Task 6: Local site, Claude and Muse (with Dariel)

- [ ] **Step 1:** Run `bin/sync-to-site.sh <md3digitalsolutions repo>`. Remove the old `wp-content/plugins/md3-wp-mcp/` from that working copy (not through wp-admin), open wp-admin at http://localhost:8080, and activate "MD3 AI MCP". Check that the settings, connections and log are still there.
- [ ] **Step 2:** Run Diagnostics on the local site, and check that `/wp-json/md3-wp-mcp/mcp` returns 404.
- [ ] **Step 3:** Claude Code: `claude mcp add --transport http md3-local http://localhost:8080/wp-json/md3-ai-mcp/mcp`, then `/mcp`. Approve on the consent screen, then list content, create a draft, update it, create an upload link and trash the draft. The Log tab shows each call.
- [ ] **Step 4:** Dariel runs the same calls from claude.ai and Muse. If they can't reach localhost, this happens on staging after the approved commit is deployed there.
- [ ] **Step 5:** Clean up: trash the test drafts, remove the `md3-local` MCP entry, and revoke the test connections in the Connections tab.
- [ ] **Step 6:** Run `/code-review` and `/security-review` on the branch, fix what they confirm (with tests), then show Dariel the changes and the commit message `MD3-56 Rename the plugin to MD3 AI MCP`, and stop.
