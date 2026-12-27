#!/usr/bin/env bash
# Copies a production build of the plugin into a site repo's wp-content/plugins.
# Usage: bin/sync-to-site.sh <site-repo>
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

SITE_REPO="${1:-}"
if [ -z "$SITE_REPO" ]; then
	echo "Usage: bin/sync-to-site.sh <site-repo>" >&2
	exit 1
fi
if [ ! -d "${SITE_REPO}/wp-content/plugins" ]; then
	echo "${SITE_REPO}/wp-content/plugins does not exist" >&2
	exit 1
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

"${REPO_ROOT}/bin/build-zip.sh" --stage-only "$TMP"

TARGET="${SITE_REPO}/wp-content/plugins/md3-ai-mcp/"
rsync -a --delete "$TMP/md3-ai-mcp/" "$TARGET"

VERSION=$(grep -m1 "Version:" "${REPO_ROOT}/md3-ai-mcp.php" | sed 's/.*Version: *//' | tr -d '[:space:]')
echo "Synced md3-ai-mcp ${VERSION} to ${TARGET}"

# The plugin was md3-wp-mcp before MD3-56. Two copies must never be active.
if [ -d "${SITE_REPO}/wp-content/plugins/md3-wp-mcp" ]; then
	echo "Remove wp-content/plugins/md3-wp-mcp/ through the site repo; never Delete it in wp-admin, uninstall.php drops the tables." >&2
fi
