"""Verify catalog and pilot wiring; does not assert fonts have been installed."""
import json
import re
from pathlib import Path
root=Path(__file__).resolve().parents[1]
catalog=json.loads((root/"studio/fonts/catalog.json").read_text(encoding="utf-8"))
html=(root/"studio/pilot.html").read_text(encoding="utf-8")
entries=catalog["entries"]
ids=[e["id"] for e in entries]
assert len(ids)==len(set(ids))==2192
assert sum(e["package"].startswith("@fontsource/") for e in entries)==2183
assert all(e["package"] in ("@fontsource/"+e["id"],"@fontsource-variable/"+e["id"]) and re.fullmatch(r"\d+\.\d+\.\d+",e["version"]) for e in entries)
assert json.loads(re.search(r"const fontCatalog=(\[.*?\]);",html).group(1))==ids
assert "const installedFonts=/*FONT_INSTALL_MANIFEST*/{};" in html
assert "Buscar familia tipográfica" in html
assert "applyTypography(p)" in html
print("OK: 2192 pinned font IDs, selector, fallback and typography wiring; install/browser not tested")
