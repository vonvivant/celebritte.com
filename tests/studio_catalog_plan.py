"""Inventory check: distinguish planned slots, implemented pilots and approved releases."""
import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
plan = json.loads((root / 'studio/catalog-plan.json').read_text(encoding='utf-8'))
html = (root / 'studio/pilot.html').read_text(encoding='utf-8')
assert plan['schemaVersion'] == 1 and plan['target'] == 310
assert plan['milestones'] == [12, 40, 100, 210, 310]
families = plan['families']
assert len(families) == len({row[0] for row in families}) == 35
assert sum(row[1] for row in families) == plan['target']
assert all(0 <= len(ids) <= target for _, target, ids in families)
pilots = [(id_, family) for family, _, ids in families for id_ in ids]
assert len(pilots) == len({id_ for id_, _ in pilots}) == 12
rendered = re.findall(r"^ \['([^']+)','[^']+','([^']+)',", html, re.M)
assert sorted(rendered) == sorted(pilots)
assert plan['approved'] == []
print('OK: 35 families, 310 planned, 12 matching pilots, 298 pending, 0 approved')
