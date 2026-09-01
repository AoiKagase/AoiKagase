<?php
declare(strict_types=1);

use Latte\Engine;

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/CounterService.php';
require_once __DIR__ . '/GoodService.php';

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) foreach (file($envFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) { if (preg_match('/\A\s*([A-Z0-9_]+)=(.*)\z/', $line, $match) && getenv($match[1]) === false) { $value=trim($match[2]); putenv($match[1].'='.trim($value,"\"'")); } }

function apply_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    // Markdown is sanitized server-side; this limits the impact if a future output path regresses.
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' https://www.googletagmanager.com; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: http: https:; media-src 'self'; connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com; frame-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: accelerometer=(), camera=(), geolocation=(), microphone=(), payment=(), usb=()');
}

apply_security_headers();

/** @return array<string, mixed> */
function site_data(): array
{
    static $data;
    return $data ??= require __DIR__ . '/SiteData.php';
}

function admin_path(string $target = ''): string
{
    $configuredPath = trim((string) getenv('AOKAGASE_ADMIN_PATH'), '/');
    if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,127}\z/', $configuredPath)) {
        throw new RuntimeException('Admin path is not configured correctly.');
    }
    $base = '/' . $configuredPath . '/';
    return $base . ltrim($target, '/');
}

function comment_service(): CommentService
{
    $root = dirname(__DIR__); $runtime = getenv('AOKAGASE_RUNTIME_DIR') ?: $root . '/storage';
    return new CommentService(rtrim($runtime, DIRECTORY_SEPARATOR) . '/comments.sqlite', (string) getenv('AOKAGASE_COMMENT_SECRET'), (string) getenv('AOKAGASE_DISCORD_WEBHOOK_URL'));
}


function good_service(): GoodService

{
    $root = dirname(__DIR__); $runtime = getenv('AOKAGASE_RUNTIME_DIR') ?: $root . '/storage';
    return new GoodService(rtrim($runtime, DIRECTORY_SEPARATOR) . '/goods.sqlite', (string) getenv('AOKAGASE_GOOD_SECRET'), 'aokagase_good_visitor');
}

/** @param array<string, mixed> $parameters */
function render_page(string $template, array $parameters): void
{
    $root = dirname(__DIR__);
    $runtimeDirectory = getenv('AOKAGASE_RUNTIME_DIR') ?: $root . '/storage';
    $cacheDirectory = rtrim($runtimeDirectory, DIRECTORY_SEPARATOR) . '/latte';
    if (!is_dir($cacheDirectory) && !mkdir($cacheDirectory, 0770, true) && !is_dir($cacheDirectory)) {
        throw new RuntimeException('Latte cache directory is not writable.');
    }

    $latte = new Engine();
    $latte->setTempDirectory($cacheDirectory);
    $assetFiles = [
        $root . '/public/assets/css/site.css',
        $root . '/public/assets/css/comments.css',
        $root . '/public/assets/css/admin-login.css',
        $root . '/public/assets/js/admin-edit.js',
        $root . '/public/assets/js/site.js',
    ];
    $assetVersion = max(array_map(static fn(string $file): int => is_file($file) ? filemtime($file) : 0, $assetFiles));
    $latte->render($root . '/templates/' . $template, $parameters + ['site' => site_data(), 'assetVersion' => (string) $assetVersion]);
}
