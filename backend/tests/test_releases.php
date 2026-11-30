<?php

require __DIR__ . '/test_content.php';
require __DIR__ . '/../private/src/release-service.php';

function releaseRecord($id, $tag, $date, $prerelease = false)
{
    return array(
        'id' => $id, 'tag_name' => $tag, 'name' => null,
        'published_at' => $date, 'prerelease' => $prerelease, 'draft' => false,
        'html_url' => 'https://github.com/Owner/Project/releases/tag/' . rawurlencode($tag),
        'body' => null,
    );
}

function commitRecord($id)
{
    $sha = sprintf('%040x', $id);
    return array(
        'sha' => $sha, 'html_url' => 'https://github.com/Owner/Project/commit/' . $sha,
        'commit' => array('message' => 'Commit ' . $id . "\nBody", 'committer' => array('date' => '2026-10-01T12:00:00Z')),
    );
}

function expectSnapshotExpired($callback)
{
    try {
        $callback();
    } catch (SnapshotExpired $expected) {
        return;
    }
    throw new RuntimeException('Snapshot should expire');
}

$transport = new FixtureTransport();
$transport->responses[$prefix] = array(200, array('private' => false, 'visibility' => 'public', 'default_branch' => 'main'));
$releasePath = $prefix . '/releases?per_page=100&page=';
$tagsPath = $prefix . '/tags?per_page=100&page=1';
$transport->responses[$tagsPath] = array(200, array(), false);
$first = releaseRecord(20, 'release/new', '2026-10-02T12:00:00Z', true);
$stable = releaseRecord(10, 'v1', '2026-10-01T12:00:00Z');
$draft = releaseRecord(99, 'draft', '2026-10-03T12:00:00Z');
$draft['draft'] = true;
// A short page with rel=next must not be treated as the end of the list.
$transport->responses[$releasePath . '1'] = array(200, array($stable), true);
$transport->responses[$releasePath . '2'] = array(200, array($first, $draft), false);
$transport->responses[$prefix . '/releases/20/assets?per_page=100&page=1'] = array(200, array(array(
    'name' => 'example.zip', 'state' => 'uploaded', 'size' => 12, 'content_type' => 'application/zip',
    'browser_download_url' => 'https://github.com/Owner/Project/releases/download/release/new/example.zip',
)), true);
$transport->responses[$prefix . '/releases/20/assets?per_page=100&page=2'] = array(200, array(array(
    'name' => 'plus file.zip', 'state' => 'uploaded', 'size' => 5, 'content_type' => null,
    'browser_download_url' => 'https://github.com/Owner/Project/releases/download/release%2fnew/plus%20file.zip',
)), false);
$transport->responses[$prefix . '/releases/10/assets?per_page=100&page=1'] = array(200, array(), false);
$client = new GitHubClient($transport);
$releases = new ReleaseService($client, 'Owner/Project');
$page = $releases->releasePage(1, null);
check(count($page['items']) === 2 && $page['items'][0]['tag'] === 'release/new', 'Release order or draft');
check(count($page['items'][0]['assets']) === 2 && $page['items'][0]['assets'][1]['name'] === 'plus file.zip', 'Asset pagination');
check($releases->latestStable($releases->releases())['tag'] === 'v1', 'Latest stable release');
expectSnapshotExpired(function () use ($releases) { $releases->releasePage(2, null); });
expectSnapshotExpired(function () use ($releases) { $releases->releasePage(2, str_repeat('a', 64)); });
$transport->responses[$prefix . '/releases/20/assets?per_page=100&page=1'][1][0]['browser_download_url'] = 'https://evil.example/asset.zip';
expectUnavailable(function () use ($releases) { $releases->releasePage(1, null); }, 'Invalid asset host must fail');
$transport->responses[$prefix . '/releases/20/assets?per_page=100&page=1'][1][0]['browser_download_url'] = 'https://github.com/Owner/Other/releases/download/release/new/example.zip';
expectUnavailable(function () use ($releases) { $releases->releasePage(1, null); }, 'Invalid asset repository must fail');

