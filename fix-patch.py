#!/usr/bin/env python3
"""Rewrite every unified-diff hunk header with the correct line counts."""
import re
import sys

HUNK_RE = re.compile(r'^@@ -(\d+)(?:,\d+)? \+(\d+)(?:,\d+)? @@(.*)$')

def fix_patch(path: str) -> None:
    with open(path) as f:
        lines = f.readlines()

    out, i, n = [], 0, len(lines)

    while i < n:
        line = lines[i]
        m = HUNK_RE.match(line)
        if not m:
            out.append(line)
            i += 1
            continue

        old_start, new_start, suffix = m.group(1), m.group(2), m.group(3)
        old_count = new_count = 0
        body = []
        i += 1

        while i < n:
            l = lines[i]

            # Next hunk / next file / diff metadata?
            if (l.startswith('@@') or l.startswith('diff ')
                    or l.startswith('index ')):
                break
            if (l.startswith('--- ') and i + 1 < n
                    and lines[i + 1].startswith('+++ ')):
                break

            # Truly empty line → treat as context
            if not l.strip():
                body.append(l)
                old_count += 1
                new_count += 1
                i += 1
                continue

            # Not a valid hunk line → end of this hunk
            if l[0] not in ' +-\\':
                break

            body.append(l)
            if l[0] == ' ':
                old_count += 1
                new_count += 1
            elif l[0] == '-':
                old_count += 1
            elif l[0] == '+':
                new_count += 1
            # '\\' (no-newline marker) — count neither

            i += 1

        out.append(f'@@ -{old_start},{old_count} +{new_start},{new_count} @@{suffix}\n')
        out.extend(body)

    with open(path, 'w') as f:
        f.writelines(out)
    print(f'Fixed: {path}')

if __name__ == '__main__':
    if len(sys.argv) != 2:
        print('Usage: fix-patch.py <patch-file>')
        sys.exit(1)
    fix_patch(sys.argv[1])