"""Real CGI + disposable MySQL success paths, with notifications disabled."""
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import time
from datetime import datetime, timedelta, timezone
from urllib.parse import urlencode, urlsplit

root = Path(__file__).resolve().parents[2]
if not __debug__:
    raise SystemExit('Run CGI tests without Python optimization so assertions remain active.')
if os.environ.get('SIGRA_TEST_DATABASE') != 'sigra_azyron_test':
    raise SystemExit('CGI tests require the isolated AZYRON target.')
cache = Path(os.environ['SIGRA_TEST_WRITEPATH']) / 'cache'
php = os.environ.get('PHP_CGI') or shutil.which('php-cgi') or '/opt/lampp/bin/php-cgi'
cookies = {}
checks = 0


def checksum():
    result = subprocess.run(['php', 'tests/Integration/HttpFixture.php', 'checksum'], cwd=root,
                            capture_output=True, check=True, text=True, timeout=20)
    assert re.fullmatch('[0-9a-f]{64}', result.stdout), 'Invalid database checksum'
    return result.stdout


def request(route, expected=200, *, payload=None, form=None, device='', authorized=True):
    global checks
    url = urlsplit(route)
    body = urlencode(form).encode() if form is not None else json.dumps(payload).encode() if payload is not None else b''
    env = dict(os.environ)
    env.update({'CI_ENVIRONMENT': 'development', 'app.baseURL': 'http://localhost:8080/',
                'APP_API_TOKEN': 'isolated-http-test-key', 'red.appKey': 'isolated-http-test-key',
                'quakes.sgcEnabled': 'false', 'quakes.globalEnabled': 'false',
                'quakes.emscEnabled': 'false', 'quakes.geonetEnabled': 'false',
                'quakes.geofonEnabled': 'false', 'quakes.ingvEnabled': 'false',
                'red.fcmEnabled': 'false', 'red.alertingEnabled': 'false',
                'cache.prefix': 'sigra_architecture_test_', 'red.statsCacheSeconds': '0',
                'reports.hashKey': 'isolated-test-key-which-is-at-least-32-bytes',
                'legal.responsible': 'SIGRA test controller', 'legal.email': 'privacy@example.test', 'legal.address': 'Test-only address',
                'legal.city': 'Bogotá, Colombia', 'legal.phone': '+57 000 0000000',
                'SCRIPT_FILENAME': str(root / 'tests/Support/cgi.php'), 'SCRIPT_NAME': '/index.php',
                'REQUEST_URI': route, 'QUERY_STRING': url.query,
                'REQUEST_METHOD': 'POST' if payload is not None or form is not None else 'GET',
                'SERVER_NAME': 'localhost', 'SERVER_PORT': '8080', 'HTTP_HOST': 'localhost:8080',
                'REDIRECT_STATUS': '200', 'CONTENT_LENGTH': str(len(body)),
                'CONTENT_TYPE': 'application/x-www-form-urlencoded' if form is not None else 'application/json',
                'HTTP_AUTHORIZATION': 'Bearer isolated-http-test-key' if authorized and '/sismos/' in route else '',
                'HTTP_X_SIGRA_KEY': 'isolated-http-test-key' if authorized and '/red/' in route else '',
                'HTTP_X_DEVICE_TOKEN': device,
                'REMOTE_ADDR': '192.0.2.1', 'HTTP_COOKIE': '; '.join(f'{k}={v}' for k, v in cookies.items())})
    result = subprocess.run([php], input=body, env=env, cwd=root, capture_output=True, timeout=20)
    headers, sep, data = result.stdout.decode().partition('\r\n\r\n')
    assert sep, f'No CGI response for {route}'
    status = re.search(r'^Status: (\d+)', headers, re.M)
    actual = int(status[1]) if status else 200
    assert actual == expected, f'{route}: expected {expected}, got {actual}'
    for name, value in re.findall(r'^Set-Cookie: ([^=]+)=([^;\r\n]*)', headers, re.M | re.I):
        cookies[name] = value
    checks += 1
    return json.loads(data) if 'application/json' in headers else data


before = checksum()
for route in ['/sismos', '/sismos/historico', '/sismos/detalle/QA-http-modular']:
    html = request(route)
    assert 'QA-http-modular' in html, f'Missing fixture on {route}'
    asset_prefix = '' if os.environ.get('SIGRA_TEST_PUBLIC_ROOT') == '1' else 'public/'
    assert f'http://localhost:8080/{asset_prefix}assets/' in html, f'Incorrect asset root on {route}'
