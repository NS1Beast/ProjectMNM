<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function view(string $template, array $data = [], string $layout = 'app'): void
    {
        $viewsDir = app_base_dir() . '/views/';
        $viewFile = $viewsDir . ltrim($template, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'View not found: ' . e($template);
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutFile = $viewsDir . 'layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }
        require $layoutFile;
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $path, ?string $flashType = null, ?string $flashMessage = null): void
    {
        if ($flashType !== null && $flashMessage !== null) {
            flash_set($flashType, $flashMessage);
        }
        header('Location: ' . url($path));
        exit;
    }

    public static function csvDownload(string $filename, string $csvContentWithBom): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Cache-Control: no-store, no-cache');
        echo $csvContentWithBom;
        exit;
    }
}
