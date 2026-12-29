<?php
declare(strict_types=1);

/** Escape output for HTML (XSS protection). Use for ALL user/DB data in views. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['rankgrow_config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($config) || !array_key_exists($part, $config)) {
            return $default;
        }
        $config = $config[$part];
    }
    return $config;
}

function app_url(string $path = '/'): string
{
    return config('app.url') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : app_url($path)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int,array{type:string,message:string}> */
function pull_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function set_old(array $input): void
{
    unset($input['password'], $input['password_confirmation'], $input['_csrf']);
    $_SESSION['_old'] = $input;
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent) && !empty($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], $sent);
}

function csrf_rotate(): void
{
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

/* ---------------- Auth helpers ---------------- */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? null) === 'admin';
}

/* ---------------- Misc ---------------- */

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

function money_inr(float|int|string $amount): string
{
    return '₹' . number_format((float) $amount, ((float) $amount == (int) $amount) ? 0 : 2);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    return date('d M Y', strtotime($datetime));
}

/**
 * Render a view inside the main layout.
 * $data keys: title, meta_description, canonical, breadcrumbs, plus view vars.
 */
function render(string $view, array $data = []): void
{
    $data['title'] = $data['title'] ?? config('app.name');
    $data['meta_description'] = $data['meta_description']
        ?? 'RankGrow — Get Discovered. Grow Organically. Website directory and SEO growth platform.';
    $data['canonical'] = $data['canonical'] ?? app_url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    extract($data, EXTR_SKIP);
    $viewFile = BASE_PATH . '/views/' . $view . '.php';
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    require BASE_PATH . '/views/layouts/main.php';
    clear_old();
}

/* ---------------- Website listing status ---------------- */

function website_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'changes_requested' => 'Changes Requested',
        'suspended' => 'Suspended',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function website_status_badge(string $status): string
{
    $class = match ($status) {
        'approved' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'rejected', 'suspended' => 'text-bg-danger',
        'changes_requested' => 'text-bg-info',
        default => 'text-bg-secondary',
    };
    return '<span class="badge ' . $class . '">' . e(website_status_label($status)) . '</span>';
}

function abort(int $status, string $message = ''): never
{
    http_response_code($status);
    $view = $status === 404 ? 'pages/errors/404' : 'pages/errors/500';
    render($view, [
        'title' => $status . ' — ' . config('app.name'),
        'message' => $message,
        'meta_description' => $message ?: 'Page not found on RankGrow.',
    ]);
    exit;
}

/** Password policy (Phase 5): 8+ characters with a letter and a number. */
function password_policy_error(string $password): ?string
{
    if (mb_strlen($password) < 8) {
        return 'Your password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Your password must contain at least one letter and one number.';
    }
    return null;
}

/**
 * Simple pagination helper.
 * @return array{page:int, per_page:int, offset:int, total:int, pages:int}
 */
function paginate(int $total, int $perPage = 20): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = min($page, $pages);
    return [
        'page' => $page,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
        'total' => $total,
        'pages' => $pages,
    ];
}

/** Render Bootstrap pagination links preserving current query params. */
function pagination_links(array $pagination): string
{
    if (($pagination['pages'] ?? 1) <= 1) {
        return '';
    }
    $params = $_GET;
    $html = '<nav aria-label="Pagination"><ul class="pagination justify-content-center mt-4">';
    for ($i = 1; $i <= $pagination['pages']; $i++) {
        $params['page'] = $i;
        $active = $i === $pagination['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?'
            . e(http_build_query($params)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}
