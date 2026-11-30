<?php

/**
 * Private filesystem cache. Keys are hashed; generation changes trigger refresh.
 * Updated-at and maximum stale age refer to the last successful fetch.
 */
class CacheStore
{
    const MAX_RECORD_BYTES = 4000000;
    const LOCK_WAIT_MICROSECONDS = 1000000;
    private $directory;

    public function __construct($directory)
    {
        if (!is_string($directory) || $directory === '') {
            throw new InvalidArgumentException('Invalid cache directory');
        }
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create cache directory');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Cache directory is not writable');
        }
        $this->directory = rtrim($directory, DIRECTORY_SEPARATOR);
    }

    private function read($path, $identity = null)
    {
        if (!is_file($path)) {
            return null;
        }
        $size = @filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_RECORD_BYTES) {
            return null;
        }
        $json = @file_get_contents($path);
        if (!is_string($json)) {
            return null;
        }
        $record = json_decode($json, true);
        if (!is_array($record) || !isset($record['generation'], $record['retryAt'])
            || !is_string($record['generation']) || !is_int($record['retryAt'])
            || !isset($record['updated']) || !is_int($record['updated'])
            || !array_key_exists('data', $record)
            || ($identity !== null && (!isset($record['key']) || $record['key'] !== $identity))) {
            return null;
        }
        return $record;
    }

    private function write($path, $record)
    {
        $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > self::MAX_RECORD_BYTES) {
            return false;
        }
        $temporary = @tempnam($this->directory, '.oz-cache-');
        if ($temporary === false) {
            return false;
        }
        @chmod($temporary, 0600);
        $written = @file_put_contents($temporary, $json);
        if ($written !== strlen($json) || !@rename($temporary, $path)) {
            @unlink($temporary);
            return false;
        }
        return true;
    }

    private function usable($record, $now, $maxStale, $accept)
    {
        if ($record === null || $record['updated'] <= 0 || $record['updated'] > $now
            || $now - $record['updated'] > $maxStale) {
            return false;
        }
        return $accept === null || call_user_func($accept, $record['data']);
    }

    private function result($record, $stale, $retryAfter = null)
    {
        return array(
            'data' => $record['data'],
            'updatedAt' => gmdate('Y-m-d\TH:i:s\Z', $record['updated']),
            'stale' => $stale,
            'retryAfter' => $retryAfter,
        );
    }

    public function remaining($name)
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . hash('sha256', 'cooldown:' . $name) . '.json';
        clearstatcache(true, $path);
        $record = $this->read($path);
        return $record === null ? 0 : max(0, $record['retryAt'] - time());
    }

    public function defer($name, $seconds)
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . hash('sha256', 'cooldown:' . $name) . '.json';
        $lock = @fopen($path . '.lock', 'c');
        if ($lock === false) {
            return;
        }
        $deadline = microtime(true) + self::LOCK_WAIT_MICROSECONDS / 1000000;
        do {
            $locked = flock($lock, LOCK_EX | LOCK_NB);
            if ($locked) {
                break;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);
        if (!$locked) {
            fclose($lock);
            return;
        }
        try {
            clearstatcache(true, $path);
            $record = $this->read($path);
            $until = time() + max(1, min(86400, (int) $seconds));
            if ($record !== null) {
                $until = max($until, $record['retryAt']);
            }
            $this->write($path, array('generation' => 'cooldown', 'data' => null, 'updated' => 0, 'retryAt' => $until));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function remember($key, $generation, $ttl, $maxStale, $fetch, $accept = null, $slots = 0)
    {
        if (!is_string($key) || !is_string($generation) || !is_int($ttl) || !is_int($maxStale)
            || $ttl < 0 || $maxStale < 0 || !is_callable($fetch)
            || ($accept !== null && !is_callable($accept)) || !is_int($slots) || $slots < 0 || $slots > 65536) {
            throw new InvalidArgumentException('Invalid cache request');
        }
        $hash = hash('sha256', $key);
        $identity = $slots === 0 ? null : $hash;
        // A new upstream path can replace an ETag slot without adding an unbounded lock file.
        $filename = $slots === 0 ? $hash : 'bounded-' . $slots . '-' . (hexdec(substr($hash, 0, 4)) % $slots);
        $path = $this->directory . DIRECTORY_SEPARATOR . $filename . '.json';
        $now = time();
        $record = $this->read($path, $identity);
        $usable = $this->usable($record, $now, $maxStale, $accept);
        if ($usable && $record['generation'] === $generation && $now - $record['updated'] < $ttl) {
            return $this->result($record, false);
        }
        if ($record !== null && $record['retryAt'] > $now) {
            if ($usable) {
                return $this->result($record, true, $record['retryAt'] - $now);
            }
            throw new UpstreamUnavailable('Cache refresh cooling down', $record['retryAt'] - $now);
        }

        $lock = @fopen($path . '.lock', 'c');
        if ($lock === false) {
            $usable = $this->usable($record, time(), $maxStale, $accept);
            if ($usable) {
                return $this->result($record, true);
            }
            throw new UpstreamUnavailable('Cache lock unavailable');
        }
        $locked = false;
        $deadline = microtime(true) + self::LOCK_WAIT_MICROSECONDS / 1000000;
        do {
            $locked = flock($lock, LOCK_EX | LOCK_NB);
            if ($locked) {
                break;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);
        if (!$locked) {
            fclose($lock);
            clearstatcache(true, $path);
            $record = $this->read($path, $identity);
            $usable = $this->usable($record, time(), $maxStale, $accept);
            if ($usable) {
                return $this->result($record, true);
            }
            throw new UpstreamUnavailable('Cache busy');
        }

        try {
            // Another process may have refreshed while this process waited.
            clearstatcache(true, $path);
            $record = $this->read($path, $identity);
            $now = time();
            $usable = $this->usable($record, $now, $maxStale, $accept);
            if ($usable && $record['generation'] === $generation && $now - $record['updated'] < $ttl) {
                return $this->result($record, false);
            }
            if ($record !== null && $record['retryAt'] > $now) {
                if ($usable) {
                    return $this->result($record, true, $record['retryAt'] - $now);
                }
                throw new UpstreamUnavailable('Cache refresh cooling down', $record['retryAt'] - $now);
            }
            try {
                // The old value can be used for a conditional request, even after invalidation.
                $data = call_user_func($fetch, $record !== null && $record['updated'] > 0 ? $record['data'] : null);
            } catch (UpstreamUnavailable $error) {
                $retry = method_exists($error, 'retryAfter') ? $error->retryAfter() : null;
                $retry = $retry === null ? 60 : max(1, min(86400, (int) $retry));
                $failed = $record !== null ? $record : array('generation' => $generation, 'data' => null, 'updated' => 0);
                $failed['retryAt'] = time() + $retry;
                if ($identity === null || $record !== null || !is_file($path)) {
                    $failed['key'] = $identity;
                    $this->write($path, $failed);
                }
                $usable = $this->usable($record, time(), $maxStale, $accept);
                if ($usable) {
                    return $this->result($record, true, $retry);
                }
                throw $error;
            }
            $success = array('generation' => $generation, 'data' => $data, 'updated' => time(), 'retryAt' => 0, 'key' => $identity);
            $this->write($path, $success);
            return $this->result($success, false);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
