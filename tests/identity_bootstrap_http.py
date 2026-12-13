#!/usr/bin/env python3
"""Sequential loopback smoke; no TLS, browser, MariaDB or production session persistence."""
import hashlib
import http.client
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
from urllib.parse import urlencode

REPO = Path(__file__).resolve().parents[1]
FIXTURE = REPO / 'tests/fixtures/identity_http_lab.php'
ORIGIN = 'https://celebritte.com'
PRE = '__Host-celebritte_preauth'
SESSION = '__Host-celebritte_session'


def run(root):
    env = dict(os.environ, CELEBRITTE_HTTP_LAB=str(root))
    env.pop('PHP_CLI_SERVER_WORKERS', None)
    subprocess.run([os.environ.get('PHP_BIN', 'php'), str(FIXTURE), 'init'], env=env, check=True, timeout=20)
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    with (root / 'server.log').open('wb') as log:
        server = subprocess.Popen([os.environ.get('PHP_BIN', 'php'), '-d', 'display_errors=0', '-d', 'expose_php=0', '-d', 'output_buffering=0', '-S', f'127.0.0.1:{port}', '-t', str(root / 'web'), str(FIXTURE)], env=env, stdout=log, stderr=log)
        try:
            for _ in range(50):
                if server.poll() is not None:
                    raise RuntimeError('Lab server exited')
                try:
                    with socket.create_connection(('127.0.0.1', port), timeout=0.2):
                        break
                except OSError:
                    time.sleep(0.1)
            else:
                raise RuntimeError('Lab server unavailable')

            def request(method, path, status, fields=None, cookie=None, origin=None, host='celebritte.com'):
                headers = {'Host': host, 'Sec-Fetch-Site': 'same-origin'}
                if cookie is not None:
                    headers['Cookie'] = cookie
                if origin is not None:
                    headers['Origin'] = origin
                body = None if fields is None else urlencode(fields).encode()
                if body is not None:
                    headers['Content-Type'] = 'application/x-www-form-urlencoded'
                conn = http.client.HTTPConnection('127.0.0.1', port, timeout=10)
                try:
                    conn.request(method, path, body=body, headers=headers)
                    response = conn.getresponse()
                    payload = response.read()
                    assert response.status == status, (method, path, response.status, status)
                    assert response.getheader('Cache-Control') == 'no-store'
                    cookies = [v for k, v in response.getheaders() if k.lower() == 'set-cookie']
                    if status == 204:
                        assert response.getheader('Content-Length') is None and payload == b'' and len(cookies) == 2
                    elif status != 200:
                        assert payload == b'' and cookies == []
                    if status == 405:
                        assert response.getheader('Allow') == 'GET, POST'
                    return payload, cookies
                finally:
                    conn.close()

            quota = root / 'private/quotas/quota.json'
            digest = root / 'session.digest'
            initial = quota.read_bytes()
            request('GET', '/auth/login', 403, host='evil.example')
            request('GET', '/auth/login?x=1', 404)
            request('PUT', '/auth/login', 405)
            payload, cookies = request('GET', '/auth/login', 200)
            assert len(cookies) == 1 and 'Secure; HttpOnly; SameSite=Strict' in cookies[0]
            pre = cookies[0].split(';', 1)[0]
            _, second_cookies = request('GET', '/auth/login', 200, cookie=pre)
            assert second_cookies[0].split(';', 1)[0] == pre
            assert pre.startswith(PRE + '=') and pre.split('=', 1)[1].encode() not in payload
            csrf = re.search(rb'name="csrf" value="([0-9]+\.[0-9a-f]{64})"', payload)[1].decode()
            fields = {'email': 'owner@example.com', 'password': 'synthetic lab password', 'csrf': csrf}
            request('POST', '/auth/login', 403, dict(fields, csrf='bad'), pre, ORIGIN)
            request('POST', '/auth/login', 403, fields, pre, 'https://evil.example')
            request('POST', '/auth/login', 403, fields, pre + '; ' + pre, ORIGIN)
            assert quota.read_bytes() == initial and digest.read_text() == ''
            quota.write_text('corrupt')
            request('POST', '/auth/login', 503, fields, pre, ORIGIN)
            assert quota.read_text() == 'corrupt' and digest.read_text() == ''
            quota.write_bytes(initial)  # Only repair the isolated synthetic fixture.
            request('POST', '/auth/login', 400, dict(fields, password='wrong'), pre, ORIGIN)
            assert quota.read_bytes() != initial and b'owner@example.com' not in quota.read_bytes()
            assert digest.read_text() == ''
            _, cookies = request('POST', '/auth/login', 204, fields, pre, ORIGIN)
            pair = cookies[0].split(';', 1)[0]
            assert pair.startswith(SESSION + '=') and 'Secure; HttpOnly; SameSite=Lax' in cookies[0]
            assert cookies[1].startswith(PRE + '=; Max-Age=0;')
            assert digest.read_text() == hashlib.sha256(pair.split('=', 1)[1].encode()).hexdigest()
            payload, cookies = request('GET', '/auth/logout', 200, cookie=pair)
            assert cookies == [] and digest.read_text() and pair.split('=', 1)[1].encode() not in payload
            csrf = re.search(rb'name="csrf" value="([0-9]+\.[0-9a-f]{64})"', payload)[1].decode()
            request('POST', '/auth/logout', 403, {'csrf': 'bad'}, pair, ORIGIN)
            assert digest.read_text()
            _, cookies = request('POST', '/auth/logout', 204, {'csrf': csrf}, pair, ORIGIN)
            assert digest.read_text() == '' and cookies[0].startswith(SESSION + '=; Max-Age=0;')
            assert cookies[1].startswith(PRE + '=; Max-Age=0;')
            print('OK: 13 HTTP scenarios (real identity components; synthetic TLS/session store)')
        finally:
            server.terminate()
            try:
                server.wait(timeout=5)
            except subprocess.TimeoutExpired:
                server.kill()
                server.wait()


if __name__ == '__main__':
    if not __debug__:
        raise RuntimeError('Run smoke with Python assertions enabled')
    with tempfile.TemporaryDirectory(prefix='cele-http-lab-') as folder:
        run(Path(folder).resolve())
