#!/usr/bin/env bash
# Pre-commit guard: blocks committing secrets, keys, dumps and runtime data.
# Install once from the repo root:
#   ln -sf ../../scripts/check-no-secrets.sh .git/hooks/pre-commit
set -euo pipefail

# Files that must never be committed, even if force-added (git add -f).
BLOCKED_PATTERNS='(^|/)\.env$|(^|/)\.env\.(?!example$|local\.example$)|\.(pem|key|p12|pfx|jks|keystore|sql|dump|gpg|pass|sqlite|tfstate)$|(^|/)id_(rsa|ed25519)|(^|/)auth\.json$|(^|/)\.npmrc$|(^|/)\.netrc$|(^|/)secrets/|(^|/)credentials\.json$|(^|/)service-account.*\.json$|(^|/)backups/'

files=$(git diff --cached --name-only --diff-filter=ACM)
blocked=$(printf '%s\n' "$files" | grep -P "$BLOCKED_PATTERNS" || true)

# Also scan staged content for common secret formats.
secret_hits=$(git diff --cached -U0 -- . ':(exclude)scripts/check-no-secrets.sh' | grep -E '^\+' | grep -E 'AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----|sk_live_|pk_live_' || true)

if [ -n "$blocked" ] || [ -n "$secret_hits" ]; then
  echo "❌ Commit blocked: sensitive files or secrets detected."
  [ -n "$blocked" ] && printf 'Files:\n%s\n' "$blocked"
  [ -n "$secret_hits" ] && echo "Secret-like content found in staged changes."
  echo "Remove them with: git rm --cached <file>  (the file stays on your disk)"
  exit 1
fi
echo "✅ No sensitive files detected."
