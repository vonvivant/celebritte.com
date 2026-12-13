"""Offline independent QR matrix and decoding acceptance; no external requests."""
import io
import os
from pathlib import Path
import random
import string
import subprocess
from PIL import Image
from pyzbar.pyzbar import decode
import qrcode
from qrcode.util import QRData, MODE_8BIT_BYTE, lost_point

root = Path(__file__).resolve().parents[1]
fixture = root / 'tests/fixtures/qr_encode.php'
php = os.environ.get('PHP_BIN', 'php')
count = 0


def check(ok, message):
    global count
    if not ok:
        raise RuntimeError(message)
    count += 1


def run(url):
    return subprocess.run([php, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', str(fixture), url], capture_output=True, timeout=10)


rng = random.Random(152)
versions = set()
# Exact capacity boundaries for versions 3–8, including the longest legal URL.
for length, expected in [(28, 3), (42, 3), (43, 4), (62, 4), (63, 5), (84, 5), (85, 6), (106, 6), (107, 7), (122, 7), (123, 8), (133, 8), (134, 8)]:
    profile = 'abc' if length <= 106 else 'a' * 30
    prefix = 'https://celebritte.com/' + profile + '/'
    url = prefix + ''.join(rng.choices(string.ascii_lowercase + string.digits, k=length-len(prefix)))
    result = run(url)
    check(result.returncode == 0 and not result.stderr, 'PHP encoder failed')
    check(run(url).stdout == result.stdout, 'Non-deterministic output')
    image = Image.open(io.BytesIO(result.stdout))
    image.load()
    size = 17 + 4 * expected
    check(image.format == 'PNG' and image.mode == 'L' and image.size == ((size+8)*12,)*2, 'Invalid PNG')
    check(image.getextrema() == (0, 255), 'Unexpected pixel values')
    pixels = image.load()
    check(all(pixels[x, y] == 255 for y in range(image.height) for x in range(image.width) if min(x, y, image.width-1-x, image.height-1-y) < 48), 'Quiet zone not white')
    matrix = [[pixels[(c+4)*12+6, (r+4)*12+6] == 0 for c in range(size)] for r in range(size)]
    check(all(pixels[(c+4)*12+x, (r+4)*12+y] == (0 if matrix[r][c] else 255) for r in range(size) for c in range(size) for x in range(12) for y in range(12)), 'Nonuniform modules')
    scores = []
    matches = []
    for mask in range(8):
        qr = qrcode.QRCode(version=expected, error_correction=qrcode.constants.ERROR_CORRECT_M, border=0, mask_pattern=mask)
        qr.add_data(QRData(url, mode=MODE_8BIT_BYTE))
        qr.make(fit=False)
        scores.append(lost_point(qr.modules))
        if qr.modules == matrix:
            matches.append(mask)
    check(len(matches) == 1 and scores[matches[0]] == min(scores), 'Reference matrix or mask mismatch')
    check([x.data.decode('ascii') for x in decode(image)] == [url], 'Native size decode mismatch')
    # 30 mm at 300 dpi, synthetic resize; not a physical printing test.
    print_preview = image.resize((354, 354), Image.Resampling.NEAREST)
    check([x.data.decode('ascii') for x in decode(print_preview)] == [url], 'Print preview decode mismatch')
    versions.add(expected)
check(versions == set(range(3, 9)), 'Missing QR versions')
for url in ['https://celebritte.com/admin/boda', 'https://celebritte.com/abc/a--b', 'https://celebritte.com/abc/boda?token=x', 'https://evil.invalid/abc/boda', 'https://celebritte.com/abc/'+'a'*81, 'http://celebritte.com/abc/boda']:
    result = run(url)
    check(result.returncode != 0 and not result.stdout, 'Invalid URL produced an image')
print(f'{count} QR matrix, PNG and independent decoder checks passed (synthetic print preview)')
