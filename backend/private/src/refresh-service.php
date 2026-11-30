<?php

class RefreshRejected extends RuntimeException
{
    private $statusCode;

    public function __construct($statusCode)
    {
        parent::__construct('Refresh request rejected.');
        $this->statusCode = $statusCode;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }
}

class RefreshService
{
    const MAX_BODY_BYTES = 2048;
    const WINDOW_SECONDS = 60;
    const GLOBAL_LIMIT = 120;
    const PROJECT_LIMIT = 30;
    const REPLAY_LIMIT = 5000;
    const MAX_STATE_BYTES = 1000000;

    private $directory;
    private $secret;

    public function __construct($directory, $secret)
    {
        $this->directory = rtrim($directory, '/');
        $this->secret = $secret;
    }

    public function generation($slug)
    {
        // Atomic replacement allows readers to see a complete snapshot without waiting for writers.
        $state = $this->readState();
        return isset($state['generations'][$slug]) ? $state['generations'][$slug] : '0';
    }

    public function accept($rawBody, $signature, $repositories)
    {
        if (!is_string($this->secret) || strlen($this->secret) < 32) {
            throw new RefreshRejected(503);
        }
        if (!is_string($rawBody) || strlen($rawBody) > self::MAX_BODY_BYTES ||
            !is_string($signature) || !preg_match('/\Asha256=[0-9a-f]{64}\z/D', $signature) ||
            !is_array($repositories)) {
            throw new RefreshRejected(401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || count($payload) !== 4 ||
            !array_key_exists('timestamp', $payload) || !array_key_exists('repository', $payload) ||
            !array_key_exists('tag', $payload) || !array_key_exists('eventId', $payload) ||
            !is_int($payload['timestamp']) || !is_string($payload['repository']) ||
            !preg_match('/\A[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+\z/D', $payload['repository']) ||
            strlen($payload['repository']) > 255 ||
            !is_string($payload['tag']) || !$this->validTag($payload['tag']) ||
            !is_string($payload['eventId']) ||
            !preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/D', $payload['eventId'])) {
            throw new RefreshRejected(401);
        }

        $now = time();
        if ($payload['timestamp'] < $now - 300 || $payload['timestamp'] > $now + 300 ||
            !array_key_exists($payload['repository'], $repositories) ||
            !is_string($repositories[$payload['repository']]) ||
            !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $repositories[$payload['repository']]) ||
            strlen($repositories[$payload['repository']]) > 64) {
            throw new RefreshRejected(401);
        }
        $canonical = "v1\n" . $payload['timestamp'] . "\n" . $payload['repository'] . "\n" .
            $payload['tag'] . "\n" . $payload['eventId'];
        $expected = 'sha256=' . hash_hmac('sha256', $canonical, $this->secret);
        if (!hash_equals($expected, $signature)) {
            throw new RefreshRejected(401);
        }

        $slug = $repositories[$payload['repository']];
        $eventKey = hash('sha256', $payload['repository'] . "\n" . $payload['eventId']);
        $lock = $this->lock();
        try {
            $now = time();
            if ($payload['timestamp'] < $now - 300 || $payload['timestamp'] > $now + 300) {
                throw new RefreshRejected(401);
            }
            $state = $this->readState();
            foreach ($state['events'] as $key => $expiry) {
                if ($expiry < $now) {
                    unset($state['events'][$key]);
                }
            }
            if (isset($state['events'][$eventKey])) {
                throw new RefreshRejected(401);
            }
            $state['requests'] = array_values(array_filter($state['requests'], function ($request) use ($now) {
                return $request['time'] > $now - self::WINDOW_SECONDS;
            }));
            $projectCount = 0;
            foreach ($state['requests'] as $request) {
                if ($request['slug'] === $slug) {
                    $projectCount++;
                }
            }
            if (count($state['requests']) >= self::GLOBAL_LIMIT ||
                $projectCount >= self::PROJECT_LIMIT ||
                count($state['events']) >= self::REPLAY_LIMIT) {
                throw new RefreshRejected(429);
            }
            $state['events'][$eventKey] = $payload['timestamp'] + 300;
            $state['requests'][] = array('time' => $now, 'slug' => $slug);
            $previous = isset($state['generations'][$slug]) ? $state['generations'][$slug] : '0';
            $state['generations'][$slug] = hash_hmac('sha256', $previous . "\n" . $canonical, $this->secret);
            $this->writeState($state);
            return $slug;
        } finally {
            $this->unlock($lock);
        }
    }

