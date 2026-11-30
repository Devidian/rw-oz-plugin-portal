<?php
require_once __DIR__ . '/../private/src/refresh-service.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectStatus($status, $call)
{
    try {
        $call();
    } catch (RefreshRejected $exception) {
        check($exception->getStatusCode() === $status, 'Unexpected status');
        return;
    }
    throw new RuntimeException('Expected rejection ' . $status);
}

function signedRequest($timestamp, $repository, $tag, $eventId, $secret)
{
    $body = json_encode(array('timestamp' => $timestamp, 'repository' => $repository, 'tag' => $tag, 'eventId' => $eventId));
    $canonical = "v1\n" . $timestamp . "\n" . $repository . "\n" . $tag . "\n" . $eventId;
    return array($body, 'sha256=' . hash_hmac('sha256', $canonical, $secret));
}

$directory = sys_get_temp_dir() . '/oz-refresh-test-' . uniqid('', true);
check(mkdir($directory, 0700), 'Unable to create test directory');
$secret = str_repeat('a', 32);
$repositories = array('Example/plugin' => 'example-plugin');
$service = new RefreshService($directory, $secret);
try {
    check($service->generation('example-plugin') === '0', 'Initial generation');
    list($knownBody, $knownSignature) = signedRequest(1700000000, 'Example/plugin', 'v1.0.0', 'event-1', $secret);
    check($knownSignature === 'sha256=3088e2140b6ce661373a489634f1daa5e9c95b2520e3117d68f68688b99a82be', 'Canonical HMAC vector');
    $timestamp = time();
    list($body, $signature) = signedRequest($timestamp, 'Example/plugin', 'v1.0.0', 'event-1', $secret);
    check($service->accept($body, $signature, $repositories) === 'example-plugin', 'Accept');
    $generation = $service->generation('example-plugin');
    check((bool) preg_match('/\A[0-9a-f]{64}\z/D', $generation), 'Generation');
    expectStatus(401, function () use ($service, $body, $signature, $repositories) {
        $service->accept($body, $signature, $repositories);
    });
    check($service->generation('example-plugin') === $generation, 'Replay altered generation');

    list($badBody, $badSignature) = signedRequest($timestamp, 'Example/plugin', '../escape', 'event-2', $secret);
    expectStatus(401, function () use ($service, $badBody, $badSignature, $repositories) {
        $service->accept($badBody, $badSignature, $repositories);
    });
    list($badBody, $badSignature) = signedRequest($timestamp - 301, 'Example/plugin', 'v1', 'event-3', $secret);
    expectStatus(401, function () use ($service, $badBody, $badSignature, $repositories) {
        $service->accept($badBody, $badSignature, $repositories);
    });
    list($badBody, $badSignature) = signedRequest($timestamp, 'Other/plugin', 'v1', 'event-4', $secret);
    expectStatus(401, function () use ($service, $badBody, $badSignature, $repositories) {
        $service->accept($badBody, $badSignature, $repositories);
    });
    list($badBody, $badSignature) = signedRequest($timestamp, 'Example/plugin', 'v1', 'event-5', $secret);
    expectStatus(401, function () use ($service, $badBody, $repositories) {
        $service->accept($badBody, 'sha256=' . str_repeat('0', 64), $repositories);
    });
    $disabled = new RefreshService($directory, 'short');
    expectStatus(503, function () use ($disabled, $body, $signature, $repositories) {
        $disabled->accept($body, $signature, $repositories);
    });

    if (function_exists('pcntl_fork')) {
        list($raceBody, $raceSignature) = signedRequest($timestamp, 'Example/plugin', 'v1', 'concurrent', $secret);
        $children = array();
        for ($index = 0; $index < 4; $index++) {
            $pid = pcntl_fork();
            check($pid >= 0, 'Fork failed');
            if ($pid === 0) {
                try {
                    $service->accept($raceBody, $raceSignature, $repositories);
                    exit(0);
                } catch (RefreshRejected $exception) {
                    exit($exception->getStatusCode() === 401 ? 1 : 2);
                }
            }
            $children[] = $pid;
        }
        $accepted = 0;
        foreach ($children as $child) {
            pcntl_waitpid($child, $status);
            check(pcntl_wifexited($status) && pcntl_wexitstatus($status) <= 1, 'Unexpected concurrent result');
            if (pcntl_wexitstatus($status) === 0) {
                $accepted++;
            }
        }
        check($accepted === 1, 'Exactly one concurrent request must be accepted');
    }

    $used = function_exists('pcntl_fork') ? 2 : 1;
    for ($index = 0; $index < 30 - $used; $index++) {
        list($requestBody, $requestSignature) = signedRequest($timestamp, 'Example/plugin', 'v1', 'rate-' . $index, $secret);
        $service->accept($requestBody, $requestSignature, $repositories);
    }
    list($requestBody, $requestSignature) = signedRequest($timestamp, 'Example/plugin', 'v1', 'rate-over', $secret);
    expectStatus(429, function () use ($service, $requestBody, $requestSignature, $repositories) {
        $service->accept($requestBody, $requestSignature, $repositories);
    });

    file_put_contents($directory . '/refresh-state.json', '{broken');
    expectStatus(503, function () use ($service) {
        $service->generation('example-plugin');
    });
    expectStatus(503, function () use ($service, $body, $signature, $repositories) {
        $service->accept($body, $signature, $repositories);
    });
    echo "Refresh service tests passed\n";
} finally {
    foreach (glob($directory . '/*') as $path) {
        unlink($path);
    }
    rmdir($directory);
}