# CLI ingestion owns the snapshot. GET must only read it, even when the cache is cold.
snapshot = cache / 'catalog-refresh.json'
refresh = request('/sismos/sync')
assert not refresh['synced'] and refresh['eventos'][0]['id'] == 'QA-http-modular'
assert refresh['last_success_at'] == 0 and not snapshot.exists()
timestamp = int(time.time()) - 600
contents = json.dumps({'timestamp': timestamp, 'last_success_at': timestamp, 'saved': 1})
with snapshot.open('x', encoding='utf-8') as stream:
    stream.write(contents)
refresh = request('/sismos/sync')
assert not refresh['synced'] and refresh['last_success_at'] == timestamp and refresh['saved'] == 1
assert snapshot.read_text(encoding='utf-8') == contents and not (cache / 'ingestion.lock').exists()
request('/sismos/edit/QA-http-modular', 403)
request('/sismos/delete/QA-http-modular', 403)
for route in ['/api/sismos/recent', '/api/v1/sismos/recent']:
    request(route, 401, authorized=False)
    result = request(route + '?lat=4.6&lng=-74.1&radius_km=500&order=distancia')
    assert result['events'][0]['id'] == 'QA-http-modular' and result['events'][0]['distancia_km'] == 0
assert request('/api/sismos/ultimo')['event']['id'] == 'QA-http-modular'
assert request('/api/sismos/alertas')['alerta'] == 'amarilla'
assert request('/api/sismos/detalle/QA-http-modular')['event']['id'] == 'QA-http-modular'
assert request('/api/v1/sismos/detalle/missing', 404)['error']['code'] == 'RESOURCE_NOT_FOUND'
assert request('/api/health')['database'] == 'ok'
assert request('/api/red/red')['stats']['devices_total'] == 0
request('/api/v1/red/alertas?lat=4.6&lng=-74.1', 401, authorized=False)
request('/api/red/registro', 401, payload={'device_uuid': 'QA-http-modular'}, authorized=False)
request('/sismos/create', 403, form={'website': ''})
assert checksum() == before, 'GET or denied operation changed business data'
registered = request('/api/red/registro', payload={'device_uuid': 'QA-http-modular', 'notifications_enabled': False})
token = registered['device_token']
assert token and isinstance(registered['device']['id'], int)
request('/api/red/registro', 401, payload={'device_uuid': 'QA-http-modular'})
request('/api/red/registro', 401, payload={'device_uuid': 'QA-http-modular'}, device='another-device-token')
rotated = request('/api/v1/red/registro', payload={'device_uuid': 'QA-http-modular', 'notifications_enabled': False}, device=token)
assert rotated['device']['id'] == registered['device']['id']
request('/api/red/estado', 401, payload={}, device=token)
assert rotated['device_token'] != token
token = rotated['device_token']
assert request('/api/red/estado', payload={'monitoring_enabled': True}, device=token)['device']['monitoring_enabled']
signal = {'latitude': 4.6, 'longitude': -74.1, 'confidence': 0.9, 'detected_at_ms': int(time.time() * 1000)}
assert request('/api/red/deteccion', payload=signal | {'simulated': True}, device=token)['simulated']
first = request('/api/red/deteccion', payload=signal, device=token)
duplicate = request('/api/v1/red/deteccion', payload=signal, device=token)
assert first['accepted'] and duplicate['duplicate'] and not duplicate['accepted']
assert first['detection_id'] == duplicate['detection_id']
assert request('/api/red/alertas?lat=4.6&lng=-74.1', device=token)['alerts'] == []
request('/api/red/desactivar', payload={}, device=token)
request('/api/red/estado', 401, payload={}, device=token)
# Valid public report exercises the actual request, handler, MySQL transaction and PRG redirect.
html = request('/sismos/create')
fields = dict(re.findall(r'<input[^>]+name="([^"]+)"[^>]+value="([^"]*)"', html))
time.sleep(3.1)
report = {k: fields[k] for k in ['csrf_test_name', 'report_token', 'privacy_version']}
report.update({'privacy_consent': '1', 'latitud': '4.6', 'longitud': '-74.1', 'magnitud': '5', 'ubicacion': 'QA-http-modular',
               'fecha_hora': datetime.now(timezone(timedelta(hours=-5))).strftime('%Y-%m-%dT%H:%M')})
request('/sismos/create', 303, form=report)
request('/sismos/create', 403, form=report)
subprocess.run(['php', 'tests/Integration/ReportConsentEvidenceTest.php'], cwd=root, env=os.environ, check=True)
print(f'{checks} CGI/MySQL success-path checks passed; public_root={os.environ.get("SIGRA_TEST_PUBLIC_ROOT")}; notifications disabled.')
