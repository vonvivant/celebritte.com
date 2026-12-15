"""Test the tracked-file inventory without touching a remote repository."""
import importlib.util
from pathlib import Path
import subprocess
import sys
import tempfile

SCRIPT = Path(__file__).resolve().parents[1] / "scripts" / "source-inventory.py"
spec = importlib.util.spec_from_file_location("source_inventory", SCRIPT)
assert spec is not None and spec.loader is not None
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp)
    subprocess.run(["git", "init", "-q", str(root)], check=True)
    (root / "source file.php").write_text("<?php\n// TODO TODO FIXME private sample\n// HACK\n", encoding="utf-8")
    (root / "guía.md").write_text("XXX\nTODOs and prefixTODO are not markers.\n", encoding="utf-8")
    (root / "binary.dat").write_bytes(b"TODO\0FIXME")
    (root / "nonutf8.dat").write_bytes(b"\xffTODO")
    (root / "link").symlink_to("source file.php")
    subprocess.run(["git", "-C", str(root), "add", "."], check=True)
    (root / "untracked.txt").write_text("TODO", encoding="utf-8")
    result = module.inspect(root)
    assert result["tracked"] == 5
    assert result["kinds"] == {"binary": 2, "text": 2, "other": 1}
    assert result["markers"] == 4
    assert {row["marker"] for row in result["findings"]} == {"TODO", "FIXME", "XXX", "HACK"}
    assert all(row["line"] in (1, 2, 3) for row in result["findings"])
    output = subprocess.check_output([sys.executable, str(SCRIPT), "--root", str(root), "--list-files"], text=True)
    assert output.count("TRACKED ") == 5 and output.count("MARKER ") == 4
    assert "private sample" not in output and "untracked.txt" not in output
    (root / "source file.php").unlink()
    failed = subprocess.run([sys.executable, str(SCRIPT), "--root", str(root)], capture_output=True, text=True)
    assert failed.returncode == 1 and "not confirmed" in failed.stderr
print("Source inventory fixture passed: tracked paths, markers, Unicode, binary, symlink, redaction and missing file")
