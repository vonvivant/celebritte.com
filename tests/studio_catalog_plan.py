"""Inventory and brief consistency; never equate a concept with a rendered design."""
import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
plan = json.loads((root / 'studio/catalog-plan.json').read_text(encoding='utf-8'))
html = (root / 'studio/pilot.html').read_text(encoding='utf-8')
assert plan['schemaVersion'] == 2 and plan['target'] == 50
assert plan['milestones'] == [12, 25, 40, 50]
families = plan['families']
assert len(families) == len({row[0] for row in families})
assert sum(row[1] for row in families) == plan['target']
concepts = plan['concepts']
assert len(concepts) == len({c['id'] for c in concepts}) == 50
for field in ('name', 'concept', 'composition', 'art', 'motion'):
    assert all(c[field].strip() for c in concepts)
    assert len({c[field] for c in concepts}) == 50, field
assert all(c['status'] in ('planned', 'pilot') for c in concepts)
for family, target, ids in families:
    members = [c for c in concepts if c['family'] == family]
    assert len(members) == target
    assert sorted(ids) == sorted(c['id'] for c in members if c['status'] == 'pilot')
pilots = [(id_, family) for family, _, ids in families for id_ in ids]
assert len(pilots) == len({id_ for id_, _ in pilots}) == 22
rendered = re.findall(r"^ \['([^']+)','[^']+','([^']+)',", html, re.M)
assert sorted(rendered) == sorted(pilots)
assert sum(c['status'] == 'planned' for c in concepts) == 28
assert plan['approved'] == []
print('OK: 50 distinct briefs, 22 matching pilots, 28 planned, 0 approved')

# Current documentation must match inventory rather than historical quotas.
doc = (root / 'docs/06-editor-catalogo.md').read_text(encoding='utf-8')
section = doc.split('## Catálogo obligatorio al lanzamiento: 50 diseños base', 1)[1].split('## Definition of done', 1)[0]
rows = re.findall(r'^\| ([^|]+?) \| (\d+) \|$', section, re.M)
assert [(name, int(count)) for name, count in rows] == [(row[0], row[1]) for row in families]
assert '12/25/40/50' in section
assert '12/40/100/210/50' not in section
print('OK: documentation quotas and milestones')

# Preset controls are independent of the base inventory; static wiring only.
assert "density:'intermediate',motion:'on'" in html
for level in ('minimal', 'intermediate', 'advanced'):
    assert 'density-' + level in html
assert 'Nivel de detalle' in html and 'prefers-reduced-motion:reduce' in html
assert 'motion-off' in html and 'detailLayer(state.style)' in html
print('OK: preset wiring present; browser behavior not established')

# Each pilot composition must have a distinct fixed vector profile and entry keyframe.
profiles = json.loads(re.search(r'const artProfiles=Object.freeze\((\{[^\n]+\})\);', html).group(1))
assert len(profiles) == 22
assert len({p['path'] for p in profiles.values()}) == 22
assert len({p['name'] for p in profiles.values()}) == 22
for style, profile in profiles.items():
    assert '@keyframes motif-' + profile['name'] in html
    assert '.motion-on.density-advanced.' + style + ' .theme-motif' in html
print('OK: 22 distinct thematic vector and motion definitions (static only)')

# Scroll enhancement and card opening preserve readable content without observation.
assert "scrollEffects:'on'" in html and 'Transiciones de secciones' in html
for token in ('sectionObserver.disconnect()', 'observer.unobserve(entry.target)', 'watchSections(sections)', 'just-opened', '@keyframes thematic-arrival'):
    assert token in html, token
for style in profiles:
    assert '.page.' + style + '{--arrival-x:' in html
print('OK: thematic scroll and observer lifecycle definitions (static only)')
