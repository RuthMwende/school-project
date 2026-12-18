<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Last line of defence for errors.
 *  - 403/404 show a friendly page.
 *  - Anything else is written to storage/logs/app.log with full details, and the
 *    user sees a generic message (details only appear when APP_DEBUG=true), so
 *    file paths, SQL and passwords are never exposed to the browser.
 */
final class ErrorHandler
{
    public static function handle(Throwable $e): void
    {
        $status = $e instanceof HttpException ? $e->status : 500;

        if ($status === 500) {
            self::log($e);
        }
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
            exit(1);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);

        $debug = config('app')['debug'];
        $message = match ($status) {
            403     => $e->getMessage() ?: 'You do not have permission to view this page.',
            404     => $e->getMessage() ?: 'The page or record you requested was not found.',
            default => $status >= 500 ? 'Something went wrong. The error has been logged.' : ($e->getMessage() ?: 'The request could not be processed.'),
        };
        $detail = ($debug && $status === 500) ? get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString() : null;

        try {
            echo View::render('errors/error', compact('status', 'message', 'detail'), Auth::check() ? 'layouts/app' : 'layouts/guest');
        } catch (Throwable) {
            // The layout itself failed (e.g. database down): plain fallback.
            echo '<h1>Error ' . $status . '</h1><p>' . e($message) . '</p>';
            if ($detail) {
                echo '<pre>' . e($detail) . '</pre>';
            }
        }
    }

    public static function log(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\nURL: %s\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $_SERVER['REQUEST_URI'] ?? 'cli',
            $e->getTraceAsString()
        );
        @file_put_contents(STORAGE_PATH . '/logs/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