$newSha = str_repeat('a', 40);
$oldSha = str_repeat('b', 40);
$transport->responses[$prefix . '/git/ref/tags/release/new'] = array(200, array('object' => array('type' => 'commit', 'sha' => $newSha)));
$transport->responses[$prefix . '/git/ref/tags/v1'] = array(200, array('object' => array('type' => 'tag', 'sha' => str_repeat('c', 40))));
$transport->responses[$prefix . '/git/tags/' . str_repeat('c', 40)] = array(200, array('object' => array('type' => 'commit', 'sha' => $oldSha)));
$commits = array();
for ($i = 1; $i <= 12; $i++) {
    $commits[] = commitRecord($i);
}
$comparePath = $prefix . '/compare/' . $oldSha . '...' . $newSha . '?per_page=100&page=1';
$transport->responses[$comparePath] = array(200, array('status' => 'ahead', 'total_commits' => 12, 'commits' => $commits), false);
$historyPath = $prefix . '/commits?sha=' . $oldSha . '&per_page=100&page=1';
$transport->responses[$historyPath] = array(200, array(commitRecord(13)), false);
$patches = new ReleaseService(new GitHubClient($transport), 'Owner/Project');
$firstPage = $patches->patchPage(1, null);
check($firstPage['historyTruncated'] === false && $firstPage['pagination']['hasMore'] === true, 'Patch pagination');
check(count($firstPage['items'][0]['commits']) === 10 && $firstPage['items'][0]['continuesOnNext'], 'First continuation');
check($firstPage['items'][0]['commits'][0]['title'] === 'Commit 12', 'Compare order');
$secondPage = $patches->patchPage(2, $firstPage['pagination']['snapshot']);
check($secondPage['items'][0]['continuedFromPrevious'] && count($secondPage['items'][0]['commits']) === 2, 'Second continuation');
check($secondPage['items'][1]['previousTag'] === null && $secondPage['items'][1]['boundaryState'] === 'complete', 'Initial release history');
$transport->responses[$comparePath][1]['status'] = 'diverged';
expectSnapshotExpired(function () use ($patches, $firstPage) { $patches->patchPage(2, $firstPage['pagination']['snapshot']); });
$diverged = $patches->patchPage(1, null);
check($diverged['items'][0]['boundaryState'] === 'unavailable', 'Diverged boundary');
$transport->responses[$prefix . '/git/ref/tags/release/new'] = array(404, array());
$missing = $patches->patchPage(1, null);
check($missing['items'][0]['boundaryState'] === 'unavailable', 'Missing tag boundary');

$transport->responses[$prefix . '/git/ref/tags/release/new'] = array(200, array('object' => array('type' => 'commit', 'sha' => $newSha)));
$transport->responses[$comparePath] = array(200, array('status' => 'ahead', 'total_commits' => 301, 'commits' => array(commitRecord(1))), true);
$transport->responses[$prefix . '/compare/' . $oldSha . '...' . $newSha . '?per_page=100&page=2'] = array(200, array('status' => 'ahead', 'total_commits' => 301, 'commits' => array()), false);
$partial = $patches->patchPage(1, null);
check($partial['items'][0]['boundaryState'] === 'truncated', 'Incomplete compare must be marked truncated');

$windowTransport = new FixtureTransport();
$windowTransport->responses[$prefix] = array(200, array('private' => false, 'default_branch' => 'main'));
$windowTransport->responses[$tagsPath] = array(404, array());
$windowReleases = array();
for ($i = 1; $i <= 9; $i++) {
    $tag = 'v' . $i;
    $windowReleases[] = releaseRecord($i, $tag, sprintf('2026-10-%02dT12:00:00Z', $i));
    $windowTransport->responses[$prefix . '/git/ref/tags/' . $tag] = array(200, array('object' => array('type' => 'commit', 'sha' => $newSha)));
}
$windowTransport->responses[$releasePath . '1'] = array(200, $windowReleases, false);
$windowService = new ReleaseService(new GitHubClient($windowTransport), 'Owner/Project');
$window = $windowService->patchPage(1, null);
check($window['historyTruncated'] === true && count($window['items']) === 8, 'Patch history window');
check($window['items'][7]['previousTag'] === 'v1' && $window['items'][7]['boundaryState'] === 'complete', 'Sentinel release boundary');

$latestTransport = new FixtureTransport();
$latestTransport->responses[$prefix] = array(200, array('private' => false, 'default_branch' => 'main'));
$latestTransport->responses[$prefix . '/releases/latest'] = array(200, $stable);
$latestService = new ReleaseService(new GitHubClient($latestTransport), 'Owner/Project');
check($latestService->githubLatestStable()['tag'] === 'v1', 'GitHub latest stable');
check(count($latestTransport->paths) === 2 && !in_array($releasePath . '1', $latestTransport->paths, true), 'Latest must not list releases');
$latestTransport->responses[$prefix . '/releases/latest'] = array(404, array());
check($latestService->githubLatestStable() === null, 'No latest stable release');
$latestTransport->responses[$prefix . '/releases/latest'] = array(200, $first);
expectUnavailable(function () use ($latestService) { $latestService->githubLatestStable(); }, 'Latest cannot be a prerelease');
$untrusted = $stable;
$untrusted['html_url'] = 'https://evil.example/release';
$latestTransport->responses[$prefix . '/releases/latest'] = array(200, $untrusted);
expectUnavailable(function () use ($latestService) { $latestService->githubLatestStable(); }, 'Latest URL must match repository');
echo "Release fixture tests passed\n";
