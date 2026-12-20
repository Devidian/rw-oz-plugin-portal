<?php

require __DIR__ . '/../private/src/project-catalog.php';
require __DIR__ . '/../private/src/github-client.php';
require __DIR__ . '/../private/src/content-service.php';

class FixtureTransport
{
    public $responses = array();
    public $paths = array();

    public function get($path)
    {
        $this->paths[] = $path;
        if (!isset($this->responses[$path])) {
            throw new RuntimeException('Unplanned request: ' . $path);
        }
        $response = $this->responses[$path];
        $result = array('status' => $response[0], 'body' => json_encode($response[1]));
        if (isset($response[2])) {
            $result['hasNext'] = $response[2];
        }
        return $result;
    }
}

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectUnavailable($callback, $message)
{
    try {
        $callback();
    } catch (UpstreamUnavailable $expected) {
        return;
    }
    throw new RuntimeException($message);
}

function encodedFile($text)
{
    return array('type' => 'file', 'encoding' => 'base64', 'content' => base64_encode($text));
}

$sha = str_repeat('a', 40);
$prefix = '/repos/Owner/Project';
$catalog = new ProjectCatalog(array(
    array('slug' => 'plugin', 'displayName' => 'Plugin', 'summary' => null, 'example' => false, 'repository' => 'Owner/Project'),
    array('slug' => 'tools', 'displayName' => 'Tools', 'summary' => null, 'example' => false),
));
$transport = new FixtureTransport();
$client = new GitHubClient($transport);
$service = new ContentService($client, $catalog);
$transport->responses[$prefix] = array(200, array('private' => false, 'visibility' => 'public', 'default_branch' => 'feature/branch'));
$transport->responses[$prefix . '/branches/feature%2Fbranch'] = array(200, array('commit' => array('sha' => $sha)));
$overview = $prefix . '/contents/docs/overview.md?ref=' . $sha;
$readme = $prefix . '/contents/README.md?ref=' . $sha;
$metadata = $prefix . '/contents/oz-plugin.json?ref=' . $sha;
$installation = $prefix . '/contents/docs/installation.md?ref=' . $sha;

$transport->responses[$overview] = array(404, array());
$transport->responses[$readme] = array(200, encodedFile('# Readme'));
$document = $service->document('plugin', 'overview');
check($document['state'] === 'available' && $document['sourceType'] === 'readme', 'Overview fallback failed');
check($document['ref'] === $sha && $document['sourceUrl'] === 'https://github.com/Owner/Project/blob/' . $sha . '/README.md', 'Source URL or commit mismatch');
$transport->responses[$installation] = array(404, array());
check($service->document('plugin', 'installation')['state'] === 'missing', 'Confirmed missing document');
$transport->responses[$overview] = array(403, array());
expectUnavailable(function () use ($service) { $service->document('plugin', 'overview'); }, 'Forbidden overview must not fall back');
$transport->responses[$prefix] = array(404, array());
expectUnavailable(function () use ($service) { $service->document('plugin', 'readme'); }, 'Missing repository must be unavailable');
$transport->responses[$prefix] = array(401, array());
expectUnavailable(function () use ($service) { $service->document('plugin', 'readme'); }, 'Unauthorized repository must be unavailable');
$transport->responses[$prefix] = array(200, array('private' => true, 'visibility' => 'private', 'default_branch' => 'main'));
expectUnavailable(function () use ($service) { $service->document('plugin', 'readme'); }, 'Private repository must be unavailable');
$transport->responses[$prefix] = array(200, array('private' => false, 'visibility' => 'internal', 'default_branch' => 'main'));
expectUnavailable(function () use ($service) { $service->document('plugin', 'readme'); }, 'Non-public visibility must be unavailable');
$transport->responses[$prefix] = array(200, array('private' => false, 'default_branch' => 'main', 'has_issues' => true, 'has_discussions' => 'true'));
$transport->responses[$prefix . '/branches/main'] = array(200, array('commit' => array('sha' => $sha)));
$transport->responses[$metadata] = array(200, encodedFile(json_encode(array(
    'schemaVersion' => 1, 'status' => 'active', 'displayName' => 'Override', 'summary' => 'Valid summary',
    'compatibility' => array('game' => 'Game', 'gameVersions' => array(), 'javaVersions' => null),
    'dependencies' => array(
        array('project' => 'tools', 'versionConstraint' => null, 'required' => true),
        array('project' => 'unknown', 'required' => false),
    ),
))));
$project = $service->project('plugin');
check($project['hasIssues'] && !$project['hasDiscussions'], 'Only explicit boolean flags enable actions');
unset($transport->responses[$prefix][1]['has_issues']);
$transport->responses[$prefix][1]['has_discussions'] = true;
$other = $service->project('plugin');
check(!$other['hasIssues'] && $other['hasDiscussions'], 'Independent repository features');
check($project['repositoryUrl'] === 'https://github.com/Owner/Project', 'Repository URL');
check($project['displayName'] === 'Plugin' && $project['summary'] === 'Valid summary', 'Metadata precedence');
check($project['dependencies'][0]['resolved'] === true && $project['dependencies'][1]['resolved'] === false, 'Dependency resolution');
check($project['compatibility']['gameVersions'] === array() && $project['latestStableRelease'] === null, 'Metadata defaults');
$transport->responses[$metadata] = array(404, array());
check($service->project('plugin')['dependencies'] === null, 'Missing metadata stays unknown');
$transport->responses[$metadata] = array(200, encodedFile('{"schemaVersion":2}'));
$invalid = $service->project('plugin');
check($invalid['status'] === null && $invalid['dependencies'] === null, 'Unknown schema must be discarded');
$transport->responses[$metadata] = array(200, encodedFile('{"schemaVersion":1,"status":"active","displayName":123}'));
$invalid = $service->project('plugin');
check($invalid['status'] === null && $invalid['summary'] === null, 'Invalid metadata must be discarded atomically');
$transport->responses[$readme] = array(200, array('type' => 'file', 'encoding' => 'base64', 'content' => '@@bad'));
expectUnavailable(function () use ($service) { $service->document('plugin', 'readme'); }, 'Invalid content');

