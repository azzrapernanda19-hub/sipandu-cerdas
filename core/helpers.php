<?php
/**
 * Helper functions global.
 *
 * File ini di-autoload melalui composer.json (files autoload).
 */

if (! function_exists('env')) {
    /**
     * Ambil nilai environment variable, fallback ke $default.
     */
    function env(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        // Convert string boolean
        $lower = strtolower((string) $value);
        if (in_array($lower, ['true', '(true)'], true))  return true;
        if (in_array($lower, ['false', '(false)'], true)) return false;
        if (in_array($lower, ['null', '(null)'], true))   return null;
        return $value;
    }
}

if (! function_exists('config')) {
    /**
     * Akses konfigurasi dengan dot notation, mis: config('app.name').
     */
    function config(string $key, $default = null)
    {
        static $cache = [];
        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (! isset($cache[$file])) {
            $path = __DIR__ . '/../config/' . $file . '.php';
            $cache[$file] = is_file($path) ? require $path : [];
        }

        $value = $cache[$file];
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }
}

if (! function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return rtrim(dirname(__DIR__), DIRECTORY_SEPARATOR)
            . ($path === '' ? '' : DIRECTORY_SEPARATOR . ltrim($path, '/\\'));
    }
}

if (! function_exists('url')) {
    function url(string $path = ''): string
    {
        return rtrim(config('app.url', ''), '/') . '/' . ltrim($path, '/');
    }
}

if (! function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $filename): string
    {
        if (! $filename) {
            return asset('img/no-image.svg');
        }
        return url(ltrim(config('app.upload.url_path'), '/') . '/' . $filename);
    }
}

if (! function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (! function_exists('redirect')) {
    function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }
}

if (! function_exists('back')) {
    function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        header('Location: ' . $referer);
        exit;
    }
}

if (! function_exists('old')) {
    function old(string $key, $default = '')
    {
        $old = $_SESSION['_old'] ?? [];
        return $old[$key] ?? $default;
    }
}

if (! function_exists('errors')) {
    function errors(string $key = null, $default = null)
    {
        $errors = $_SESSION['_errors'] ?? [];
        if ($key === null) {
            return $errors;
        }
        return $errors[$key] ?? $default;
    }
}

if (! function_exists('view')) {
    /**
     * Render view dari direktori views/ menggunakan layout.
     */
    function view(string $template, array $data = [], string $layout = 'layouts.app'): string
    {
        $renderPath = function (string $tpl, array $vars): string {
            extract($vars, EXTR_SKIP);
            $file = base_path('views/' . str_replace('.', '/', $tpl) . '.php');
            if (! is_file($file)) {
                throw new RuntimeException("View tidak ditemukan: {$tpl}");
            }
            ob_start();
            require $file;
            return (string) ob_get_clean();
        };

        $content = $renderPath($template, $data);
        if ($layout === '') {
            return $content;
        }
        return $renderPath($layout, array_merge($data, ['content' => $content]));
    }
}

if (! function_exists('render')) {
    function render(string $template, array $data = [], string $layout = 'layouts.app'): void
    {
        echo view($template, $data, $layout);
    }
}

if (! function_exists('layout')) {
    /**
     * Render konten yang sudah ditangkap melalui ob_start() ke dalam layout.
     * Pemakaian:
     *     ob_start();
     *     ...HTML...
     *     $content = ob_get_clean();
     *     layout('Judul Halaman', $content);
     */
    function layout(string $title, string $content, string $layoutName = 'layouts.app', array $extra = []): void
    {
        echo view($layoutName, array_merge($extra, [
            'title'   => $title,
            'content' => $content,
        ]), '');
    }
}

if (! function_exists('format_persen')) {
    function format_persen($value): string
    {
        if ($value === null || $value === '') return '-';
        return number_format((float) $value, 0, ',', '.') . '%';
    }
}

if (! function_exists('format_tanggal')) {
    function format_tanggal(?string $datetime): string
    {
        if (! $datetime) return '-';
        $bulan = ['Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'];
        $ts = strtotime($datetime);
        if ($ts === false) return '-';
        return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y H:i', $ts);
    }
}

if (! function_exists('kondisi_options')) {
    function kondisi_options(): array
    {
        $items = [];
        foreach (config('app.kondisi', []) as $key => $info) {
            $items[$key] = $info['label'] . ' (' . $info['persentase'] . '%)';
        }
        return $items;
    }
}

if (! function_exists('kondisi_persentase')) {
    function kondisi_persentase(string $key): int
    {
        return (int) (config('app.kondisi.' . $key . '.persentase', 0));
    }
}

if (! function_exists('kondisi_label')) {
    function kondisi_label(?string $key): string
    {
        return (string) (config('app.kondisi.' . $key . '.label', '-'));
    }
}

if (! function_exists('kondisi_badge')) {
    function kondisi_badge(?string $key): string
    {
        return (string) (config('app.kondisi.' . $key . '.badge', 'secondary'));
    }
}

if (! function_exists('status_pengajuan_label')) {
    function status_pengajuan_label(int $status): string
    {
        return (string) (config('app.status_pengajuan.' . $status . '.label', '-'));
    }
}

if (! function_exists('status_pengajuan_badge')) {
    function status_pengajuan_badge(int $status): string
    {
        return (string) (config('app.status_pengajuan.' . $status . '.badge', 'secondary'));
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return (string) (config('app.roles.' . $role, $role ?? '-'));
    }
}
