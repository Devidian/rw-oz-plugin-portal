<?php

$directory = getenv('OZ_PORTAL_CACHE_DIR');
$private = dirname(__DIR__);
$privateName = basename($private);
$directoryName = substr($privateName, -8) === '-private' ? substr($privateName, 0, -8) . '-data' : 'var';

return array(
    // Keep mutable data separate from replaceable public and private runtime files.
    'directory' => $directory === false || $directory === ''
        ? dirname($private) . '/' . $directoryName
        : $directory,
    'policies' => array(
        'project' => array('ttl' => 600, 'maxStale' => 86400),
        'document' => array('ttl' => 900, 'maxStale' => 86400),
        'releases' => array('ttl' => 900, 'maxStale' => 86400),
        'patchnotes' => array('ttl' => 1800, 'maxStale' => 86400),
    ),
);
