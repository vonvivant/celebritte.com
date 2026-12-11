"""Single inventory for browser regressions; the catalog contract test checks actual renderer coverage."""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PLAN = json.loads((ROOT / 'studio/catalog-plan.json').read_text(encoding='utf-8'))
HTML = (ROOT / 'studio/pilot.html').read_text(encoding='utf-8')
PILOT_IDS = {item['id'] for item in PLAN['concepts'] if item['status'] == 'pilot'}
STYLES = dict(re.findall(r"^ \['([^']+)','[^']+','[^']+','([^']+)',", HTML, re.M))
assert set(STYLES) == PILOT_IDS and len(set(STYLES.values())) == len(PILOT_IDS)
PILOT_COUNT = len(PILOT_IDS)
PLATE_PILOTS = {key: value for key, value in STYLES.items() if value != 'botanical'}
PLATE_COUNT = len(PLATE_PILOTS)
