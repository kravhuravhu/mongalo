#!/bin/bash
# save as apply-per-file.sh
PATCH="${1:?usage: apply-per-file.sh <patch>}"
TMP=$(mktemp -d)
csplit -s -z -f "$TMP/chunk-" "$PATCH" '/^diff --git /' '{*}'

for chunk in "$TMP"/chunk-*; do
    file=$(grep -m1 '^+++ ' "$chunk" | sed -E 's|^\+\+\+ [ab]/||')
    printf '%-60s ' "$file"

    if err=$(git apply --check --recount "$chunk" 2>&1); then
        git apply --recount "$chunk" && echo "✅ applied"
    else
        echo "❌ $(echo "$err" | head -1)"
        cp "$chunk" "./FAILED-$(basename "$file" | tr '/' '_').patch"
    fi
done

echo
echo "Failed chunks saved as ./FAILED-*.patch"
echo "Temp dir: $TMP (delete when done)"