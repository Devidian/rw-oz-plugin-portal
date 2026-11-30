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

function success($data)
{
    respond(200, array(
        'apiVersion' => 1,
        'data' => $data,
        'updatedAt' => null,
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
if ($resource !== 'projects' && $resource !== 'project') {
    fail_request(404, 'not_found', 'Die Ressource wurde nicht gefunden.');
}

$allowedKeys = $resource === 'project' ? array('resource', 'slug') : array('resource');
foreach ($_GET as $key => $value) {
    if (!in_array($key, $allowedKeys, true) || !is_string($value)) {
        fail_request(400, 'invalid_request', 'Ungültige Anfrageparameter.');
    }
}

if ($resource === 'project'
    && (!isset($_GET['slug'])
        || strlen($_GET['slug']) > 64
        || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $_GET['slug']))) {
    fail_request(400, 'invalid_request', 'Der Projekt-Slug fehlt oder ist ungültig.');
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
success($project);
