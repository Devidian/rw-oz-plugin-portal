<?php

/** Applies the portal freshness and pagination contract to normalized GitHub reads. */
class CachedContent
{
    private $catalog;
    private $slug;
    private $cache;
    private $generation;
    private $policies;
    private $identity;
    private $content;
    private $releases;

    public function __construct($catalog, $slug, $cache, $generation, $policies, $githubToken)
    {
        $this->catalog = $catalog;
        $this->slug = $slug;
        $this->cache = $cache;
        $this->generation = $generation;
        $this->policies = $policies;

        $repository = $catalog->repository($slug);
        $transport = new GitHubTransport($repository === null ? null : $githubToken);
        $quotaScope = $transport->quotaScope();
        $identity = array('portal-content-v1', $repository, $catalog->find($slug), $quotaScope);
        foreach (array('overview', 'installation', 'readme', 'metadata') as $type) {
            $identity[] = $catalog->path($slug, $type);
        }
        $this->identity = hash('sha256', json_encode($identity));
        $client = new GitHubClient($cache === null
            ? $transport
            : new CachedGitHubTransport($transport, $cache, $generation, $quotaScope));
        $this->content = new ContentService($client, $catalog);
        $this->releases = new ReleaseService($client, $repository);
    }

    private function cached($key, $policy, $fetch, $accept = null)
    {
        if ($this->cache === null) {
            return array('data' => $fetch(), 'updatedAt' => null, 'stale' => false);
        }
        $limits = $this->policies[$policy];
        return $this->cache->remember($this->identity . ':' . $key, $this->generation,
            $limits['ttl'], $limits['maxStale'], $fetch, $accept);
    }

    public function project()
    {
        $slugs = array_column($this->catalog->all(), 'slug');
        sort($slugs, SORT_STRING);
        $metadata = $this->cached('project:' . implode(',', $slugs), 'project', function () {
            return $this->content->project($this->slug);
        });
        if ($this->cache === null) {
            return $metadata;
        }
        try {
            $stable = $this->cached('github-latest-stable-v2', 'releases', function () {
                return $this->releases->githubLatestStable();
            });
            $metadata['data']['latestStableRelease'] = $stable['data'];
            $metadata['updatedAt'] = min($metadata['updatedAt'], $stable['updatedAt']);
            $metadata['stale'] = $metadata['stale'] || $stable['stale'];
        } catch (UpstreamUnavailable $error) {
            error_log('Portal API: release summary unavailable');
        }
        return $metadata;
    }

    public function document($type)
    {
        return $this->cached('document:' . $type, 'document', function () use ($type) {
            return $this->content->document($this->slug, $type);
        });
    }

    public function page($resource, $page, $snapshot)
    {
        if ($resource === 'patchnotes') {
            $history = $this->cached('patch-history-v2', 'patchnotes', function () {
                return $this->releases->patchHistory();
            });
            $history['data'] = $this->releases->patchPageFromHistory($history['data'], $page, $snapshot);
            return $history;
        }
        $headline = $this->cachedReleasePage(1, null);
        $current = $headline['data']['pagination']['snapshot'];
        if ($snapshot !== null && !hash_equals($current, $snapshot)) {
            throw new SnapshotExpired('Snapshot expired');
        }
        if ($page === 1) {
            return $headline;
        }
        if (!$headline['data']['pagination']['hasMore']
            || ($page - 1) * ReleaseService::PAGE_SIZE >= ReleaseService::RELEASE_LIMIT) {
            $headline['data']['items'] = array();
            $headline['data']['pagination']['page'] = $page;
            $headline['data']['pagination']['hasMore'] = false;
            return $headline;
        }
        $result = $this->cachedReleasePage($page, $current);
        $result['stale'] = $result['stale'] || $headline['stale'];
        $result['updatedAt'] = min($result['updatedAt'], $headline['updatedAt']);
        return $result;
    }

    private function cachedReleasePage($page, $snapshot)
    {
        $accept = $snapshot === null ? null : function ($data) use ($snapshot) {
            return isset($data['pagination']['snapshot']) && is_string($data['pagination']['snapshot'])
                && hash_equals($snapshot, $data['pagination']['snapshot']);
        };

        return $this->cached('releases:' . $page, 'releases', function () use ($page, $snapshot) {
            return $this->releases->releasePage($page, $snapshot);
        }, $accept);
    }
}
