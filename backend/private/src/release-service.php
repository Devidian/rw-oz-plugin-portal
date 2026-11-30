<?php

class SnapshotExpired extends RuntimeException
{
}

/** Release and history reads are bounded until a persistent cache is available. */
class ReleaseService
{
    const PAGE_SIZE = 10;
    const RELEASE_LIMIT = 400;
    const PATCH_RELEASE_LIMIT = 8;
    const COMMIT_LIMIT = 300;
    private $client;
    private $repository;
    private $prefix;

    public function __construct($client, $repository)
    {
        $this->client = $client;
        $this->repository = $repository;
        $this->prefix = $repository === null ? null
            : '/repos/' . implode('/', array_map('rawurlencode', explode('/', $repository)));
    }

    private function isList($items)
    {
        return is_array($items) && array_values($items) === $items;
    }

    private function timestamp($value)
    {
        return is_string($value)
            && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/D', $value)
            && strtotime($value) !== false;
    }

    private function validTag($tag)
    {
        return is_string($tag) && $tag !== '' && strlen($tag) <= 255
            && strpos($tag, '..') === false && strpos($tag, '@{') === false
            && !preg_match('/[\x00-\x20\x7f~^:?*\[\\\\]/', $tag)
            && $tag[0] !== '/' && substr($tag, -1) !== '/'
            && strpos($tag, '//') === false;
    }

    private function githubUrl($value, $suffix)
    {
        if (!is_string($value) || preg_match('/%(?![0-9a-f]{2})/i', $value)) {
            return false;
        }
        $parts = parse_url($value);
        return is_array($parts) && isset($parts['scheme'], $parts['host'], $parts['path'])
            && $parts['scheme'] === 'https' && strtolower($parts['host']) === 'github.com'
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
            && !isset($parts['query']) && !isset($parts['fragment'])
            && rawurldecode($parts['path']) === '/' . $this->repository . rawurldecode($suffix);
    }

    private function more($count)
    {
        $hasNext = $this->client->hasNext();
        return $hasNext === null ? $count === 100 : $hasNext;
    }

    private function normalizeRelease($release)
    {
        if (!is_array($release) || !isset($release['draft']) || !is_bool($release['draft'])) {
            throw new UpstreamUnavailable('Invalid release');
        }
        if ($release['draft']) {
            return null;
        }
        if (!isset($release['id'], $release['tag_name'], $release['published_at'], $release['prerelease'], $release['html_url'])
            || !is_int($release['id']) || $release['id'] < 1
            || !$this->validTag($release['tag_name'])
            || !$this->timestamp($release['published_at']) || !is_bool($release['prerelease'])
            || !$this->githubUrl($release['html_url'], '/releases/tag/' . rawurlencode($release['tag_name']))
            || (isset($release['name']) && !is_string($release['name']))
            || (isset($release['body']) && !is_string($release['body']))) {
            throw new UpstreamUnavailable('Invalid published release');
        }
        return array(
            'id' => (string) $release['id'],
            'tag' => $release['tag_name'],
            'name' => isset($release['name']) ? $release['name'] : null,
            'publishedAt' => $release['published_at'],
            'prerelease' => $release['prerelease'],
            'bodyMarkdown' => isset($release['body']) && trim($release['body']) !== '' ? $release['body'] : null,
            'url' => $release['html_url'],
        );
    }

    public function releases()
    {
        if ($this->repository === null) {
            return array();
        }
        $this->client->ensurePublic($this->repository);
        $releases = array();
        for ($page = 1; $page <= 5; $page++) {
            $batch = $this->client->api($this->prefix . '/releases?per_page=100&page=' . $page);
            if (!$this->isList($batch) || count($batch) > 100) {
                throw new UpstreamUnavailable('Invalid releases page');
            }
            foreach ($batch as $release) {
                $normalized = $this->normalizeRelease($release);
                if ($normalized === null) {
                    continue;
                }
                $releases[] = $normalized;
                if (count($releases) > self::RELEASE_LIMIT) {
                    throw new UpstreamUnavailable('Release limit exceeded');
                }
            }
            if (!$this->more(count($batch))) {
                break;
            }
            if ($page === 5) {
                throw new UpstreamUnavailable('Release page limit exceeded');
            }
        }
        usort($releases, function ($a, $b) {
            $date = strcmp($b['publishedAt'], $a['publishedAt']);
            if ($date !== 0) {
                return $date;
            }
            $length = strlen($b['id']) - strlen($a['id']);
            return $length !== 0 ? $length : strcmp($b['id'], $a['id']);
        });
        $ids = array();
        foreach ($releases as $release) {
            if (isset($ids[$release['id']])) {
                throw new UpstreamUnavailable('Duplicate release');
            }
            $ids[$release['id']] = true;
        }
        return $releases;
    }

