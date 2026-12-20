<?php

class UpstreamUnavailable extends RuntimeException
{
    private $retrySeconds;

    public function __construct($message, $retrySeconds = null)
    {
        parent::__construct($message);
        $this->retrySeconds = $retrySeconds;
    }

    public function retryAfter()
    {
        return $this->retrySeconds;
    }
}

/** Bounded GitHub API transport. Redirects and caller-provided hosts are forbidden. */
class GitHubTransport
{
    private $token;

    public function __construct($token = null)
    {
        if ($token === false || $token === '') {
            $token = null;
        }
        if ($token !== null && (!is_string($token) || !preg_match('/\A[A-Za-z0-9_.-]{1,512}\z/D', $token))) {
            throw new RuntimeException('Invalid GitHub token configuration');
        }
        $this->token = $token;
    }

    public function quotaScope()
    {
        return $this->token === null ? 'anonymous' : hash('sha256', $this->token);
    }

    private function requestHeaders($conditionalEtag)
    {
        $requestHeaders = array(
            'Accept: application/vnd.github+json',
            'User-Agent: OZ-Plugin-Portal',
            'X-GitHub-Api-Version: 2022-11-28',
        );
        if ($this->token !== null) {
            $requestHeaders[] = 'Authorization: Bearer ' . $this->token;
        }
        if ($conditionalEtag !== null) {
            if (!is_string($conditionalEtag) || strlen($conditionalEtag) > 512
                || preg_match('/[\x00-\x1f\x7f]/', $conditionalEtag)) {
                throw new UpstreamUnavailable('Invalid conditional request');
            }
            $requestHeaders[] = 'If-None-Match: ' . $conditionalEtag;
        }
        return $requestHeaders;
    }

    public function get($path, $timeout = 15, $conditionalEtag = null)
    {
        if (!function_exists('curl_init')) {
            throw new UpstreamUnavailable('cURL unavailable');
        }
        $requestHeaders = $this->requestHeaders($conditionalEtag);
        $handle = curl_init('https://api.github.com' . $path);
        $body = '';
        $hasNext = false;
        $responseHeaders = array();
        $options = array(
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_HEADERFUNCTION => function ($handle, $header) use (&$hasNext, &$responseHeaders) {
                if (stripos($header, 'Link:') === 0 && preg_match('/;\s*rel\s*=\s*"next"/i', $header)) {
                    $hasNext = true;
                }
                $parts = explode(':', $header, 2);
                $name = strtolower(trim($parts[0]));
                if (count($parts) === 2 && in_array($name, array('etag', 'retry-after', 'x-ratelimit-remaining', 'x-ratelimit-reset'), true)) {
                    $responseHeaders[$name] = trim($parts[1]);
                }
                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 1500000) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        );
        // PHP 8.4 deprecates the numeric protocol option.
        if (defined('CURLOPT_PROTOCOLS_STR')) {
            $options[constant('CURLOPT_PROTOCOLS_STR')] = 'https';
        } else {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($handle, $options);
        $ok = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($ok === false) {
            throw new UpstreamUnavailable('GitHub request failed');
        }
        return array('status' => $status, 'body' => $body, 'hasNext' => $hasNext, 'headers' => $responseHeaders);
    }
}

class GitHubClient
{
    private $transport;
    private $requestCount = 0;
    private $deadline;
    private $lastHasNext;

    public function __construct($transport)
    {
        $this->transport = $transport;
        $this->deadline = microtime(true) + 22;
    }

    public function api($path, $allowMissing = false)
    {
        $this->requestCount++;
        if ($this->requestCount > 64) {
            throw new UpstreamUnavailable('GitHub request limit exceeded');
        }
        $remaining = floor($this->deadline - microtime(true));
        if ($remaining < 1) {
            throw new UpstreamUnavailable('GitHub request deadline exceeded');
        }
        $response = $this->transport->get($path, min(15, (int) $remaining));
        $this->lastHasNext = isset($response['hasNext']) ? (bool) $response['hasNext'] : null;
        if ($allowMissing && $response['status'] === 404) {
            return null;
        }
        if ($response['status'] !== 200) {
            throw new UpstreamUnavailable('GitHub returned an unexpected status');
        }
        $json = json_decode($response['body'], true);
        if (!is_array($json)) {
            throw new UpstreamUnavailable('Invalid GitHub response');
        }
        return $json;
    }

