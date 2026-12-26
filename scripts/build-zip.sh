#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
DIST_DIR="${PLUGIN_DIR}/dist"
OUT_ZIP="${DIST_DIR}/conversill-comments.zip"

mkdir -p "${DIST_DIR}"
rm -f "${OUT_ZIP}"

python3 - "${PLUGIN_DIR}" "${OUT_ZIP}" <<'PY'
import os
import sys
import zipfile

plugin_dir = os.path.abspath(sys.argv[1])
out_zip = os.path.abspath(sys.argv[2])

excluded_top = {".git", ".github", "dist", "scripts", "README.md", ".gitignore"}
excluded_names = {".DS_Store"}

with zipfile.ZipFile(out_zip, "w", compression=zipfile.ZIP_DEFLATED) as zf:
    for root, dirs, files in os.walk(plugin_dir):
        rel_root = os.path.relpath(root, plugin_dir)
        if rel_root == ".":
            dirs[:] = sorted(d for d in dirs if d not in excluded_top)
        else:
            dirs[:] = sorted(d for d in dirs if d != ".git")

        for filename in sorted(files):
            if filename in excluded_names:
                continue
            if rel_root == "." and filename in excluded_top:
                continue
            full_path = os.path.join(root, filename)
            rel_path = os.path.relpath(full_path, plugin_dir)
            arcname = os.path.join("conversill-comments", rel_path)
            zf.write(full_path, arcname)

print(f"Created {out_zip}")
PY