$overrideCatalog = new ProjectCatalog(array(array(
    'slug' => 'override', 'displayName' => 'Override', 'summary' => null, 'example' => false,
    'repository' => 'Owner/Project',
    'paths' => array(
        'overview' => 'guide/overview.md',
        'readme' => 'guide/README deutsch.md',
        'installation' => 'guide/install.md',
        'metadata' => 'config/plugin.json',
    ),
)));
$overrideService = new ContentService($client, $overrideCatalog);
$transport->responses[$prefix . '/contents/guide/overview.md?ref=' . $sha] = array(404, array());
$transport->responses[$prefix . '/contents/guide/README%20deutsch.md?ref=' . $sha] = array(200, encodedFile('# Override'));
$transport->responses[$prefix . '/contents/guide/install.md?ref=' . $sha] = array(200, encodedFile('# Install'));
$transport->responses[$prefix . '/contents/config/plugin.json?ref=' . $sha] = array(200, encodedFile('{"schemaVersion":1,"status":"active"}'));
$overrideDocument = $overrideService->document('override', 'overview');
check($overrideDocument['sourcePath'] === 'guide/README deutsch.md', 'Fallback must use configured README');
check($overrideDocument['sourceUrl'] === 'https://github.com/Owner/Project/blob/' . $sha . '/guide/README%20deutsch.md', 'Encoded override source URL');
check($overrideService->document('override', 'installation')['markdown'] === '# Install', 'Configured installation path');
check($overrideService->project('override')['status'] === 'active', 'Configured metadata path');
check($catalog->path('plugin', 'metadata') === 'oz-plugin.json', 'Default metadata path');

foreach (array('', '/file', 'file/', 'dir//file', './file', '../file', 'dir/../file', 'a?b', 'a#b', 'a%2Fb', "a\nb", "a\\b", str_repeat('x', 256)) as $invalidPath) {
    $invalidProject = array('slug' => 'invalid', 'displayName' => 'Invalid', 'summary' => null, 'example' => false, 'paths' => array('overview' => $invalidPath));
    try {
        new ProjectCatalog(array($invalidProject));
        throw new Exception('Invalid path accepted: ' . $invalidPath);
    } catch (RuntimeException $expected) {
        // Rejected at configuration load.
    }
}
foreach (array(null, 'bad', array('unknown' => 'file.md')) as $invalidPaths) {
    $invalidProject = array('slug' => 'invalid', 'displayName' => 'Invalid', 'summary' => null, 'example' => false, 'paths' => $invalidPaths);
    try {
        new ProjectCatalog(array($invalidProject));
        throw new Exception('Invalid paths map accepted');
    } catch (RuntimeException $expected) {
        // Rejected at configuration load.
    }
}
echo "Content fixture tests passed\n";
