#!/usr/bin/env python3
"""Offline operator export of previously authorized lab artwork. Never a web handler."""
import argparse
import io
import json
import os
from pathlib import Path
import re
import stat
import tempfile

MARKER = '__CELEBRITTE_ARTWORK_PAYLOAD__'
FORMATS = {'portrait': (540, 960, 2), 'square': (540, 540, 2),
           'postcard': (100 * 96 / 25.4, 150 * 96 / 25.4, 3.125),
           'print-landscape': (90 * 96 / 25.4, 50 * 96 / 25.4, 3.125),
           'print-portrait': (50 * 96 / 25.4, 90 * 96 / 25.4, 3.125)}
PHYSICAL = {'postcard': ('postcard', 100, 150), 'print-landscape': ('landscape', 90, 50),
            'print-portrait': ('portrait', 50, 90)}
URL = re.compile(r'https://celebritte\.com/[a-z0-9][a-z0-9-]{1,28}[a-z0-9]/[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\Z')
MAX_INPUT = 4 * 1024 * 1024
MAX_OUTPUT = 32 * 1024 * 1024


def read_text(path, limit):
    if not stat.S_ISREG(path.stat().st_mode):
        raise ValueError('Expected a regular file')
    with path.open('rb') as stream:
        data = stream.read(limit + 1)
    if len(data) > limit:
        raise ValueError('Input exceeds budget')
    return data.decode('utf-8')


