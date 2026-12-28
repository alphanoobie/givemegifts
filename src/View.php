<?php
namespace App;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = [], int $status = 200, bool $useLayout = true): void
    {
        if (str_contains($template, '..') || !preg_match('#^[a-zA-Z0-9_/-]+$#', $template)) {
            throw new RuntimeException('Invalid template name.');
        }

        $root = dirname(__DIR__) . '/templates';
        $templateFile = $root . '/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new RuntimeException('Template not found: ' . $template);
        }

        http_response_code($status);

        $renderTemplate = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        };

        $content = $renderTemplate($templateFile, $data);

        if (!$useLayout) {
            echo $content;
            return;
        }

        $layoutFile = $root . '/layout.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException('Layout template not found.');
        }

        $pageTitle = $data['pageTitle'] ?? 'givemegifts';
        $metaDescription = $data['metaDescription'] ?? null;
        $layoutMode = $data['layoutMode'] ?? 'default';
        $guestHeader = $data['guestHeader'] ?? false;
        $hideFooter = $data['hideFooter'] ?? false;
        $scrollVariant = $data['scrollVariant'] ?? '';
        $activeNav = $data['activeNav'] ?? '';
        $initialOpen = $data['initialOpen'] ?? false;
        $isLoggedIn = Auth::check();

        require $layoutFile;
    }
}
