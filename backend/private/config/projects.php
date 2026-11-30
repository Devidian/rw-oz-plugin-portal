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

return array();