    private function validTag($tag)
    {
        if ($tag === '' || strlen($tag) > 255 || $tag === '@' ||
            preg_match('/[\x00-\x20\x7f~^:?*\[\\\\]/', $tag) ||
            strpos($tag, '..') !== false || strpos($tag, '@{') !== false ||
            substr($tag, -1) === '.' || substr($tag, -1) === '/') {
            return false;
        }
        foreach (explode('/', $tag) as $part) {
            if ($part === '' || $part[0] === '.' || substr($part, -5) === '.lock') {
                return false;
            }
        }
        return true;
    }

    private function lock()
    {
        $lock = @fopen($this->directory . '/refresh.lock', 'c');
        if ($lock === false) {
            throw new RefreshRejected(503);
        }
        $deadline = microtime(true) + 1;
        do {
            if (@flock($lock, LOCK_EX | LOCK_NB)) {
                return $lock;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);
        fclose($lock);
        throw new RefreshRejected(503);
    }

    private function unlock($lock)
    {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    private function readState()
    {
        $path = $this->directory . '/refresh-state.json';
        clearstatcache(true, $path);
        if (!file_exists($path)) {
            return array('version' => 1, 'events' => array(), 'requests' => array(), 'generations' => array());
        }
        $content = @file_get_contents($path, false, null, 0, self::MAX_STATE_BYTES + 1);
        $state = is_string($content) && strlen($content) <= self::MAX_STATE_BYTES
            ? json_decode($content, true) : null;
        if (!is_array($state) || !isset($state['version'], $state['events'], $state['requests'], $state['generations']) ||
            $state['version'] !== 1 || !is_array($state['events']) ||
            !is_array($state['requests']) || !is_array($state['generations']) ||
            count($state['events']) > self::REPLAY_LIMIT || count($state['requests']) > self::GLOBAL_LIMIT) {
            throw new RefreshRejected(503);
        }
        foreach ($state['events'] as $key => $expiry) {
            if (!is_string($key) || !preg_match('/\A[0-9a-f]{64}\z/D', $key) || !is_int($expiry)) {
                throw new RefreshRejected(503);
            }
        }
        foreach ($state['requests'] as $request) {
            if (!is_array($request) || !isset($request['time'], $request['slug']) ||
                !is_int($request['time']) || !is_string($request['slug'])) {
                throw new RefreshRejected(503);
            }
        }
        foreach ($state['generations'] as $slug => $generation) {
            if ((!is_string($slug) && !is_int($slug)) || !is_string($generation) ||
                !preg_match('/\A[0-9a-f]{64}\z/D', $generation)) {
                throw new RefreshRejected(503);
            }
        }
        return $state;
    }

    private function writeState($state)
    {
        $encoded = json_encode($state);
        if ($encoded === false || strlen($encoded) > self::MAX_STATE_BYTES) {
            throw new RefreshRejected(503);
        }
        $temporary = @tempnam($this->directory, '.refresh-');
        if ($temporary === false) {
            throw new RefreshRejected(503);
        }
        @chmod($temporary, 0600);
        if (@file_put_contents($temporary, $encoded) !== strlen($encoded) ||
            !@rename($temporary, $this->directory . '/refresh-state.json')) {
            @unlink($temporary);
            throw new RefreshRejected(503);
        }
    }
}