    public function hasNext()
    {
        return $this->lastHasNext;
    }

    public function ensurePublic($repository)
    {
        $prefix = '/repos/' . implode('/', array_map('rawurlencode', explode('/', $repository)));
        $repo = $this->api($prefix, false);
        if (!isset($repo['private']) || $repo['private'] !== false
            || (isset($repo['visibility']) && $repo['visibility'] !== 'public')) {
            throw new UpstreamUnavailable('Repository is not public');
        }
        return $repo;
    }

    public function resolve($repository)
    {
        return $this->resolveProject($repository)['sha'];
    }

    public function resolveProject($repository)
    {
        $prefix = '/repos/' . implode('/', array_map('rawurlencode', explode('/', $repository)));
        $repo = $this->ensurePublic($repository);
        if (!isset($repo['default_branch']) || !is_string($repo['default_branch'])
            || $repo['default_branch'] === '' || strlen($repo['default_branch']) > 255) {
            throw new UpstreamUnavailable('Invalid default branch');
        }
        $branch = $this->api($prefix . '/branches/' . rawurlencode($repo['default_branch']), false);
        if (!isset($branch['commit']['sha']) || !is_string($branch['commit']['sha'])
            || !preg_match('/\A[0-9a-f]{40}\z/D', $branch['commit']['sha'])) {
            throw new UpstreamUnavailable('Invalid commit');
        }
        return array(
            'sha' => $branch['commit']['sha'],
            'hasIssues' => isset($repo['has_issues']) && $repo['has_issues'] === true,
            'hasDiscussions' => isset($repo['has_discussions']) && $repo['has_discussions'] === true,
        );
    }

    public function file($repository, $sha, $path)
    {
        $prefix = '/repos/' . implode('/', array_map('rawurlencode', explode('/', $repository)));
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
        $file = $this->api($prefix . '/contents/' . $encodedPath . '?ref=' . $sha, true);
        if ($file === null) {
            return null;
        }
        if (!isset($file['type'], $file['encoding'], $file['content'])
            || $file['type'] !== 'file' || $file['encoding'] !== 'base64'
            || !is_string($file['content']) || strlen($file['content']) > 1400000) {
            throw new UpstreamUnavailable('Invalid GitHub file');
        }
        $content = base64_decode(preg_replace('/\s+/', '', $file['content']), true);
        if ($content === false || strlen($content) > 1000000 || !preg_match('//u', $content)) {
            throw new UpstreamUnavailable('Invalid GitHub file encoding');
        }
        return $content;
    }
}

class UncachedGitHubResponse extends RuntimeException
{
    public $response;

    public function __construct($response)
    {
        parent::__construct('Uncached GitHub response');
        $this->response = $response;
    }
}

/**
 * Conditional HTTP cache. Stale raw bodies never escape this transport.
 * Normalized response caches alone may decide to serve stale data.
 */
class CachedGitHubTransport
{
    const RAW_SLOTS = 256;
    private $transport;
    private $store;
    private $generation;
    private $quotaScope;

    public function __construct($transport, $store, $generation, $quotaScope = 'anonymous')
    {
        if (!is_string($generation)) {
            throw new InvalidArgumentException('Invalid cache generation');
        }
        $this->transport = $transport;
        $this->store = $store;
        $this->generation = $generation;
        $this->quotaScope = $quotaScope;
    }

    private function validRaw($value)
    {
        if (!is_array($value) || !isset($value['status'], $value['body'], $value['hasNext'])
            || $value['status'] !== 200 || !is_string($value['body']) || strlen($value['body']) > 1500000
            || !is_bool($value['hasNext']) || !array_key_exists('etag', $value)
            || ($value['etag'] !== null && (!is_string($value['etag']) || strlen($value['etag']) > 512
                || preg_match('/[\x00-\x1f\x7f]/', $value['etag'])))) {
            return false;
        }
        return is_array(json_decode($value['body'], true));
    }

