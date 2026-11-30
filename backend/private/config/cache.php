<?php

$directory = getenv('OZ_PORTAL_CACHE_DIR');

return array(
    // The CLI preview uses a private sibling of backend/public.
    'directory' => $directory === false || $directory === ''
        ? dirname(dirname(__DIR__)) . '/var'
        : $directory,
    'policies' => array(
        'project' => array('ttl' => 300, 'maxStale' => 86400),
        'document' => array('ttl' => 300, 'maxStale' => 86400),
        'releases' => array('ttl' => 300, 'maxStale' => 86400),
        'patchnotes' => array('ttl' => 600, 'maxStale' => 86400),
    ),
);
