#!/usr/bin/env python3
"""Inventory all tracked paths and literal work markers, without printing source contents."""
import argparse
import collections
import json
import os
from pathlib import Path
import re
import subprocess
import sys

MARKERS = re.compile(r"\b(?:TODO|FIXME|XXX|HACK)\b")


def inspect(root):
    raw = subprocess.check_output(["git", "-C", str(root), "ls-files", "--stage", "-z"])
    files = []
    findings = []
    seen = set()
    for record in raw.split(b"\0"):
        if not record:
            continue
        metadata, name = record.split(b"\t", 1)
        mode, _, stage = metadata.decode("ascii").split()
        name = os.fsdecode(name)
        relative = Path(name)
        if stage != "0" or name in seen or relative.is_absolute() or ".." in relative.parts:
            raise ValueError("Unmerged or invalid tracked path")
        seen.add(name)
        entry = {"path": name, "mode": mode, "kind": "other", "markers": 0}
        if mode in ("100644", "100755"):
            path = root / relative
            if path.is_symlink() or not path.is_file() or not path.resolve().is_relative_to(root):
                raise ValueError("Tracked regular file missing or unsafe")
            data = path.read_bytes()
            try:
                text = data.decode("utf-8") if b"\0" not in data else None
            except UnicodeDecodeError:
                text = None
            entry["kind"] = "binary" if text is None else "text"
            if text is not None:
                for line_no, line in enumerate(text.splitlines(), 1):
                    for marker in sorted(set(MARKERS.findall(line))):
                        findings.append({"path": name, "line": line_no, "marker": marker})
                        entry["markers"] += 1
        files.append(entry)
    counts = dict(collections.Counter(row["kind"] for row in files))
    return {"tracked": len(files), "kinds": counts, "markers": len(findings),
            "files": files, "findings": findings}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--root", type=Path, default=Path(__file__).resolve().parents[1])
    parser.add_argument("--list-files", action="store_true")
    args = parser.parse_args()
    try:
        result = inspect(args.root.resolve())
    except (OSError, ValueError, subprocess.CalledProcessError):
        print("Source inventory not confirmed", file=sys.stderr)
        return 1
    summary = {key: result[key] for key in ("tracked", "kinds", "markers")}
    print("SOURCE_INVENTORY " + json.dumps(summary, sort_keys=True))
    if args.list_files:
        for entry in result["files"]:
            print("TRACKED " + json.dumps(entry, sort_keys=True))
    for finding in result["findings"]:
        print("MARKER " + json.dumps(finding, sort_keys=True))
    return 0


if __name__ == "__main__":
    sys.exit(main())
