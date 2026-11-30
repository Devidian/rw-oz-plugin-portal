<?php

class UpstreamUnavailable extends RuntimeException
{
}

/** Bounded GitHub API transport. Redirects and caller-provided hosts are forbidden. */
class GitHubTransport
{
    public function get($path, $timeout = 15)
    {
        if (!function_exists('curl_init')) {
            throw new UpstreamUnavailable('cURL unavailable');
        }
        $handle = curl_init('https://api.github.com' . $path);
        $body = '';
        $hasNext = false;
        $options = array(
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array(
                'Accept: application/vnd.github+json',
                'User-Agent: OZ-Plugin-Portal',
                'X-GitHub-Api-Version: 2022-11-28',
            ),
            CURLOPT_HEADERFUNCTION => function ($handle, $header) use (&$hasNext) {
                if (stripos($header, 'Link:') === 0 && preg_match('/;\s*rel\s*=\s*"next"/i', $header)) {
                    $hasNext = true;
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
        return array('status' => $status, 'body' => $body, 'hasNext' => $hasNext);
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
        return $branch['commit']['sha'];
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
