<?php

// This catalog intentionally remains empty until real repositories are approved.
if (getenv('OZ_PORTAL_EXAMPLES') === '1') {
    return array(
        array(
            'slug' => 'beispiel-plugin',
            'displayName' => 'Beispiel-Plugin',
            'summary' => 'Ein Beispieldatensatz für die lokale Entwicklung.',
            'example' => true,
        ),
    );
}

// The preview is only available through PHP's local development server.
if (PHP_SAPI === 'cli-server' && getenv('OZ_PORTAL_GITHUB_PREVIEW') === '1') {
    return array(
        array(
            'slug' => 'oz-tools',
            'displayName' => 'OZ Tools',
            'summary' => null,
            'example' => false,
            'repository' => 'Devidian/rw-plugin-oz-tools',
        ),
        array(
            'slug' => 'oz-gps',
            'displayName' => 'OZ GPS',
            'summary' => null,
            'example' => false,
            'repository' => 'Devidian/rw-plugin-oz-gps',
        ),
        array(
            'slug' => 'oz-marketplace',
            'displayName' => 'OZ Marketplace',
            'summary' => null,
            'example' => false,
            'repository' => 'Devidian/rw-plugin-oz-marketplace',
        ),
    );
}

return array();
