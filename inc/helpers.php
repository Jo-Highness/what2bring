<?php
declare(strict_types=1);

/** HTML-escape for output. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** URL-safe secret token, >=128 bit by default. */
function token_new(int $bytes = 16): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

/**
 * Neutralise spreadsheet formulas in CSV cells (CSV/formula injection): participant
 * names/details are public input and the export is opened in Excel/LibreOffice.
 */
function csv_safe(string $v): string
{
    return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
}

/** Stable, non-reversible dedup key for an e-mail address. */
function email_hash(string $email): string
{
    return hash_hmac('sha256', mb_strtolower(trim($email)), (string) cfg('app_pepper'));
}

function base_url(): string
{
    return rtrim((string) cfg('base_url'), '/');
}

/** Build an internal URL via the query-based router (works without mod_rewrite). */
function url(string $route, array $params = []): string
{
    return base_url() . '/index.php?' . http_build_query(['r' => $route] + $params);
}

/** Public, shareable link for a poll. */
function poll_link(string $token): string
{
    return base_url() . '/index.php?' . http_build_query(['r' => 'poll', 'token' => $token]);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function redirect_route(string $route, array $params = []): never
{
    redirect(url($route, $params));
}

function is_valid_email(string $email): bool
{
    return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

/* --- flash messages + sticky form values (session-backed) --- */
function flash(string $msg, string $type = 'info'): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Keep rejected form input for the next display of exactly this form ($form, e.g. 'poll:5'). */
function set_old(string $form, array $data): void
{
    $_SESSION['old'] = ['form' => $form, 'data' => $data];
}

/** Rejected input of $form (null if there is none). Shown once, like flash messages. */
function take_old(string $form): ?array
{
    $old = $_SESSION['old'] ?? null;
    unset($_SESSION['old']);
    return is_array($old) && ($old['form'] ?? null) === $form ? $old['data'] : null;
}

/** Asset URL that changes with the file, so browsers never combine new pages with old CSS/JS. */
function asset_url(string $file): string
{
    $v = W2B_VERSION . '-' . (int) @filemtime(__DIR__ . '/../public/assets/' . $file);
    return base_url() . '/assets/' . $file . '?v=' . $v;
}

/** Long date (localized weekday) from an ISO YYYY-MM-DD string. */
function fmt_date(?string $iso): string
{
    if (!$iso) {
        return '';
    }
    $t = strtotime($iso);
    if ($t === false) {
        return $iso;
    }
    $weekdays = [
        'de' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
        'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        'es' => ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
    ];
    $lang = function_exists('current_lang') ? current_lang() : 'de';
    $days = $weekdays[$lang] ?? $weekdays['de'];
    return $days[(int) date('w', $t)] . ', ' . date('d.m.Y', $t);
}

/**
 * Render a template inside the shared layout and echo the result.
 * $public=true marks user-facing pages (kept out of admin nav).
 */
function view(string $template, array $vars, string $title, bool $public = false): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../templates/' . $template . '.php';
    $content = ob_get_clean();
    $flashes = take_flashes();
    require __DIR__ . '/../templates/layout.php';
}