    public function latestStable($releases)
    {
        foreach ($releases as $release) {
            if (!$release['prerelease']) {
                return $this->summary($release);
            }
        }
        return null;
    }

    /** GitHub identifies the repository's latest full release, which can differ from publication order. */
    public function githubLatestStable()
    {
        if ($this->repository === null) {
            return null;
        }
        $this->client->ensurePublic($this->repository);
        $record = $this->client->api($this->prefix . '/releases/latest', true);
        if ($record === null) {
            return null;
        }
        $release = $this->normalizeRelease($record);
        if ($release === null || $release['prerelease']) {
            throw new UpstreamUnavailable('Invalid latest stable release');
        }
        return $this->summary($release);
    }

    private function summary($release)
    {
        return array('tag' => $release['tag'], 'publishedAt' => $release['publishedAt'], 'url' => $release['url']);
    }

    private function assets($release)
    {
        $assets = array();
        for ($page = 1; $page <= 4; $page++) {
            $batch = $this->client->api($this->prefix . '/releases/' . $release['id'] . '/assets?per_page=100&page=' . $page);
            if (!$this->isList($batch) || count($batch) > 100) {
                throw new UpstreamUnavailable('Invalid assets page');
            }
            foreach ($batch as $asset) {
                if (!is_array($asset) || !isset($asset['name'], $asset['state'], $asset['browser_download_url'], $asset['size'])
                    || !is_string($asset['name']) || $asset['name'] === '' || strlen($asset['name']) > 255
                    || $asset['name'] === '.' || $asset['name'] === '..'
                    || strpbrk($asset['name'], "/\\") !== false || preg_match('/[\x00-\x1f\x7f]/', $asset['name'])
                    || !is_string($asset['state']) || !is_int($asset['size']) || $asset['size'] < 0
                    || (isset($asset['content_type']) && !is_string($asset['content_type']))
                    || !$this->githubUrl($asset['browser_download_url'], '/releases/download/' . rawurlencode($release['tag']) . '/' . rawurlencode($asset['name']))) {
                    throw new UpstreamUnavailable('Invalid release asset');
                }
                if ($asset['state'] !== 'uploaded') {
                    continue;
                }
                $assets[] = array(
                    'name' => $asset['name'], 'url' => $asset['browser_download_url'],
                    'sizeBytes' => $asset['size'], 'contentType' => isset($asset['content_type']) ? $asset['content_type'] : null,
                );
                if (count($assets) > 300) {
                    throw new UpstreamUnavailable('Asset limit exceeded');
                }
            }
            if (!$this->more(count($batch))) {
                break;
            }
            if ($page === 4) {
                throw new UpstreamUnavailable('Asset page limit exceeded');
            }
        }
        return $assets;
    }

    private function snapshot($resource, $items)
    {
        return hash('sha256', json_encode(array($this->repository, $resource, $items)));
    }

    private function validateSnapshot($page, $provided, $current)
    {
        if (($page > 1 && $provided === null) || ($provided !== null && !hash_equals($current, $provided))) {
            throw new SnapshotExpired('Snapshot expired');
        }
    }

