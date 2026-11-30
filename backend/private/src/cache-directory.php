<?php

/** Resolve and verify the cache path before allowing any persistent writes. */
function portalCacheDirectory($configured, $entryPublicRoot, $documentRoot)
{
    if (!is_string($configured) || $configured === '' || $configured[0] !== '/'
        || preg_match('/[\x00-\x1f\x7f]/', $configured)) {
        throw new RuntimeException('Invalid storage directory');
    }
    $configured = rtrim($configured, '/');
    $name = basename($configured);
    $parent = realpath(dirname($configured));
    if ($parent === false || $name === '' || $name === '.' || $name === '..') {
        throw new RuntimeException('Invalid storage directory');
    }
    $path = rtrim($parent, '/') . '/' . $name;
    $publicRoots = array(realpath($entryPublicRoot), realpath($documentRoot));
    foreach ($publicRoots as $public) {
        if ($public === false || $path === $public
            || strpos($path, rtrim($public, '/') . '/') === 0 || strpos($public, $path . '/') === 0) {
            throw new RuntimeException('Storage directory overlaps a public document root');
        }
    }
    if (is_link($path) || (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path))) {
        throw new RuntimeException('Storage directory unavailable');
    }
    $permissions = @fileperms($path);
    if ($permissions === false || ($permissions & 0077) !== 0 || !is_writable($path)) {
        throw new RuntimeException('Storage directory is not private and writable');
    }
    return $path;
}
