<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Renders a PHP template from resources/views and wraps it in a layout.
 *
 *   View::render('customers/index', ['customers' => $rows]);
 *
 * Inside templates, ALWAYS print user data with e($value), which escapes HTML
 * special characters so stored text cannot inject scripts (XSS protection).
 */
final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::capture($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $template, array $data): string
    {
        $file = VIEW_PATH . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    /** Named blocks a page passes up to its layout (e.g. page-specific <script> tags). */
    private static array $sections = [];

    public static function section(string $name, string $html): void
    {
        self::$sections[$name] = (self::$sections[$name] ?? '') . $html;
    }

    public static function yieldSection(string $name): string
    {
        return self::$sections[$name] ?? '';
    }

    /** Include a partial inside a template: View::partial('partials/pagination', [...]) */
    public static function partial(string $template, array $data = []): void
    {
        echo self::capture($template, $data);
    }
}