    private function retrySeconds($headers)
    {
        $retry = 0;
        if (isset($headers['retry-after']) && is_string($headers['retry-after'])) {
            $value = $headers['retry-after'];
            if (ctype_digit($value)) {
                $retry = (int) min((float) $value, 86400);
            } else {
                $date = strtotime($value);
                if ($date !== false) {
                    $retry = max(0, $date - time());
                }
            }
        }
        if (isset($headers['x-ratelimit-remaining'], $headers['x-ratelimit-reset'])
            && $headers['x-ratelimit-remaining'] === '0'
            && ctype_digit($headers['x-ratelimit-reset'])) {
            $retry = max($retry, (int) min((float) $headers['x-ratelimit-reset'] - time(), 86400));
        }
        return max(1, min(86400, $retry > 0 ? $retry : 60));
    }

    public function get($path, $timeout = 15)
    {
        if (!is_string($path) || strpos($path, '/repos/') !== 0
            || strlen($path) > 2048 || preg_match('/[\x00-\x20\x7f]/', $path)) {
            throw new UpstreamUnavailable('Invalid GitHub API path');
        }
        $rateKey = 'github-rate:' . $this->quotaScope;
        $remaining = $this->store->remaining($rateKey);
        if ($remaining > 0) {
            throw new UpstreamUnavailable('GitHub rate limit cooldown', $remaining);
        }
        $transport = $this->transport;
        $store = $this->store;
        $self = $this;
        // SHA-pinned data can be reused within the same refresh generation.
        $immutable = preg_match('~/(?:contents/[^?]+\?ref=|git/tags/)[0-9a-f]{40}\z~D', $path)
            || preg_match('~/(?:compare/[0-9a-f]{40}\.\.\.[0-9a-f]{40}\?|commits\?sha=[0-9a-f]{40}&)per_page=100&page=[1-9][0-9]*\z~D', $path);
        try {
            $result = $store->remember(
                'github:' . $this->quotaScope . ':' . $path, $this->generation, $immutable ? 86400 : 0, 86400,
                function ($previous) use ($transport, $store, $self, $path, $timeout, $rateKey) {
                    $old = $self->validRaw($previous) ? $previous : null;
                    $response = $transport->get($path, $timeout, $old === null ? null : $old['etag']);
                    if (!is_array($response) || !isset($response['status']) || !is_int($response['status'])) {
                        throw new UpstreamUnavailable('Invalid GitHub response');
                    }
                    if ($response['status'] === 404) {
                        throw new UncachedGitHubResponse($response);
                    }
                    $headers = isset($response['headers']) && is_array($response['headers']) ? $response['headers'] : array();
                    if ($response['status'] === 304) {
                        if ($old === null || $old['etag'] === null) {
                            throw new UpstreamUnavailable('Unexpected GitHub 304');
                        }
                        return $old;
                    }
                    if ($response['status'] === 403 || $response['status'] === 429) {
                        $retry = $self->retrySeconds($headers);
                        $store->defer($rateKey, $retry);
                        throw new UpstreamUnavailable('GitHub rate or authorization failure', $retry);
                    }
                    if ($response['status'] !== 200) {
                        throw new UpstreamUnavailable('GitHub unavailable');
                    }
                    $raw = array(
                        'status' => 200,
                        'body' => isset($response['body']) ? $response['body'] : null,
                        'hasNext' => isset($response['hasNext']) ? $response['hasNext'] : false,
                        'etag' => isset($headers['etag']) ? $headers['etag'] : null,
                    );
                    if (!$self->validRaw($raw)) {
                        throw new UpstreamUnavailable('Invalid GitHub response');
                    }
                    return $raw;
                },
                function ($value) use ($self) { return $self->validRaw($value); },
                self::RAW_SLOTS
            );
        } catch (UncachedGitHubResponse $error) {
            return $error->response;
        }
        if ($result['stale']) {
            throw new UpstreamUnavailable('GitHub response could not be revalidated', $result['retryAfter']);
        }
        return $result['data'];
    }
}
