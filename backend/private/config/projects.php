<?php

// Keep the local example available without external API credentials.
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

// The preview is local and uses the same allowlist as the STRATO package.
if (PHP_SAPI === 'cli-server' && getenv('OZ_PORTAL_GITHUB_PREVIEW') === '1') {
    return require __DIR__ . '/oz-catalog.php';
}

return array();
