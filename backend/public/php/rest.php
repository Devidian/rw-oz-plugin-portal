<?php

// Source and configuration must remain outside the document root.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond($status, $payload)
{
    http_response_code($status);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        http_response_code(500);
        $json = '{"apiVersion":1,"error":{"code":"internal_error","message":"Interner Serverfehler."}}';
    }
    echo $json;
    exit;
}

function fail_request($status, $code, $message)
{
    respond($status, array(
        'apiVersion' => 1,
        'error' => array('code' => $code, 'message' => $message),
    ));
}

function success($data, $updatedAt = null, $stale = false, $status = 200)
{
    respond($status, array(
        'apiVersion' => 1,
        'data' => $data,
        'updatedAt' => $updatedAt,
        'stale' => $stale,
    ));
}

// Runtime warnings and uncaught exceptions must not leak paths to the client.
ini_set('display_errors', '0');
set_error_handler(function ($severity, $message, $file, $line) {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function ($exception) {
    error_log('Portal API: internal error');
    fail_request(500, 'internal_error', 'Interner Serverfehler.');
});

$resource = isset($_GET['resource']) && is_string($_GET['resource']) ? $_GET['resource'] : null;
$method = $resource === 'refresh' ? 'POST' : 'GET';
if ($_SERVER['REQUEST_METHOD'] !== $method) {
    header('Allow: ' . $method);
    fail_request(405, 'method_not_allowed', 'Diese Methode wird nicht unterstützt.');
}

if ($resource === null || $resource === '') {
    fail_request(400, 'invalid_request', 'Die Ressource fehlt oder ist ungültig.');
}

if (!in_array($resource, array('projects', 'project', 'document', 'releases', 'patchnotes', 'refresh'), true)) {
    fail_request(404, 'not_found', 'Die Ressource wurde nicht gefunden.');
}

$requiresSlug = $resource !== 'projects' && $resource !== 'refresh';
$allowedKeys = array('resource');
if ($requiresSlug) {
    $allowedKeys[] = 'slug';
}
if ($resource === 'document') {
    $allowedKeys[] = 'type';
}
if ($resource === 'releases' || $resource === 'patchnotes') {
    $allowedKeys[] = 'page';
    $allowedKeys[] = 'snapshot';
}
foreach ($_GET as $key => $value) {
    if (!in_array($key, $allowedKeys, true) || !is_string($value)) {
        fail_request(400, 'invalid_request', 'Ungültige Anfrageparameter.');
    }
}

if ($requiresSlug
    && (!isset($_GET['slug'])
        || strlen($_GET['slug']) > 64
        || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $_GET['slug']))) {
    fail_request(400, 'invalid_request', 'Der Projekt-Slug fehlt oder ist ungültig.');
}

if ($resource === 'releases' || $resource === 'patchnotes') {
    if ((isset($_GET['page']) && (!preg_match('/\A[1-9][0-9]{0,4}\z/D', $_GET['page']) || (int) $_GET['page'] > 10000))
        || (isset($_GET['snapshot']) && !preg_match('/\A[0-9a-f]{64}\z/D', $_GET['snapshot']))) {
        fail_request(400, 'invalid_request', 'Ungültige Seitennummer oder Snapshot.');
    }
}

if ($resource === 'document'
    && (!isset($_GET['type']) || !in_array($_GET['type'], array('overview', 'installation', 'readme'), true))) {
    fail_request(400, 'invalid_request', 'Der Dokumenttyp fehlt oder ist ungültig.');
}

$entryRoot = realpath(dirname(__DIR__));
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
    ? realpath($_SERVER['DOCUMENT_ROOT'])
    : false;
if ($entryRoot === false || $documentRoot === false) {
    throw new RuntimeException('Public portal roots are unavailable');
}
$privateDirectory = getenv('OZ_PORTAL_PRIVATE_DIR');
if ($privateDirectory === false || $privateDirectory === '') {
    $entryName = basename($entryRoot);
    $privateDirectory = dirname($entryRoot) . '/' . ($entryName === 'public' ? 'private' : $entryName . '-private');
}
$privateRoot = realpath($privateDirectory);
foreach (array($entryRoot, $documentRoot) as $publicRoot) {
    if ($privateRoot === false || $privateRoot === $publicRoot
        || strpos($privateRoot, rtrim($publicRoot, '/') . '/') === 0
        || strpos($publicRoot, $privateRoot . '/') === 0) {
        throw new RuntimeException('Private portal runtime is unavailable');
    }
}
$runtime = require $privateRoot . '/config/runtime.php';
require $privateRoot . '/src/project-catalog.php';
$catalog = new ProjectCatalog($runtime['catalog']);

if ($resource === 'projects') {
    success($catalog->all());
}

if ($resource === 'refresh') {
    require $privateRoot . '/src/cache-directory.php';
    require $privateRoot . '/src/refresh-service.php';
    require $privateRoot . '/src/refresh-controller.php';
    handlePortalRefresh($catalog, $runtime['cache']['directory'], $runtime['refreshSecret'], $entryRoot, $documentRoot);
}

$project = $catalog->find($_GET['slug']);
if ($project === null) {
    fail_request(404, 'not_found', 'Das Projekt wurde nicht gefunden.');
}
if (($resource === 'releases' || $resource === 'patchnotes')
    && isset($_GET['page']) && (int) $_GET['page'] > 1 && !isset($_GET['snapshot'])) {
    fail_request(409, 'snapshot_expired', 'Die Daten wurden aktualisiert. Bitte auf Seite 1 erneut beginnen.');
}
require $privateRoot . '/src/github-client.php';
require $privateRoot . '/src/content-service.php';
require $privateRoot . '/src/release-service.php';
require $privateRoot . '/src/cached-content.php';
try {
    $slug = $_GET['slug'];
    $cache = null;
    $generation = '0';
    $policies = array();
    if ($catalog->repository($slug) !== null) {
        require $privateRoot . '/src/cache-directory.php';
        require $privateRoot . '/src/cache-store.php';
        require $privateRoot . '/src/refresh-service.php';
        $settings = $runtime['cache'];
        try {
            $storage = portalCacheDirectory($settings['directory'], $entryRoot, $documentRoot);
            $cache = new CacheStore($storage);
        } catch (RuntimeException $error) {
            throw new UpstreamUnavailable('Cache directory unavailable');
        }
        $generation = (new RefreshService($storage, ''))->generation($slug);
        $policies = $settings['policies'];
    }
    $content = new CachedContent($catalog, $slug, $cache, $generation, $policies, $runtime['githubToken']);
    if ($resource === 'document') {
        $result = $content->document($_GET['type']);
    } elseif ($resource === 'releases' || $resource === 'patchnotes') {
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $snapshot = isset($_GET['snapshot']) ? $_GET['snapshot'] : null;
        $result = $content->page($resource, $page, $snapshot);
    } else {
        $result = $content->project();
    }
    success($result['data'], $result['updatedAt'], $result['stale']);
} catch (SnapshotExpired $error) {
    fail_request(409, 'snapshot_expired', 'Die Daten wurden aktualisiert. Bitte auf Seite 1 erneut beginnen.');
} catch (UpstreamUnavailable $error) {
    if ($error->retryAfter() !== null) {
        header('Retry-After: ' . $error->retryAfter());
    }
    fail_request(503, 'upstream_unavailable', 'GitHub-Daten sind derzeit nicht verfügbar.');
} catch (RefreshRejected $error) {
    fail_request(503, 'upstream_unavailable', 'GitHub-Daten sind derzeit nicht verfügbar.');
}
