<?php

// Source and configuration must remain outside the document root.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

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

function success($data, $updatedAt = null)
{
    respond(200, array(
        'apiVersion' => 1,
        'data' => $data,
        'updatedAt' => $updatedAt,
        'stale' => false,
    ));
}

// Runtime warnings and uncaught exceptions must not leak paths to the client.
ini_set('display_errors', '0');
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function ($exception) {
    error_log('Portal API: internal error');
    fail_request(500, 'internal_error', 'Interner Serverfehler.');
});

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail_request(405, 'method_not_allowed', 'Diese Methode wird nicht unterstützt.');
}

if (!isset($_GET['resource']) || !is_string($_GET['resource']) || $_GET['resource'] === '') {
    fail_request(400, 'invalid_request', 'Die Ressource fehlt oder ist ungültig.');
}

$resource = $_GET['resource'];
if ($resource !== 'projects' && $resource !== 'project' && $resource !== 'document') {
    fail_request(404, 'not_found', 'Die Ressource wurde nicht gefunden.');
}

$allowedKeys = array('resource');
if ($resource === 'project' || $resource === 'document') {
    $allowedKeys[] = 'slug';
}
if ($resource === 'document') {
    $allowedKeys[] = 'type';
}
foreach ($_GET as $key => $value) {
    if (!in_array($key, $allowedKeys, true) || !is_string($value)) {
        fail_request(400, 'invalid_request', 'Ungültige Anfrageparameter.');
    }
}

if (($resource === 'project' || $resource === 'document')
    && (!isset($_GET['slug'])
        || strlen($_GET['slug']) > 64
        || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $_GET['slug']))) {
    fail_request(400, 'invalid_request', 'Der Projekt-Slug fehlt oder ist ungültig.');
}

if ($resource === 'document'
    && (!isset($_GET['type']) || !in_array($_GET['type'], array('overview', 'installation', 'readme'), true))) {
    fail_request(400, 'invalid_request', 'Der Dokumenttyp fehlt oder ist ungültig.');
}

$privateRoot = dirname(dirname(__DIR__)) . '/private';
require $privateRoot . '/src/project-catalog.php';
$catalog = new ProjectCatalog(require $privateRoot . '/config/projects.php');

if ($resource === 'projects') {
    success($catalog->all());
}

$project = $catalog->find($_GET['slug']);
if ($project === null) {
    fail_request(404, 'not_found', 'Das Projekt wurde nicht gefunden.');
}
require $privateRoot . '/src/github-client.php';
require $privateRoot . '/src/content-service.php';
$service = new ContentService(new GitHubClient(new GitHubTransport()), $catalog);
try {
    if ($resource === 'document') {
        success($service->document($_GET['slug'], $_GET['type']),
            $catalog->repository($_GET['slug']) === null ? null : gmdate('Y-m-d\TH:i:s\Z'));
    }
    $data = $service->project($_GET['slug']);
    success($data, $catalog->repository($_GET['slug']) === null ? null : gmdate('Y-m-d\TH:i:s\Z'));
} catch (UpstreamUnavailable $error) {
    fail_request(503, 'upstream_unavailable', 'GitHub-Daten sind derzeit nicht verfügbar.');
}
