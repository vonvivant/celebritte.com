#!/usr/bin/env python3
"""Loopback only. PHP built-in router smoke, not an Apache rewrite or TLS test."""
import http.client
import os
from pathlib import Path
import socket
import subprocess
import tempfile
import time


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def main():
    root = Path(__file__).resolve().parents[1]
    public = root / 'public'
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    with tempfile.TemporaryFile() as log:
        # Deliberate fake enable flags: there must be no runtime unlock path.
        env = dict(os.environ, CELEBRITTE_ENABLED='1', CELEBRITTE_HTTP_LAB='1')
        process = subprocess.Popen(
            [os.environ.get('PHP_BIN', 'php'), '-d', 'expose_php=0', '-d', 'display_errors=0', '-S',
             f'127.0.0.1:{port}', '-t', str(public), str(public / 'index.php')],
            stdout=log, stderr=log, env=env,
        )
        try:
            for _ in range(50):
                require(process.poll() is None, 'PHP server stopped')
                try:
                    with socket.create_connection(('127.0.0.1', port), timeout=0.2):
                        break
                except OSError:
                    time.sleep(0.1)
            else:
                raise RuntimeError('PHP server did not start')
            cases = [
                ('GET', '/', {}), ('GET', '/auth/login', {}),
                ('POST', '/auth/login', {'Content-Type': 'application/x-www-form-urlencoded'}),
                ('GET', '/auth/logout?enable=1', {}), ('HEAD', '/', {}),
                ('PUT', '/admin', {}), ('OPTIONS', '/', {}),
                ('GET', '/.htaccess', {}), ('GET', '/src/identity-runtime.php', {}),
                ('GET', '/', {'Host': 'untrusted.example'}),
                ('GET', '/?enabled=1', {'Cookie': 'enabled=1', 'X-Forwarded-Proto': 'https'}),
            ]
            for method, path, headers in cases:
                conn = http.client.HTTPConnection('127.0.0.1', port, timeout=5)
                try:
                    conn.request(method, path, body='enable=1' if method == 'POST' else None, headers=headers)
                    response = conn.getresponse()
                    require(response.status == 503, f'{method} {path}: unexpected status')
                    require(response.read() == b'', 'Unexpected body')
                    require(response.getheader('Content-Length') == '0', 'Unexpected length')
                    require(response.getheader('Cache-Control') == 'no-store', 'Cache policy missing')
                    require(response.getheader('X-Robots-Tag') == 'noindex, nofollow', 'Index policy missing')
                    require(response.getheader('Referrer-Policy') == 'no-referrer', 'Referrer policy missing')
                    require(response.getheader('X-Content-Type-Options') == 'nosniff', 'Content policy missing')
                    require(response.getheader('Content-Security-Policy') == "default-src 'none'; frame-ancestors 'none'; base-uri 'none'", 'CSP missing')
                    require(response.getheader('Set-Cookie') is None and response.getheader('Location') is None, 'Unexpected cookie or redirect')
                finally:
                    conn.close()
            print(f'OK: {len(cases)} locked entry HTTP scenarios')
        finally:
            process.terminate()
            try:
                process.wait(timeout=5)
            except subprocess.TimeoutExpired:
                process.kill()
                process.wait(timeout=5)


if __name__ == '__main__':
    main()
