<?php

// This transport is injected only into the temporary HTTP test checkout.
function cacheFixture($url, $etag)
{
    $prefix = parse_url($url, PHP_URL_PATH);
    if (!preg_match('~\A/repos/Fixture/(Portal|Other)(?:/(.*))?\z~D', $prefix, $matches)) {
        throw new RuntimeException('Unplanned fixture request');
    }
    $repository = $matches[1];
    $resource = isset($matches[2]) ? $matches[2] : '';
    $root = dirname(dirname(__DIR__));
    $state = json_decode(file_get_contents($root . '/fixture-state.json'), true)[$repository];
    file_put_contents($root . '/fixture-requests.log', json_encode(array(
        'repository' => $repository, 'resource' => $resource, 'conditional' => $etag !== null,
    )) . "\n", FILE_APPEND | LOCK_EX);
    $status = 200;
    $body = array();
    $sha = sha1($repository . ':' . $state['version']);
    if ($state['down']) {
        $status = 503;
    } elseif ($resource === '') {
        $body = array('private' => false, 'visibility' => 'public', 'default_branch' => 'main');
    } elseif ($resource === 'branches/main') {
        $body = array('commit' => array('sha' => $sha));
    } elseif ($resource === 'contents/README.md') {
        $body = array(
            'type' => 'file', 'encoding' => 'base64',
            'content' => base64_encode('# Fixture ' . $repository . ' ' . $state['version']),
        );
    } elseif ($resource === 'releases') {
        for ($id = 12; $id >= 1; $id--) {
            $body[] = array(
                'id' => $id, 'tag_name' => 'fixture-v' . $id, 'draft' => false, 'prerelease' => false,
                'published_at' => sprintf('2026-01-%02dT00:00:00Z', $id),
                'html_url' => 'https://github.com/Fixture/' . $repository . '/releases/tag/fixture-v' . $id,
                'body' => 'Fixture notes ' . $state['version'],
            );
        }
    } elseif (preg_match('~\Areleases/[0-9]+/assets\z~D', $resource)) {
        $body = array();
    } else {
        $status = 404;
    }
    $json = json_encode($body);
    $validator = '"' . sha1($json) . '"';
    if ($status === 200 && $etag === $validator) {
        return array('status' => 304, 'body' => '', 'hasNext' => false, 'headers' => array('etag' => $validator));
    }
    return array('status' => $status, 'body' => $json, 'hasNext' => false, 'headers' => array('etag' => $validator));
}