def unique_object(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise ValueError('Duplicate JSON key')
        result[key] = value
    return result


def extract_payload(shell, source, preset, private_guest=False):
    if preset not in FORMATS or shell.count(MARKER) != 1:
        raise ValueError('Unknown preset or shell mismatch')
    prefix, suffix = shell.split(MARKER)
    if not prefix or not suffix or not source.startswith(prefix) or not source.endswith(suffix):
        raise ValueError('Input must match the trusted artwork shell exactly')
    raw = source[len(prefix):len(source) - len(suffix)]
    if len(raw.encode('utf-8')) > 3 * 1024 * 1024:
        raise ValueError('Payload exceeds budget')
    payload = json.loads(raw, object_pairs_hook=unique_object)
    if private_guest and preset in PHYSICAL:
        raise ValueError('Private digital preset required')
    keys = {'project', 'url', 'locale'} | ({'print'} if preset in PHYSICAL else set())
    if private_guest:
        keys |= {'guest', 'digital'}
        if not isinstance(payload, dict) or payload.get('guest') is not True or payload.get('digital') != preset:
            raise ValueError('Private guest projection required')
    if isinstance(payload, dict) and preset not in PHYSICAL and 'digital' in payload:
        keys.add('digital')
        if payload['digital'] != preset:
            raise ValueError('Digital sheet does not match requested preset')
    if (not isinstance(payload, dict) or set(payload) != keys
            or not isinstance(payload['project'], dict) or not isinstance(payload['url'], str)
            or payload['locale'] not in ('es', 'en', 'pt')):
        raise ValueError('Invalid artwork projection or preset')
    if private_guest:
        if not re.fullmatch(r'/guest-view-lab/[0-9a-f]{32}/[0-9a-f]{32}', payload['url']):
            raise ValueError('Invalid private return path')
        destination = 'https://celebritte.com' + payload['url']
    else:
        if not URL.fullmatch(payload['url']) or '--' in payload['url']:
            raise ValueError('Invalid public URL')
        destination = payload['url']
    if preset in PHYSICAL:
        pr = payload['print']
        if not isinstance(pr, dict) or set(pr) != {'format', 'qr'} or pr['format'] != PHYSICAL[preset][0]:
            raise ValueError('Physical sheet requires the matching authorized QR projection')
    else:
        payload['digital'] = preset
    # Reconstruct from release code; never execute HTML/scripts supplied by the input file.
    encoded = json.dumps(payload, ensure_ascii=True, allow_nan=False).replace('<', '\\u003c').replace('>', '\\u003e').replace('&', '\\u0026')
    return shell.replace(MARKER, encoded), destination


def export_css(preset):
    # Fixed, bounded page. Background ornaments may bleed inside the card, foreground may not.
    if preset in PHYSICAL:
        name, w, h = PHYSICAL[preset]
        return f'''html,body.artwork-body{{margin:0!important;padding:0!important;width:{w}mm;height:{h}mm;background:white}}
body.print-postcard .artwork-main{{margin:0!important;padding:0!important;width:{w}mm!important;height:{h}mm}}
body.print-postcard .artwork-main .canvas{{width:{w}mm!important}}
.artwork-main #notice,.artwork-main #print-fit,.artwork-main #print-action,.artwork-main #status{{display:none!important}}
@page artwork-{name}{{size:{w}mm {h}mm;margin:0}}'''
    w, h, _ = FORMATS[preset]
    return f'''html,body.artwork-body{{margin:0!important;padding:0!important;width:{w}px;height:{h}px}}
body.digital-artwork .artwork-main,body.digital-artwork .artwork-main .canvas{{width:{w}px!important;max-width:none!important;margin:0!important;padding:0!important}}
body.digital-artwork .artwork-main #preview{{width:{w}px;height:{h}px}}
.artwork-main #notice,.artwork-main #print-fit,.artwork-main #print-action,.artwork-main #status{{display:none!important}}
@page{{size:{w}px {h}px;margin:0}}'''


FIT = '''(preset) => {
 const main=document.querySelector('.artwork-main'), page=document.querySelector('#preview'),
 card=page?.querySelector('.invite-card'), notice=document.querySelector('#notice');
 if(!main||!page||!card||!notice||!document.querySelector('#status')?.hidden)return false;
 const within=(a,b)=>a.width>0&&a.height>0&&[a.top,a.right,a.bottom,a.left,b.top,b.right,b.bottom,b.left].every(Number.isFinite)&&a.top>=b.top-1&&a.left>=b.left-1&&a.right<=b.right+1&&a.bottom<=b.bottom+1;
 const fits=n=>n.clientWidth>0&&n.clientHeight>0&&n.scrollWidth<=n.clientWidth+1&&n.scrollHeight<=n.clientHeight+1;
 if(!within(page.getBoundingClientRect(),main.getBoundingClientRect())||!within(card.getBoundingClientRect(),page.getBoundingClientRect())||!fits(main)||!fits(page))return false;
 if(!page.classList.contains('print-fit-ok')||document.querySelector('#print-action')?.disabled!==false)return false;
 const physical=['postcard','print-landscape','print-portrait'].includes(preset);
 const footer=page.querySelector(physical?'.artwork-qr':'.artwork-digital-label');
 if(!footer||!fits(footer)||!within(footer.getBoundingClientRect(),page.getBoundingClientRect())||(preset==='print-landscape'?card.getBoundingClientRect().right>footer.getBoundingClientRect().left+1:card.getBoundingClientRect().bottom>footer.getBoundingClientRect().top+1))return false;
 const foreground=Array.from(card.children).filter(n=>['H1','P','SPAN','FIGURE','A'].includes(n.tagName));
 if(!foreground.some(n=>n.tagName==='H1')||!foreground.some(n=>n.tagName==='A'))return false;
 return foreground.every(n=>within(n.getBoundingClientRect(),card.getBoundingClientRect())&&fits(n))&&Array.from(page.querySelectorAll('img')).every(n=>n.complete&&n.naturalWidth>0);
}'''


def verify_output(data, kind, preset, url):
    if not data or len(data) > MAX_OUTPUT:
        raise ValueError('Export exceeds budget')
    w, h, scale = FORMATS[preset]
    if kind == 'pdf':
        from pypdf import PdfReader
        reader = PdfReader(io.BytesIO(data), strict=True)
        if len(reader.pages) != 1:
            raise ValueError('PDF must have exactly one page')
        page = reader.pages[0]
        if abs(float(page.mediabox.width) - w * .75) > 1 or abs(float(page.mediabox.height) - h * .75) > 1:
            raise ValueError('Unexpected PDF page size')
        links = []
        for entry in page.get('/Annots', []):
            obj = entry.get_object()
            if obj.get('/Subtype') == '/Link':
                action = obj.get('/A', {})
                if action.get('/S') != '/URI':
                    raise ValueError('Unexpected PDF link action')
                links.append(str(action.get('/URI', '')))
        if not links or set(links) != {url}:
            raise ValueError('PDF canonical link missing or unexpected')
    else:
        from PIL import Image
        with Image.open(io.BytesIO(data)) as img:
            if img.format != ('PNG' if kind == 'png' else 'JPEG') or any(abs(a-b) > (4 if preset in PHYSICAL else 0) for a, b in zip(img.size, (round(w*scale), round(h*scale)))):
                raise ValueError('Unexpected raster format or dimensions')
            img.verify()


def render(shell, source, preset, kind, chromium, no_sandbox=False, private_guest=False):
    from playwright.sync_api import sync_playwright
    if kind not in ('pdf', 'png', 'jpg'):
        raise ValueError('Unsupported output type')
    html, url = extract_payload(shell, source, preset, private_guest)
    if html.count('</style>') != 1:
        raise ValueError('Unexpected release style boundary')
    html = html.replace('</style>', '\n' + export_css(preset) + '</style>')
    w, h, scale = FORMATS[preset]
    import math
    with sync_playwright() as p:
        # Default to the browser sandbox; explicit opt-out only in an isolated QA container.
        browser = p.chromium.launch(executable_path=chromium, chromium_sandbox=not no_sandbox)
        try:
            context = browser.new_context(viewport={'width': math.ceil(w), 'height': math.ceil(h)},
                                          device_scale_factor=scale, reduced_motion='reduce',
                                          offline=True, service_workers='block', accept_downloads=False)
            blocked, errors = [], []
            def deny(route):
                blocked.append(True)
                route.abort()
            context.route('**/*', deny)
            page = context.new_page()
            page.set_default_timeout(10000)
            page.on('pageerror', lambda _: errors.append(True))
            page.set_content(html, wait_until='load')
            page.wait_for_function("document.fonts.status==='loaded' && Array.from(document.images).every(i=>i.complete)")
            page.evaluate("() => { if(typeof refreshPrintFit==='function')refreshPrintFit(); }")
            if blocked or errors or not page.evaluate(FIT, preset):
                raise ValueError('Artwork failed rendering or foreground fit; no output written')
            link = page.locator('.invite-card a.open-invite')
            expected = url.removeprefix('https://celebritte.com') if private_guest else url
            if link.count() != 1 or link.get_attribute('href') != expected:
                raise ValueError('Invitation link mismatch')
            # A PDF opened offline requires an absolute return URL; no bearer or grant is embedded.
            if private_guest:
                link.evaluate('(node, url) => node.setAttribute("href", url)', url)
            if kind == 'pdf':
                page.emulate_media(media='screen')
                data = page.pdf(width=f'{w}px', height=f'{h}px', print_background=True,
                                display_header_footer=False, margin={'top':'0','bottom':'0','left':'0','right':'0'})
            else:
                target = page.locator('#preview')
                options = {'type': 'png'} if kind == 'png' else {'type': 'jpeg', 'quality': 95}
                data = target.screenshot(animations='disabled', **options)
            if blocked or errors or not page.evaluate(FIT, preset):
                raise ValueError('Artwork changed or failed during export')
        finally:
            browser.close()
    verify_output(data, kind, preset, url)
    return data


def publish(data, target):
    # Same-filesystem hard link: atomic no-replace, private permissions, cleanup on failure.
    fd, name = tempfile.mkstemp(prefix='.celebritte-export-', dir=target.parent)
    try:
        with os.fdopen(fd, 'wb') as stream:
            stream.write(data)
            stream.flush()
            os.fsync(stream.fileno())
        os.link(name, target)
    finally:
        os.unlink(name)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('source', type=Path, help='Saved HTML response from an authorized public artwork lab route')
    parser.add_argument('output', type=Path, help='New .pdf, .png or .jpg file (never overwritten)')
    parser.add_argument('--preset', required=True, choices=FORMATS)
    parser.add_argument('--chromium', default=os.environ.get('CHROMIUM_PATH', '/usr/bin/chromium'))
    parser.add_argument('--private-guest', action='store_true', help='Explicit authorized guest digital export; no physical formats')
    parser.add_argument('--isolated-qa-no-sandbox', action='store_true')
    args = parser.parse_args()
    kind = args.output.suffix.lower().lstrip('.')
    if kind not in ('pdf', 'png', 'jpg') or os.path.lexists(args.output):
        parser.error('Output must be a new .pdf, .png or .jpg file')
    root = Path(__file__).resolve().parents[1]
    try:
        shell = read_text(root / 'studio/artwork-card.html', 512 * 1024)
        source = read_text(args.source, MAX_INPUT)
        data = render(shell, source, args.preset, kind, args.chromium, args.isolated_qa_no_sandbox, args.private_guest)
        publish(data, args.output)
    except Exception as error:
        # Do not log event contents, paths, URLs or browser exception payloads.
        parser.exit(1, f'Artwork export failed ({type(error).__name__}); no export committed.\n')
    print('Artwork laboratory export written; link requires the corresponding publication or grant.')


if __name__ == '__main__':
    main()
