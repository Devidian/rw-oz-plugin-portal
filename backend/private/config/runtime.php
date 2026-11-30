<?php

$localPath = __DIR__ . '/local.php';
$local = is_file($localPath) ? require $localPath : array();
if (!is_array($local) || array_diff(array_keys($local), array('projects', 'cacheDirectory', 'refreshSecret', 'githubToken'))) {
    throw new RuntimeException('Invalid private portal configuration');
}

$cache = require __DIR__ . '/cache.php';
if (array_key_exists('cacheDirectory', $local)) {
    $cache['directory'] = $local['cacheDirectory'];
}

return array(
    'catalog' => array_key_exists('projects', $local) ? $local['projects'] : require __DIR__ . '/projects.php',
    'cache' => $cache,
    'refreshSecret' => array_key_exists('refreshSecret', $local) ? $local['refreshSecret'] : getenv('OZ_PORTAL_REFRESH_SECRET'),
    'githubToken' => array_key_exists('githubToken', $local) ? $local['githubToken'] : getenv('OZ_PORTAL_GITHUB_TOKEN'),
);
