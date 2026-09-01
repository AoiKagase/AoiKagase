<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/BlogRepository.php';

if (!extension_loaded('pdo_sqlite') || !function_exists('proc_open')) {
    fwrite(STDERR, "SKIP: pdo_sqlite and proc_open are required.\n");
    exit(0);
}

$root = dirname(__DIR__);
$isAoi = str_contains((string) file_get_contents($root . '/composer.json'), 'aoikagase/works');
$post = (new BlogRepository($root . '/content/blog/posts'))->published()[0] ?? null;
if ($post === null) {
    fwrite(STDOUT, "Good HTTP smoke test skipped: no published posts.\n");
    exit(0);
}

$runtime = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'good-http-' . bin2hex(random_bytes(6));
if (!mkdir($runtime, 0700)) {
    throw new RuntimeException('Could not create a temporary HTTP runtime directory.');
}

/** @return array{process:resource,base:string,stdout:string,stderr:string} */
function startServer(string $root, string $runtime, bool $isAoi): array
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
    if ($socket === false) {
        throw new RuntimeException('Could not reserve a test port: ' . $errorMessage);
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = (int) substr((string) strrchr((string) $address, ':'), 1);
    $stdout = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'good-http-out-' . bin2hex(random_bytes(4)) . '.log';
    $stderr = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'good-http-err-' . bin2hex(random_bytes(4)) . '.log';
    $environment = getenv();
    $environment[$isAoi ? 'AOKAGASE_RUNTIME_DIR' : 'BLOG_RUNTIME_DIR'] = $runtime;
    $environment[$isAoi ? 'AOKAGASE_GOOD_SECRET' : 'BLOG_GOOD_SECRET'] = 'http-test-secret';
    $process = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root . '/public'],
        [0 => ['pipe', 'r'], 1 => ['file', $stdout, 'a'], 2 => ['file', $stderr, 'a']],
        $pipes,
        $root,
        $environment,
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start the PHP test server.');
    }
    fclose($pipes[0]);
    $base = 'http://127.0.0.1:' . $port;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $connection = @fsockopen('127.0.0.1', $port);
        if (is_resource($connection)) {
            fclose($connection);
            return ['process' => $process, 'base' => $base, 'stdout' => $stdout, 'stderr' => $stderr];
        }
        usleep(100000);
    }
    proc_terminate($process);
    throw new RuntimeException('The PHP test server did not become ready.');
}

/** @param array<string,string> $cookies @param list<string> $headers @return array{status:int,headers:list<string>,body:string,cookies:array<string,string>} */
function httpRequest(string $url, string $method = 'GET', array $fields = [], array $cookies = [], array $headers = []): array
{
    if ($cookies !== []) {
        $headers[] = 'Cookie: ' . implode('; ', array_map(static fn (string $name, string $value): string => $name . '=' . rawurlencode($value), array_keys($cookies), $cookies));
    }
    $content = $fields === [] ? '' : http_build_query($fields);
    if ($content !== '') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $headers[] = 'Content-Length: ' . strlen($content);
    }
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $content,
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 5,
    ]]);
    $body = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];
    preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $statusMatch);
    foreach ($responseHeaders as $header) {
        if (preg_match('/\ASet-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
            $cookies[trim($match[1])] = rawurldecode($match[2]);
        }
    }
    return ['status' => (int) ($statusMatch[1] ?? 0), 'headers' => $responseHeaders, 'body' => is_string($body) ? $body : '', 'cookies' => $cookies];
}

/** @return array{csrf:string,count:int,pressed:bool} */
function goodFormState(string $html): array
{
    if (!preg_match('/<form[^>]*data-good-form[^>]*>(.*?)<\/form>/s', $html, $formMatch)) {
        throw new RuntimeException('The article did not render a Good form.');
    }
    $form = $formMatch[1];
    if (!preg_match('/name="csrf" value="([^"]+)"/', $form, $csrfMatch)
        || !preg_match('/data-good-count[^>]*>(\d+)</', $form, $countMatch)
        || !preg_match('/aria-pressed="(true|false)"/', $form, $pressedMatch)) {
        throw new RuntimeException('The Good form state was incomplete.');
    }
    return ['csrf' => html_entity_decode($csrfMatch[1]), 'count' => (int) $countMatch[1], 'pressed' => $pressedMatch[1] === 'true'];
}