    public function releasePage($page, $provided)
    {
        $releases = $this->releases();
        $snapshot = $this->snapshot('releases', $releases);
        $this->validateSnapshot($page, $provided, $snapshot);
        $items = array_slice($releases, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        foreach ($items as &$release) {
            $release['assets'] = $this->assets($release);
        }
        unset($release);
        return array(
            'items' => $items,
            'pagination' => array('page' => $page, 'pageSize' => self::PAGE_SIZE,
                'hasMore' => $page * self::PAGE_SIZE < count($releases), 'snapshot' => $snapshot),
        );
    }

    private function tagCommit($tag)
    {
        if (!$this->validTag($tag)) {
            return null;
        }
        $encodedTag = implode('/', array_map('rawurlencode', explode('/', $tag)));
        $ref = $this->client->api($this->prefix . '/git/ref/tags/' . $encodedTag, true);
        if ($ref === null || !isset($ref['object']) || !is_array($ref['object'])) {
            return null;
        }
        $object = $ref['object'];
        for ($i = 0; $i < 5; $i++) {
            if (!isset($object['type'], $object['sha']) || !is_string($object['sha'])
                || !preg_match('/\A[0-9a-f]{40}\z/D', $object['sha'])) {
                return null;
            }
            if ($object['type'] === 'commit') {
                return $object['sha'];
            }
            if ($object['type'] !== 'tag') {
                return null;
            }
            $tagObject = $this->client->api($this->prefix . '/git/tags/' . $object['sha'], true);
            if ($tagObject === null || !isset($tagObject['object']) || !is_array($tagObject['object'])) {
                return null;
            }
            $object = $tagObject['object'];
        }
        return null;
    }

    private function commit($record)
    {
        if (!is_array($record) || !isset($record['sha'], $record['commit']['message'], $record['commit']['committer']['date'], $record['html_url'])
            || !is_string($record['sha']) || !preg_match('/\A[0-9a-f]{40}\z/D', $record['sha'])
            || !is_string($record['commit']['message']) || !$this->timestamp($record['commit']['committer']['date'])
            || !$this->githubUrl($record['html_url'], '/commit/' . $record['sha'])) {
            throw new UpstreamUnavailable('Invalid commit');
        }
        $title = strtok($record['commit']['message'], "\r\n");
        return array(
            'sha' => $record['sha'], 'shortSha' => substr($record['sha'], 0, 7),
            'title' => $title === false ? '' : $title,
            'date' => $record['commit']['committer']['date'], 'url' => $record['html_url'],
        );
    }

    private function boundary($base, $head)
    {
        if ($head === null || ($base === false)) {
            return array('unavailable', array());
        }
        if ($base !== null && $base === $head) {
            return array('complete', array());
        }
        $records = array();
        $total = null;
        for ($page = 1; $page <= 3; $page++) {
            if ($base === null) {
                $response = $this->client->api($this->prefix . '/commits?sha=' . $head . '&per_page=100&page=' . $page, true);
                if ($response === null) {
                    return array('unavailable', array());
                }
                $batch = $response;
            } else {
                $response = $this->client->api($this->prefix . '/compare/' . $base . '...' . $head . '?per_page=100&page=' . $page, true);
                if ($response === null || !isset($response['status'])
                    || !in_array($response['status'], array('ahead', 'identical'), true)) {
                    return array('unavailable', array());
                }
                if (!isset($response['total_commits'], $response['commits']) || !is_int($response['total_commits'])) {
                    throw new UpstreamUnavailable('Invalid compare response');
                }
                if ($total !== null && $total !== $response['total_commits']) {
                    throw new UpstreamUnavailable('Compare changed during pagination');
                }
                $total = $response['total_commits'];
                $batch = $response['commits'];
            }
            if (!$this->isList($batch) || count($batch) > 100) {
                throw new UpstreamUnavailable('Invalid commit page');
            }
            foreach ($batch as $commit) {
                $normalized = $this->commit($commit);
                if (isset($records[$normalized['sha']])) {
                    throw new UpstreamUnavailable('Duplicate commit');
                }
                $records[$normalized['sha']] = $normalized;
            }
            $hasMore = $this->more(count($batch));
            if (!$hasMore || ($total !== null && count($records) >= $total)) {
                break;
            }
        }
        $truncated = $total === null ? $hasMore : count($records) < $total;
        $commits = array_values($records);
        if ($base !== null) {
            $commits = array_reverse($commits);
        }
        return array($truncated ? 'truncated' : 'complete', $commits);
    }

    private function tagHeads($releases)
    {
        $heads = array();
        $unresolved = array();
        foreach ($releases as $index => $release) {
            $unresolved['tag:' . $release['tag']][] = $index;
            $heads[$index] = null;
        }
        for ($page = 1; $page <= 2 && $unresolved; $page++) {
            $tags = $this->client->api($this->prefix . '/tags?per_page=100&page=' . $page, true);
            if ($tags === null) {
                break;
            }
            if (!$this->isList($tags) || count($tags) > 100) {
                throw new UpstreamUnavailable('Invalid repository tags page');
            }
            foreach ($tags as $tag) {
                if (!isset($tag['name'], $tag['commit']['sha']) || !is_string($tag['name'])
                    || !is_string($tag['commit']['sha']) || !preg_match('/\A[0-9a-f]{40}\z/D', $tag['commit']['sha'])) {
                    continue;
                }
                $key = 'tag:' . $tag['name'];
                if (isset($unresolved[$key])) {
                    foreach ($unresolved[$key] as $index) {
                        $heads[$index] = $tag['commit']['sha'];
                    }
                    unset($unresolved[$key]);
                }
            }
            if (!$this->more(count($tags))) {
                break;
            }
        }
        foreach ($unresolved as $indices) {
            $commit = $this->tagCommit($releases[$indices[0]]['tag']);
            foreach ($indices as $index) {
                $heads[$index] = $commit;
            }
        }
        return $heads;
    }

    public function patchHistory()
    {
        $allReleases = $this->releases();
        $historyTruncated = count($allReleases) > self::PATCH_RELEASE_LIMIT;
        $releases = array_slice($allReleases, 0, self::PATCH_RELEASE_LIMIT);
        $heads = $this->tagHeads(array_slice($allReleases, 0, self::PATCH_RELEASE_LIMIT + 1));
        $groups = array();
        foreach ($releases as $index => $release) {
            $hasPrevious = isset($allReleases[$index + 1]);
            $base = $hasPrevious ? ($heads[$index + 1] === null ? false : $heads[$index + 1]) : null;
            $boundary = $this->boundary($base, $heads[$index]);
            $groups[] = array(
                'release' => $this->summary($release),
                'previousTag' => isset($allReleases[$index + 1]) ? $allReleases[$index + 1]['tag'] : null,
                'boundaryState' => $boundary[0], 'commits' => $boundary[1],
            );
        }
        return array('groups' => $groups, 'historyTruncated' => $historyTruncated);
    }

    public function patchPage($page, $provided)
    {
        return $this->patchPageFromHistory($this->patchHistory(), $page, $provided);
    }

    public function patchPageFromHistory($history, $page, $provided)
    {
        $groups = $history['groups'];
        $historyTruncated = $history['historyTruncated'];
        $snapshot = $this->snapshot('patchnotes', array($groups, $historyTruncated));
        $this->validateSnapshot($page, $provided, $snapshot);
        $flat = array();
        foreach ($groups as $groupIndex => $group) {
            if (count($group['commits']) === 0) {
                $flat[] = array($groupIndex, null);
            } else {
                foreach ($group['commits'] as $commitIndex => $commit) {
                    $flat[] = array($groupIndex, $commitIndex);
                }
            }
        }
        $offset = ($page - 1) * self::PAGE_SIZE;
        $window = array_slice($flat, $offset, self::PAGE_SIZE);
        $items = array();
        foreach ($window as $entry) {
            list($groupIndex, $commitIndex) = $entry;
            if (!isset($items[$groupIndex])) {
                $group = $groups[$groupIndex];
                $group['commits'] = array();
                $group['continuedFromPrevious'] = $commitIndex !== null && $commitIndex > 0;
                $group['continuesOnNext'] = false;
                $items[$groupIndex] = $group;
            }
            if ($commitIndex !== null) {
                $items[$groupIndex]['commits'][] = $groups[$groupIndex]['commits'][$commitIndex];
                $items[$groupIndex]['continuesOnNext'] = $commitIndex + 1 < count($groups[$groupIndex]['commits']);
            }
        }
        return array(
            'items' => array_values($items),
            'pagination' => array('page' => $page, 'pageSize' => self::PAGE_SIZE,
                'hasMore' => $offset + self::PAGE_SIZE < count($flat), 'snapshot' => $snapshot),
            'historyTruncated' => $historyTruncated,
        );
    }
}
