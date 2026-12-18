"""Verify two explicitly provisioned, empty SIGRA schemas on one isolated MariaDB server."""
import argparse
from contextlib import contextmanager
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

root = Path(__file__).resolve().parents[1]
source = 'sigra_source_test'
target = 'sigra_azyron_test'
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--source-database', required=True, choices=[source])
parser.add_argument('--database', required=True, choices=[target], help='AZYRON target database')
args = parser.parse_args()
user = os.environ.get('SIGRA_TEST_USER', '')
password = os.environ.get('SIGRA_TEST_PASSWORD', '')
port = os.environ.get('SIGRA_TEST_PORT', '3306')
if not user or user.lower() == 'root' or not password:
    parser.error('Set SIGRA_TEST_USER and SIGRA_TEST_PASSWORD for a dedicated non-root account.')
if not port.isdecimal() or not 1 <= int(port) <= 65535:
    parser.error('Invalid SIGRA_TEST_PORT.')
cgi = os.environ.get('PHP_CGI') or 'php-cgi'
if not shutil.which(cgi):
    parser.error('Set PHP_CGI to the php-cgi executable.')
# Some embedded Python builds report their library directory as sys.executable.
python = os.environ.get('SIGRA_TEST_PYTHON') or sys.executable
if not python or not shutil.which(python):
    parser.error('Set SIGRA_TEST_PYTHON to the Python executable for the CGI checks.')
if not __debug__:
    parser.error('Python assertions must be enabled.')

# Keep workstation application credentials and provider settings out of PHP, CGI and Spark.
env = {key: value for key, value in os.environ.items() if key.upper() in {
    'PATH', 'PATHEXT', 'SYSTEMROOT', 'WINDIR', 'COMSPEC', 'TEMP', 'TMP', 'TMPDIR',
    'LANG', 'LC_ALL', 'PHPRC', 'PHP_INI_SCAN_DIR', 'PYTHONHOME', 'PYTHONPATH',
}}
env.update({'PHP_CGI': cgi, 'CI_ENVIRONMENT': 'development', 'red.fcmEnabled': 'false',
            'red.alertingEnabled': 'false', 'PYTHONUTF8': '1'})
for prefix in ['SIGRA_TEST_', 'SIGRA_LOCAL_']:
    env.update({prefix + 'USER': user, prefix + 'PASSWORD': password, prefix + 'PORT': port})


@contextmanager
def isolated(database):
    with tempfile.TemporaryDirectory(prefix='sigra-integration-') as writable:
        for directory in ['cache', 'logs', 'session', 'uploads', 'debugbar', 'legacy-sequences']:
            (Path(writable) / directory).mkdir()
        yield dict(env, SIGRA_TEST_DATABASE=database, SIGRA_TEST_WRITEPATH=writable)


def php(settings, script, *arguments, marker=None):
    command = ['php', '-d', 'variables_order=EGPCS', '-d', 'zend.exception_ignore_args=1', 'tests/' + script, *arguments]
    result = subprocess.run(command, cwd=root, env=settings, stdout=subprocess.PIPE, timeout=120)
    sys.stdout.buffer.write(result.stdout)
    sys.stdout.buffer.flush()
    if result.returncode or (marker and marker.encode() not in result.stdout):
        raise SystemExit(f'Failed: {script} {" ".join(arguments)}')


schema = 'Integration/TestSchema.php'
with isolated(source) as old, isolated(target) as new:
    # Neither database may be touched until both have passed the empty-schema check.
    for settings in [old, new]:
        php(settings, schema, 'preflight', marker='is empty')
    php(old, 'Integration/MigrateTestDatabase.php', marker='Migrations complete')
    php(old, 'Integration/UsgsCoordinateRepairTest.php', marker='with rollback')
    php(new, schema, 'install-target', marker='Approved target schema installed')
    php(new, 'Support/spark', 'architecture:audit', marker='Structural checks OK')
    php(new, 'Azyron/schema.php', marker='durable restart OK')
    php(old, 'Azyron/roundtrip.php', marker='restore and rollback OK')
    php(old, schema, 'check-clean', marker='no remaining fixtures')
    php(new, 'Azyron/models.php', marker='catalog and detection OK')
    php(new, 'Integration/RepositoriesTest.php', marker='rollback passed')
    php(new, 'Integration/HistoryPaginationTest.php', marker='with rollback')
    php(new, 'CitizenReportsTest.php', marker='checks passed')
    php(new, schema, 'check-clean', marker='no remaining fixtures')

with isolated(target) as new:
    php(new, 'Integration/AlertAtomicityTest.php', marker='cancellation passed')
    php(new, schema, 'check-clean', marker='no remaining fixtures')

for public_root in ['0', '1']:
    with isolated(target) as new:
        new['SIGRA_TEST_PUBLIC_ROOT'] = public_root
        php(new, 'Integration/HttpFixture.php', 'seed', marker='HTTP fixture prepared')
        try:
            subprocess.run([python, 'tests/Integration/HttpDatabaseTest.py'],
                           cwd=root, env=new, check=True, timeout=180)
        finally:
            php(new, 'Integration/HttpFixture.php', 'cleanup', marker='fixtures cleaned up')
        php(new, schema, 'check-clean', marker='no remaining fixtures')
