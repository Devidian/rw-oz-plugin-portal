import argparse
import getpass
import grp
import json
import os
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.request import urlopen

parser = argparse.ArgumentParser(description='Exercise a local STRATO staging package with Apache and PHP.')
parser.add_argument('stage', type=Path)
stage = parser.parse_args().stage.resolve(strict=True)
subprocess.run(['sha256sum', '-c', 'SHA256SUMS'], cwd=stage, check=True)
username = getpass.getuser()
group = grp.getgrgid(os.getgid()).gr_name

def port():
    with socket.socket() as listener:
        listener.bind(('127.0.0.1', 0))
        return listener.getsockname()[1]

def get(url):
    try:
        with urlopen(url, timeout=2) as response:
            return response.status, response.headers, response.read()
    except HTTPError as error:
        return error.code, error.headers, error.read()

def wait(url, proc):
    for _ in range(100):
        try:
            return get(url)
        except URLError:
            if proc.poll() is not None:
                raise RuntimeError('server did not start')
            time.sleep(.05)
    raise RuntimeError('server startup timed out')

with tempfile.TemporaryDirectory(prefix='oz-apache-test-') as tmp:
    root = Path(tmp)
    site = root / 'site'
    shutil.copytree(stage / 'webroot', site)
    (site / '.secret').write_text('private')
    apacheport = port()
    modules = ['mpm_event', 'authz_core', 'authz_host', 'mime', 'dir', 'headers', 'rewrite']
    loads = '\n'.join('LoadModule ' + name + '_module /usr/lib/apache2/modules/mod_' + name + '.so' for name in modules)
    config = root / 'httpd.conf'
    config.write_text(f"""
ServerRoot "{root}"
PidFile "{root}/apache.pid"
Listen 127.0.0.1:{apacheport}
ServerName localhost
ErrorLog "{root}/error.log"
LogLevel warn
{loads}
TypesConfig /etc/mime.types
User {username}
Group {group}
DocumentRoot "{site}"
<Directory "{site}">
    Require all granted
    AllowOverride All
</Directory>
DirectoryIndex index.html
""")
    subprocess.run(['apache2', '-t', '-f', str(config)], check=True)
    proc = subprocess.Popen(['apache2', '-X', '-f', str(config)], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        base = f'http://127.0.0.1:{apacheport}'
        status, headers, index = wait(base + '/', proc)
        assert status == 200
        for path in ('/plugins/example/installation', '/guides/plugin-installation',
                     '/infrastructure/rising-world-manager/self-hosted'):
            status, _, page = get(base + path)
            assert status == 200 and page == index, path
        for path in ('/assets/missing.js', '/php/missing.php'):
            assert get(base + path)[0] == 404, path
        for path in ('/.secret', '/.htaccess'):
            assert get(base + path)[0] == 403, path
        assert get(base + '/favicon.svg')[0] == 200
        for image in ('portal-banner.webp', 'portal-logo.webp'):
            assert get(base + '/' + image)[0] == 200
        assert headers['X-Content-Type-Options'] == 'nosniff'
        assert "style-src 'self' 'unsafe-inline'" in headers['Content-Security-Policy']
        print('Local Apache route, 404, hidden-file and header checks passed')
    finally:
        proc.terminate()
        proc.wait(timeout=5)

install = tempfile.TemporaryDirectory(prefix='oz-runtime-test-')
installroot = Path(install.name)
shutil.copytree(stage / 'webroot', installroot / 'plugins')
shutil.copytree(stage / 'private', installroot / 'plugins-private')
phpport = port()
env = os.environ.copy()
for name in ('OZ_PORTAL_EXAMPLES', 'OZ_PORTAL_GITHUB_PREVIEW', 'OZ_PORTAL_PRIVATE_DIR',
             'OZ_PORTAL_CACHE_DIR', 'OZ_PORTAL_REFRESH_SECRET', 'OZ_PORTAL_GITHUB_TOKEN'):
    env.pop(name, None)
proc = subprocess.Popen(['php', '-S', f'127.0.0.1:{phpport}', '-t', str(installroot / 'plugins')], env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    status, headers, body = wait(f'http://127.0.0.1:{phpport}/php/rest.php?resource=projects', proc)
    expected = subprocess.check_output([
        'php', '-r',
        '$projects = require $argv[1]; echo json_encode(array_column($projects, "slug"));',
        str(installroot / 'plugins-private/config/oz-catalog.php'),
    ])
    assert status == 200
    projects = json.loads(body)['data']
    assert projects and all(not project['example'] for project in projects)
    assert [project['slug'] for project in projects] == json.loads(expected)
    assert get(f'http://127.0.0.1:{phpport}/private/config/projects.php')[0] == 404
    print('Packaged PHP entry point and private-path isolation checks passed')
finally:
    proc.terminate()
    proc.wait(timeout=5)

install.cleanup()