$servers = [];
try {
    $server = startServer($root, $runtime, $isAoi);
    $servers[] = $server;
    $articlePath = ($isAoi ? '/blog/article.php' : '/article.php') . '?slug=' . rawurlencode($post['permalink']);
    $articleUrl = $server['base'] . $articlePath;
    $goodPath = $isAoi ? '/blog/good.php' : '/good.php';
    $goodUrl = $server['base'] . $goodPath;

    $article = httpRequest($articleUrl);
    $state = goodFormState($article['body']);
    if ($article['status'] !== 200 || $state['count'] !== 0 || $state['pressed']) {
        throw new RuntimeException('The initial Good form state was incorrect.');
    }

    $added = httpRequest($goodUrl, 'POST', ['csrf' => $state['csrf'], 'slug' => $post['slug'], 'active' => '1'], $article['cookies']);
    $expectedLocation = ($isAoi ? '/blog/' : '/') . $post['permalink'] . '#good';
    if ($added['status'] !== 303 || !in_array('Location: ' . $expectedLocation, $added['headers'], true)) {
        throw new RuntimeException('The non-JavaScript Good submission did not redirect to the article Good section.');
    }

    $afterAdd = httpRequest($articleUrl, 'GET', [], $added['cookies']);
    $addedState = goodFormState($afterAdd['body']);
    if ($addedState['count'] !== 1 || !$addedState['pressed']) {
        throw new RuntimeException('The article did not retain the added Good state.');
    }

    $removed = httpRequest($goodUrl, 'POST', ['csrf' => $addedState['csrf'], 'slug' => $post['slug'], 'active' => '0'], $afterAdd['cookies'], ['Accept: application/json']);
    $removedPayload = json_decode($removed['body'], true);
    if ($removed['status'] !== 200 || !is_array($removedPayload) || ($removedPayload['count'] ?? -1) !== 0 || ($removedPayload['pressed'] ?? true) !== false) {
        throw new RuntimeException('The JSON Good removal response was incorrect.');
    }

    $forbidden = httpRequest($goodUrl, 'POST', ['csrf' => 'invalid', 'slug' => $post['slug'], 'active' => '1'], $afterAdd['cookies'], ['Accept: application/json']);
    if ($forbidden['status'] !== 403) {
        throw new RuntimeException('An invalid Good CSRF token was not rejected with 403.');
    }

    $invalid = httpRequest($goodUrl, 'POST', ['csrf' => $addedState['csrf'], 'slug' => $post['slug'], 'active' => 'yes'], $afterAdd['cookies'], ['Accept: application/json']);
    if ($invalid['status'] !== 422) {
        throw new RuntimeException('An invalid Good state was not rejected with 422.');
    }

    $missing = httpRequest($goodUrl, 'POST', ['csrf' => $addedState['csrf'], 'slug' => 'missing-post', 'active' => '1'], $afterAdd['cookies'], ['Accept: application/json']);
    if ($missing['status'] !== 404) {
        throw new RuntimeException('A missing Good article was not rejected with 404.');
    }

    $blockedRuntime = $runtime . DIRECTORY_SEPARATOR . 'not-a-directory';
    file_put_contents($blockedRuntime, 'blocked');
    $blockedServer = startServer($root, $blockedRuntime, $isAoi);
    $servers[] = $blockedServer;
    $unavailable = httpRequest($blockedServer['base'] . $goodPath, 'POST', ['csrf' => $addedState['csrf'], 'slug' => $post['slug'], 'active' => '1'], $afterAdd['cookies'], ['Accept: application/json']);
    if ($unavailable['status'] !== 503) {
        throw new RuntimeException('Unavailable Good storage was not reported with 503.');
    }
} finally {
    foreach ($servers as $server) {
        proc_terminate($server['process']);
        proc_close($server['process']);
        @unlink($server['stdout']);
        @unlink($server['stderr']);
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($runtime, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($runtime);
}

fwrite(STDOUT, "Good HTTP smoke test passed.\n");
