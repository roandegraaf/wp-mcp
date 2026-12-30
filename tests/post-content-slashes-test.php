<?php

declare(strict_types=1);

/**
 * Standalone test for backslashes in post content — run with: php tests/post-content-slashes-test.php
 */

class WP_Post
{
}

class WP_Error
{
    public function get_error_message(): string
    {
        return 'stop after save';
    }
}

$saved = null;

function wp_slash(array $value): array
{
    return array_map(fn ($v) => is_string($v) ? addslashes($v) : $v, $value);
}

// WordPress strips one level of slashes from whatever these two receive.
function wp_insert_post(array $data, bool $wpError): WP_Error
{
    global $saved;
    $saved = array_map(fn ($v) => is_string($v) ? stripslashes($v) : $v, $data);

    return new WP_Error();
}

function wp_update_post(array $data, bool $wpError): WP_Error
{
    return wp_insert_post($data, $wpError);
}

function get_post(int $id): WP_Post
{
    return new WP_Post();
}

function is_wp_error(mixed $value): bool
{
    return $value instanceof WP_Error;
}

function sanitize_text_field(string $value): string
{
    return trim($value);
}

function kses_remove_filters(): void
{
}

function kses_init_filters(): void
{
}

require __DIR__ . '/../src/Tools/AbstractTool.php';
require __DIR__ . '/../src/Tools/PostTool.php';

use WpMcp\Tools\PostTool;

$failed = 0;

function check(string $label, mixed $actual, mixed $expected): void
{
    global $failed;
    $ok = $actual === $expected;
    $failed += $ok ? 0 : 1;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $label . ($ok ? '' : "\n        got: " . var_export($actual, true)) . "\n";
}

$content = '<!-- wp:acme/text {"body":"\u003cp class=\u0022lead\u0022\u003eA \u0026 B\u003c/p\u003e","path":"C:\\\\dir"} /-->';

foreach ([
    'wp_create_post' => fn () => (new PostTool())->createPost(title: "It's a \\ test", content: $content),
    'wp_update_post' => fn () => (new PostTool())->updatePost(post_id: 1, title: "It's a \\ test", content: $content),
] as $tool => $call) {
    try {
        $call();
    } catch (RuntimeException) {
    }
    check("{$tool} stores block content unchanged", $saved['post_content'], $content);
    check("{$tool} stores the title unchanged", $saved['post_title'], "It's a \\ test");
}

echo $failed === 0 ? "all passed\n" : "{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
