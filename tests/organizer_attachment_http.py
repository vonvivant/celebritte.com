#!/usr/bin/env python3
"""Real loopback SAPI emission of synthetic descriptors; no DB or public route."""
import http.client
import os
from pathlib import Path
import socket
import subprocess
import tempfile
import time

root = Path(__file__).resolve().parents[1]
fixture = root / 'tests/fixtures/organizer_attachment_http.php'
count = 0

def check(ok, reason):
    global count
    if not ok:
        raise RuntimeError(reason)
    count += 1

with tempfile.TemporaryDirectory() as directory:
    work = Path(directory)
    web = work / 'web'
    web.mkdir(mode=0o700)
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    env = dict(os.environ)
    env.pop('PHP_CLI_SERVER_WORKERS', None)
    with (work / 'server.log').open('wb') as log:
        server = subprocess.Popen([os.environ.get('PHP_BIN', 'php'), '-d', 'expose_php=0', '-d', 'output_buffering=0', '-d', 'zlib.output_compression=0', '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-S', f'127.0.0.1:{port}', '-t', str(web), str(fixture)], stdout=log, stderr=log, env=env)
        try:
            for _ in range(50):
                if server.poll() is not None:
                    raise RuntimeError('PHP server exited')
                try:
                    with socket.create_connection(('127.0.0.1', port), timeout=.2):
                        break
                except OSError:
                    time.sleep(.1)
            else:
                raise RuntimeError('PHP server not ready')
            cases = [
                ('/calendar', 200, 'text/calendar; charset=UTF-8', 'celebritte-cronograma.ics', b'BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n'),
                ('/event-calendar', 200, 'text/calendar; charset=UTF-8', 'celebritte-evento.ics', b'BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n'),
                ('/rsvp', 200, 'text/csv; charset=UTF-8', 'celebritte-rsvp.csv', b'invitation_id,status\r\nid:fixture,pending\r\n'),
                ('/wishlist', 200, 'text/csv; charset=UTF-8', 'celebritte-wishlist.csv', b'wishlist_id,title\r\nid:fixture,"text:Libro"\r\n'),
                ('/json', 200, 'application/json; charset=UTF-8', None, b'{"result":"OK"}'),
                ('/method', 405, 'application/json; charset=UTF-8', None, b''),
                ('/denied', 404, 'application/json; charset=UTF-8', None, b''),
                ('/unknown', 503, 'application/json; charset=UTF-8', None, b''),
            ]
            for path, status, mime, filename, expected in cases:
                conn = http.client.HTTPConnection('127.0.0.1', port, timeout=5)
                try:
                    conn.request('GET', path)
                    response = conn.getresponse()
                    body = response.read()
                    headers = response.headers
                    check(response.status == status, f'{path}: status')
                    check(body == expected, f'{path}: exact body')
                    check(headers.get_all('Content-Length') == [str(len(body))], f'{path}: length')
                    check(headers.get_all('Content-Type') == [mime], f'{path}: MIME')
                    check(headers.get_all('Content-Disposition') == ([f'attachment; filename="{filename}"'] if filename else None), f'{path}: attachment')
                    check(headers.get_all('Allow') == (['GET'] if status == 405 else None), f'{path}: method')
                    check(headers.get('Cache-Control') == 'no-store' and headers.get('X-Robots-Tag') == 'noindex, nofollow' and headers.get('Referrer-Policy') == 'no-referrer', f'{path}: privacy')
                    check(headers.get_all('Set-Cookie') is None and headers.get_all('Location') is None, f'{path}: no credentials/redirect')
                finally:
                    conn.close()
        finally:
            server.terminate()
            try:
                server.wait(timeout=5)
            except subprocess.TimeoutExpired:
                server.kill()
                server.wait()
    logs = (work / 'server.log').read_text(errors='replace')
    check(not any(x in logs for x in ('Fatal error:', 'Warning:', 'Deprecated:', 'Notice:', 'Uncaught')), 'PHP diagnostics')
print(f'{count} organizer attachment SAPI checks passed')
