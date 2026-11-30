<?php

function handlePortalRefresh($catalog, $configuredDirectory, $entryPublicRoot, $documentRoot)
{
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? explode(';', $_SERVER['CONTENT_TYPE'], 2) : array('');
    if (strtolower(trim($contentType[0])) !== 'application/json') {
        fail_request(415, 'unsupported_media_type', 'Erwartet wird JSON.');
    }
    if (isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 2048) {
        fail_request(413, 'request_too_large', 'Die Anfrage ist zu groß.');
    }
    $body = file_get_contents('php://input', false, null, 0, 2049);
    if ($body === false) {
        fail_request(400, 'invalid_request', 'Die Anfrage konnte nicht gelesen werden.');
    }
    if (strlen($body) > 2048) {
        fail_request(413, 'request_too_large', 'Die Anfrage ist zu groß.');
    }

    $secret = getenv('OZ_PORTAL_REFRESH_SECRET');
    if (!is_string($secret) || strlen($secret) < 32) {
        fail_request(503, 'refresh_unavailable', 'Der Refresh ist derzeit nicht verfügbar.');
    }
    try {
        $storage = portalCacheDirectory($configuredDirectory, $entryPublicRoot, $documentRoot);
    } catch (RuntimeException $error) {
        error_log('Portal API: refresh storage unavailable');
        fail_request(503, 'refresh_unavailable', 'Der Refresh ist derzeit nicht verfügbar.');
    }
    $repositories = array();
    foreach ($catalog->all() as $project) {
        $repository = $catalog->repository($project['slug']);
        if ($repository !== null) {
            if (isset($repositories[$repository])) {
                error_log('Portal API: duplicate refresh repository');
                fail_request(503, 'refresh_unavailable', 'Der Refresh ist derzeit nicht verfügbar.');
            }
            $repositories[$repository] = $project['slug'];
        }
    }
    $signature = isset($_SERVER['HTTP_X_OZ_PORTAL_SIGNATURE']) ? $_SERVER['HTTP_X_OZ_PORTAL_SIGNATURE'] : '';
    try {
        $slug = (new RefreshService($storage, $secret))->accept($body, $signature, $repositories);
    } catch (RefreshRejected $error) {
        if ($error->getStatusCode() === 401) {
            fail_request(401, 'refresh_unauthorized', 'Der Refresh wurde abgelehnt.');
        }
        if ($error->getStatusCode() === 429) {
            header('Retry-After: 60');
            fail_request(429, 'refresh_rate_limited', 'Zu viele Refresh-Anfragen.');
        }
        error_log('Portal API: refresh state unavailable');
        fail_request(503, 'refresh_unavailable', 'Der Refresh ist derzeit nicht verfügbar.');
    }
    error_log('Portal API: refresh accepted for ' . $slug);
    success(array('accepted' => true, 'slug' => $slug), null, false, 202);
}
