<?php

require __DIR__ . '/../private/src/github-client.php';
require __DIR__ . '/../private/src/cache-store.php';
require __DIR__ . '/../private/src/cache-directory.php';

function checkCache($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectCacheUnavailable($callback, $message)
{
    try {
        $callback();
    } catch (UpstreamUnavailable $error) {
        return $error;
    }
    throw new RuntimeException($message);
}

class CacheFixtureTransport
{
    public $responses = array();
    public $etags = array();
    public $calls = 0;

    public function get($path, $timeout = 15, $etag = null)
    {
        $this->calls++;
        $this->etags[] = $etag;
        if (!isset($this->responses[$path]) || count($this->responses[$path]) === 0) {
            throw new RuntimeException('Unplanned request');
        }
        $response = array_shift($this->responses[$path]);
        if ($response instanceof Exception) {
            throw $response;
        }
        return $response;
    }
}

$directory = sys_get_temp_dir() . '/oz-cache-test-' . getmypid() . '-' . mt_rand();
$store = new CacheStore($directory);
try {
    $token = 'fixture-token-for-headers-only';
    $authenticated = new GitHubTransport($token);
    $headers = new ReflectionMethod('GitHubTransport', 'requestHeaders');
    $headers->setAccessible(true);
    checkCache(in_array('Authorization: Bearer ' . $token, $headers->invoke($authenticated, '"fixture"'), true),
        'Configured token must be sent as a bearer header');
    checkCache(!in_array('Authorization: Bearer ' . $token, $headers->invoke(new GitHubTransport(), null), true),
        'Anonymous transport must not emit that bearer header');
    $invalidTokenRejected = false;
    try {
        new GitHubTransport("invalid\nvalue");
    } catch (RuntimeException $expected) {
        $invalidTokenRejected = true;
    }
    checkCache($invalidTokenRejected, 'GitHub token must be usable as a single header value');

    $public = $directory . '/public';
    $private = $directory . '/private-cache';
    mkdir($public, 0700);
    try {
        $rejected = false;
        try {
            portalCacheDirectory($public . '/cache', $public, $public);
        } catch (RuntimeException $expected) {
            $rejected = true;
        }
        checkCache($rejected && !file_exists($public . '/cache'), 'Public storage must be rejected before creation');
        checkCache(portalCacheDirectory($private, $public, $public) === $private
            && (fileperms($private) & 0777) === 0700, 'Private storage permissions');
    } finally {
        if (is_dir($private)) {
            rmdir($private);
        }
        rmdir($public);
    }
    $calls = 0;
    $fetch = function ($old) use (&$calls) { $calls++; return array('value' => 'good'); };
    $first = $store->remember('catalog', 'one', 60, 3600, $fetch);
    $fresh = $store->remember('catalog', 'one', 60, 3600, $fetch);
    checkCache(!$first['stale'] && !$fresh['stale'] && $calls === 1, 'Fresh cache reuse');
    checkCache($first['updatedAt'] === $fresh['updatedAt'], 'Cached timestamp');

    $store->remember('slot-one', 'one', 60, 600, function () { return 'first'; }, null, 1);
    $store->remember('slot-two', 'one', 60, 600, function ($old) {
        checkCache($old === null, 'A colliding slot must not supply another key as its validator');
        return 'second';
    }, null, 1);
    $slot = $store->remember('slot-one', 'one', 60, 600, function ($old) {
        checkCache($old === null, 'A replaced slot must miss');
        return 'reloaded';
    }, null, 1);
    checkCache($slot['data'] === 'reloaded' && count(glob($directory . '/bounded-1-*')) === 2,
        'Raw slot and its lock remain bounded');

    $changed = $store->remember('catalog', 'two', 60, 3600, function ($old) use (&$calls) {
        $calls++;
        checkCache($old['value'] === 'good', 'Generation should retain previous data');
        return array('value' => 'new');
    });
    checkCache($changed['data']['value'] === 'new' && $calls === 2, 'Generation invalidation');
    $stale = $store->remember('catalog', 'three', 60, 3600, function () { throw new UpstreamUnavailable('outage', 20); });
    checkCache($stale['stale'] && $stale['data']['value'] === 'new' && $stale['retryAfter'] === 20, 'Stale fallback');
    $staleAgain = $store->remember('catalog', 'three', 60, 3600, function () { throw new RuntimeException('Cooldown ignored'); });
    checkCache($staleAgain['stale'] && $staleAgain['retryAfter'] > 0, 'Cooldown stale response');
    $rejected = function ($data) { return false; };
    $error = expectCacheUnavailable(function () use ($store, $rejected) {
        $store->remember('catalog', 'three', 60, 3600, function () { return null; }, $rejected);
    }, 'Rejected cached snapshot must fail during cooldown');
    checkCache($error->retryAfter() > 0, 'Cooldown retry metadata');

    $cold = 0;
    expectCacheUnavailable(function () use ($store, &$cold) {
        $store->remember('cold', 'one', 10, 100, function () use (&$cold) { $cold++; throw new UpstreamUnavailable('down', 15); });
    }, 'Cold failure must propagate');
    expectCacheUnavailable(function () use ($store, &$cold) {
        $store->remember('cold', 'one', 10, 100, function () use (&$cold) { $cold++; return 'unexpected'; });
    }, 'Cold cooldown must propagate');
    checkCache($cold === 1, 'Cold failures must be cooled down');

    $expiredPath = $directory . '/' . hash('sha256', 'expired') . '.json';
    file_put_contents($expiredPath, json_encode(array('generation' => 'one', 'data' => 'old', 'updated' => time() - 200, 'retryAt' => 0)));
    expectCacheUnavailable(function () use ($store) {
        $store->remember('expired', 'one', 1, 20, function () { throw new UpstreamUnavailable('down'); });
    }, 'Expired stale data must not be served');
    $store->remember('expires-during-fetch', 'one', 60, 1, function () { return 'old'; });
    expectCacheUnavailable(function () use ($store) {
        $store->remember('expires-during-fetch', 'two', 60, 1, function () {
            sleep(2);
            throw new UpstreamUnavailable('slow outage');
        });
    }, 'Data exceeding maxStale during fetch must not be served');
    file_put_contents($directory . '/' . hash('sha256', 'corrupt') . '.json', '{bad');
    checkCache($store->remember('corrupt', 'one', 60, 600, function () { return 'fixed'; })['data'] === 'fixed', 'Corrupt cache recovery');

    $store->remember('busy', 'one', 60, 600, function () { return 'prior'; });
    $busyLock = fopen($directory . '/' . hash('sha256', 'busy') . '.json.lock', 'c');
    flock($busyLock, LOCK_EX);
    $busy = $store->remember('busy', 'two', 60, 600, function () { throw new RuntimeException('Lock ignored'); });
    checkCache($busy['stale'] && $busy['data'] === 'prior', 'Lock contention returns eligible stale data');
    flock($busyLock, LOCK_UN);
    fclose($busyLock);

    $transport = new CacheFixtureTransport();
    $path = '/repos/Owner/Project';
    $transport->responses[$path] = array(
        array('status' => 200, 'body' => '{"value":1}', 'hasNext' => true, 'headers' => array('etag' => '"abc"')),
        array('status' => 304, 'body' => '', 'hasNext' => false, 'headers' => array()),
        new UpstreamUnavailable('offline', 7),
    );
    $cached = new CachedGitHubTransport($transport, $store, 'v1');
    $one = $cached->get($path);
    $two = $cached->get($path);
    checkCache($one['body'] === $two['body'] && $two['hasNext'] === true, '304 preserves body and pagination');
    checkCache($transport->etags === array(null, '"abc"'), 'Conditional ETag sent');
    $error = expectCacheUnavailable(function () use ($cached, $path) { $cached->get($path); }, 'Raw stale data must not escape');
    checkCache($error->retryAfter() === 7, 'Raw failure retry metadata');
    expectCacheUnavailable(function () use ($cached, $path) { $cached->get($path); }, 'Raw cooldown should throw');
    checkCache($transport->calls === 3, 'Raw cooldown suppresses retry');

    $missingPath = '/repos/Owner/Missing';
    $transport->responses[$missingPath] = array(array('status' => 404, 'body' => '{}', 'hasNext' => false, 'headers' => array()));
    checkCache($cached->get($missingPath)['status'] === 404, '404 propagates without caching');

    $immutablePath = '/repos/Owner/Project/contents/README.md?ref=' . str_repeat('a', 40);
    $transport->responses[$immutablePath] = array(
        array('status' => 200, 'body' => '{"immutable":true}', 'hasNext' => false, 'headers' => array('etag' => '"immutable"')),
        array('status' => 304, 'body' => '', 'hasNext' => false, 'headers' => array()),
    );
    $before = $transport->calls;
    $firstImmutable = $cached->get($immutablePath);
    checkCache($cached->get($immutablePath) === $firstImmutable && $transport->calls === $before + 1, 'Pinned content must reuse fresh raw cache');
    $newGeneration = new CachedGitHubTransport($transport, $store, 'v2');
    checkCache($newGeneration->get($immutablePath) === $firstImmutable && $transport->calls === $before + 2,
        'Refresh generation must revalidate pinned content');
    checkCache(end($transport->etags) === '"immutable"', 'Generation refresh retains ETag');
    $comparePath = '/repos/Owner/Project/compare/' . str_repeat('b', 40) . '...' . str_repeat('c', 40)
        . '?per_page=100&page=1';
    $transport->responses[$comparePath] = array(
        array('status' => 200, 'body' => '{"commits":[]}', 'hasNext' => true),
    );
    $before = $transport->calls;
    $comparison = $cached->get($comparePath);
    checkCache($comparison['hasNext'] && $cached->get($comparePath) === $comparison
        && $transport->calls === $before + 1, 'Pinned comparisons preserve pagination without refetching');

    $ratePath = '/repos/Owner/Rate';
    $otherPath = '/repos/Owner/Other';
    $transport->responses[$ratePath] = array(array('status' => 429, 'body' => '{}', 'hasNext' => false, 'headers' => array('retry-after' => '30')));
    $error = expectCacheUnavailable(function () use ($cached, $ratePath) { $cached->get($ratePath); }, '429 must fail');
    checkCache($error->retryAfter() === 30, '429 retry value');
    $before = $transport->calls;
    $error = expectCacheUnavailable(function () use ($cached, $otherPath) { $cached->get($otherPath); }, 'Global rate cooldown');
    checkCache($transport->calls === $before && $error->retryAfter() > 0, 'Rate limit applies across keys');
    $transport->responses[$otherPath] = array(array('status' => 200, 'body' => '{}', 'hasNext' => false));
    $credentialScope = new CachedGitHubTransport($transport, $store, 'v1', $authenticated->quotaScope());
    checkCache($credentialScope->get($otherPath)['status'] === 200 && $transport->calls === $before + 1,
        'Anonymous rate limit must not block a separately configured credential');

    $rateStore = new CacheStore($directory . '/primary');
    $rateTransport = new CacheFixtureTransport();
    $rateTransport->responses[$ratePath] = array(array('status' => 403, 'body' => '{}', 'hasNext' => false,
        'headers' => array('x-ratelimit-remaining' => '0', 'x-ratelimit-reset' => (string) (time() + 600))));
    $rateCached = new CachedGitHubTransport($rateTransport, $rateStore, 'v1');
    $error = expectCacheUnavailable(function () use ($rateCached, $ratePath) { $rateCached->get($ratePath); }, '403 primary rate limit');
    checkCache($error->retryAfter() >= 598, 'Primary limit must respect reset time');
    foreach (glob($directory . '/primary/*') as $file) {
        unlink($file);
    }
    rmdir($directory . '/primary');
    echo "Cache fixture tests passed\n";
} finally {
    foreach (glob($directory . '/*') as $file) {
        unlink($file);
    }
    rmdir($directory);
}
