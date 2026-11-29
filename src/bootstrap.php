<?php

declare(strict_types=1);

function app_db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'aifl';
    $user = getenv('DB_APP_USER') ?: 'aifl_app';
    $password = getenv('DB_APP_PASSWORD') ?: '';
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('/login');
    }
    $stmt = app_db()->prepare('SELECT id,email,role,status,display_name FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh || $fresh['status'] !== 'ACTIVE') {
        $_SESSION = [];
        session_destroy();
        redirect('/login');
    }
    $_SESSION['user'] = $fresh;
    return $fresh;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

final class CsrfException extends RuntimeException {}
function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        throw new CsrfException('Invalid form token.');
    }
}

/**
 * True once migration 004 has created the messaging tables in this database.
 * Deployment-order guard: both compose stacks mount the same source, so the
 * live app must keep working until its migration is approved. Remove after.
 */
function messaging_enabled(): bool
{
    static $enabled = null;
    if ($enabled === null) {
        $stmt = app_db()->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'conversations'");
        $enabled = (int) $stmt->fetchColumn() > 0;
    }
    return $enabled;
}

/**
 * Cache-busting URL for a file under public/assets.
 * Uses the file's modification time so a CSS edit is always visible to browsers
 * that previously cached the same query string.
 */
function asset_url(string $file): string
{
    $file = ltrim($file, '/');
    $path = dirname(__DIR__) . '/public/assets/' . $file;
    $version = is_file($path) ? (string) filemtime($path) : '0';

    return '/assets/' . $file . '?v=' . $version;
}

function form_value(string $key): string
{
    return e($_POST[$key] ?? '');
}

/* --------------------------------------------------------------------------
   Presentation helpers
   The application shell, icons and status tones live here so every route
   renders the same chrome without duplicating markup in public/index.php.
   These functions never touch request data, sessions or the database.
   -------------------------------------------------------------------------- */

function aifl_icon(string $name, int $size = 18): string
{
    $paths = [
        'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>',
        'folder' => '<path d="M3.5 7.5V6a1.5 1.5 0 0 1 1.5-1.5h4l2 2h8A1.5 1.5 0 0 1 20.5 8v10A1.5 1.5 0 0 1 19 19.5H5A1.5 1.5 0 0 1 3.5 18Z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19.5c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><path d="M15.5 5.2a3.2 3.2 0 0 1 0 5.6M17.5 14.8c2 .6 3.2 2.2 3.5 4.7"/>',
        'sparkles' => '<path d="M12 4.5 13.6 9 18 10.6 13.6 12.2 12 16.7 10.4 12.2 6 10.6 10.4 9Z"/><path d="M18.5 16.5 19.2 18.3 21 19l-1.8.7-.7 1.8-.7-1.8L16 19l1.8-.7Z"/>',
        'clipboard' => '<rect x="5.5" y="4.5" width="13" height="16" rx="2"/><path d="M9 4.5V3.5h6v1"/><path d="M9 10h6M9 14h6M9 18h3"/>',
        'layers' => '<path d="M12 3.8 21 8l-9 4.2L3 8Z"/><path d="M4.2 12.4 12 16l7.8-3.6M4.2 16.3 12 19.9l7.8-3.6"/>',
        'card' => '<rect x="3" y="5.5" width="18" height="13" rx="2.2"/><path d="M3 10h18M6.5 15h4"/>',
        'chart' => '<path d="M4 20V4"/><path d="M4 20h16"/><rect x="7" y="12" width="3" height="5" rx=".8"/><rect x="12" y="8.5" width="3" height="8.5" rx=".8"/><rect x="17" y="5.5" width="3" height="11.5" rx=".8"/>',
        'shield' => '<path d="M12 3.5 19.5 6v5.2c0 4.6-3.1 7.9-7.5 9.3-4.4-1.4-7.5-4.7-7.5-9.3V6Z"/><path d="m9 11.8 2.1 2.1 4-4.2"/>',
        'list' => '<path d="M8 6.5h12M8 12h12M8 17.5h12"/><circle cx="4.2" cy="6.5" r="1.1"/><circle cx="4.2" cy="12" r="1.1"/><circle cx="4.2" cy="17.5" r="1.1"/>',
        'tag' => '<path d="M3.5 12.2V4.8a1.3 1.3 0 0 1 1.3-1.3h7.4l8.3 8.3a1.8 1.8 0 0 1 0 2.6l-6.1 6.1a1.8 1.8 0 0 1-2.6 0Z"/><circle cx="8" cy="8" r="1.5"/>',
        'megaphone' => '<path d="M4 10v4a1.5 1.5 0 0 0 1.5 1.5H7l6.5 3.5v-14L7 8.5H5.5A1.5 1.5 0 0 0 4 10Z"/><path d="M17.5 9a4 4 0 0 1 0 6"/><path d="M8 15.5V19"/>',
        'cash' => '<rect x="3" y="6" width="18" height="12" rx="2.2"/><circle cx="12" cy="12" r="3"/><path d="M6.5 9.5v5M17.5 9.5v5"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c.7-3.9 3.4-6 7-6s6.3 2.1 7 6"/>',
        'logout' => '<path d="M14 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-2"/><path d="M10 12h10M17 9l3 3-3 3"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'arrow' => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'alert' => '<path d="M12 4 21 19.5H3Z"/><path d="M12 10v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
        'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7.5a4 4 0 0 1 8 0V10"/>',
        'mail' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M4 4l16 16"/><path d="M9.9 6.2A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-3.2 3.9M6.1 7.4A17.2 17.2 0 0 0 2.5 12S6 18.5 12 18.5a9.4 9.4 0 0 0 3.9-.8"/><path d="M10.2 10.2a2.6 2.6 0 0 0 3.6 3.6"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'briefcase' => '<rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M9 7.5V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5v2M3 12h18"/>',
        'bolt' => '<path d="M13 3 5 14h6l-1 7 8-11h-6Z"/>',
        'edit' => '<path d="M4 20h4l10-10a2.1 2.1 0 0 0-3-3L5 17Z"/><path d="m14 6 4 4"/>',
    ];
    $path = $paths[$name] ?? $paths['info'];
    $size = max(12, min(48, $size));

    return '<svg class="icon" viewBox="0 0 24 24" width="' . $size . '" height="' . $size
        . '" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $path . '</svg>';
}

function aifl_brand(int $size = 22): string
{
    return '<span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" width="' . $size . '" height="' . $size . '" fill="none">'
        . '<path d="M16 27V13" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>'
        . '<path d="M16 17 9 11M16 13.5 23 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'
        . '<circle cx="8.5" cy="9.5" r="3" fill="#F18C62"/><circle cx="23.5" cy="7.5" r="3" fill="#608BFF"/>'
        . '<circle cx="16" cy="13" r="1.8" fill="currentColor"/></svg></span>'
        . '<span class="brand-word">AIFL<span class="brand-dot">.</span></span>';
}

function aifl_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'AI';
}

function aifl_discipline_icon(string $service): string
{
    $name = strtolower($service);
    $matches = [
        'vision' => 'eye', 'image' => 'eye',
        'language' => 'search', 'nlp' => 'search', 'text' => 'search', 'retrieval' => 'search',
        'generative' => 'sparkles', 'content' => 'sparkles', 'creative' => 'sparkles',
        'automation' => 'bolt', 'agent' => 'bolt', 'workflow' => 'bolt',
        'data' => 'layers', 'machine' => 'layers', 'model' => 'layers', 'ml' => 'layers',
        'analytic' => 'chart', 'forecast' => 'chart', 'insight' => 'chart',
        'security' => 'shield',
    ];
    foreach ($matches as $needle => $icon) {
        if (str_contains($name, $needle)) {
            return aifl_icon($icon, 64);
        }
    }
    return aifl_icon('sparkles', 64);
}

function aifl_gig_art(string $service): string
{
    $variant = ['', 'gig-art--orange', 'gig-art--green'][crc32($service) % 3];
    return '<div class="gig-art ' . $variant . '"><span class="gig-art-label">' . e($service) . '</span>' . aifl_discipline_icon($service) . '</div>';
}

function aifl_role_label(string $role): string
{
    return match ($role) {
        'CLIENT' => 'Client workspace',
        'FREELANCER' => 'Freelancer workspace',
        'ADMIN' => 'Administrator',
        'MANAGER' => 'Manager',
        default => 'Workspace',
    };
}

/**
 * Semantic tone for a raw status enum. Colour is never the only signal: the
 * badge always keeps its text, and the tone class only adds a dot/accent.
 */
function aifl_status_tone(string $status): ?string
{
    return match ($status) {
        'DRAFT', 'ARCHIVED', 'WITHDRAWN', 'DISMISSED', 'UNAVAILABLE', 'ENTRY', 'MANAGER' => 'neutral',
        'OPEN', 'IN_PROGRESS', 'DELIVERED', 'INTERMEDIATE', 'CLIENT', 'ADMIN', 'BASIC', 'STANDARD' => 'info',
        'ASSIGNED', 'PUBLISHED', 'ACCEPTED', 'CONFIRMED', 'COMPLETED', 'RESOLVED', 'ACTIVE', 'AVAILABLE', 'FREELANCER', 'EXPERT', 'PREMIUM' => 'success',
        'SUBMITTED_FOR_REVIEW', 'PAUSED', 'PENDING', 'SUBMITTED', 'REVISION_REQUESTED', 'IN_REVIEW', 'LIMITED' => 'warn',
        'CANCELLED', 'REJECTED', 'SUSPENDED' => 'danger',
        default => null,
    };
}

/**
 * Presentation-only pass over already-escaped page HTML: raw enum badges get a
 * tone class. Mixed-case labels and values with punctuation are left alone.
 */
function aifl_decorate_status_badges(string $html): string
{
    return preg_replace_callback(
        '~<span class="badge">([A-Z][A-Z_]{1,28})</span>~',
        static function (array $match): string {
            $tone = aifl_status_tone($match[1]);
            return $tone === null
                ? $match[0]
                : '<span class="badge badge--' . $tone . '">' . $match[1] . '</span>';
        },
        $html
    ) ?? $html;
}

/**
 * Role-aware sidebar model. Each item is [label, href, icon name]. Duplicate
 * destinations from the legacy top bar are consolidated into groups.
 */
function aifl_nav_model(string $role): array
{
    $groups = match ($role) {
        'CLIENT' => [
            'Workspace' => [
                ['Overview', '/dashboard', 'dashboard'],
                ['My projects', '/my/projects', 'folder'],
            ],
            'Hire' => [
                ['Post a project', '/projects/new', 'plus'],
                ['Find talent', '/freelancers', 'users'],
                ['Browse services', '/gigs', 'sparkles'],
            ],
            'Work' => [
                ['Orders', '/my/orders', 'clipboard'],
                ['Assignments', '/my/assignments', 'layers'],
                ['Payments', '/my/payments', 'card'],
            ],
        ],
        'FREELANCER' => [
            'Workspace' => [
                ['Overview', '/dashboard', 'dashboard'],
                ['Find projects', '/projects', 'search'],
            ],
            'Sell' => [
                ['My gigs', '/my/gigs', 'layers'],
                ['Create a gig', '/gigs/new', 'plus'],
            ],
            'Deliver' => [
                ['Orders', '/my/orders', 'clipboard'],
                ['Assignments', '/my/assignments', 'briefcase'],
                ['Payments', '/my/payments', 'card'],
            ],
        ],
        'ADMIN' => [
            'Operations' => [
                ['Overview', '/dashboard', 'dashboard'],
                ['Accounts', '/admin/accounts', 'users'],
                ['Platform activity', '/admin/activity', 'chart'],
            ],
            'Catalog' => [
                ['Services', '/admin/services', 'tag'],
                ['Skills', '/admin/skills', 'bolt'],
            ],
            'Trust & finance' => [
                ['Payments', '/admin/payments', 'cash'],
                ['Disputes', '/admin/disputes', 'shield'],
                ['Announcements', '/admin/announcements', 'megaphone'],
            ],
            'Insights' => [
                ['Reports', '/reports', 'chart'],
            ],
        ],
        'MANAGER' => [
            'Insights' => [
                ['Overview', '/dashboard', 'dashboard'],
                ['Reports', '/reports', 'chart'],
            ],
        ],
        default => [],
    };
    if (messaging_enabled()) {
        if ($role === 'CLIENT') { $groups['Work'][] = ['Messages', '/messages', 'mail']; }
        if ($role === 'FREELANCER') { $groups['Deliver'][] = ['Messages', '/messages', 'mail']; }
    }
    return $groups;
}

function aifl_current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return rtrim($path, '/') ?: '/';
}

/**
 * Finds the one nav item that owns the current URL, preferring exact matches
 * over prefix matches (so /projects/new does not also light up /projects).
 */
function aifl_nav_state(array $groups, string $path): array
{
    $best = null;
    foreach ($groups as $groupLabel => $items) {
        foreach ($items as $item) {
            [$label, $href] = $item;
            $exact = $href === $path;
            $prefix = $href !== '/dashboard' && str_starts_with($path, rtrim($href, '/') . '/');
            if (!$exact && !$prefix) {
                continue;
            }
            $score = $exact ? 1000 + strlen($href) : strlen($href);
            if ($best === null || $score > $best['score']) {
                $best = ['score' => $score, 'href' => $href, 'label' => $label, 'group' => $groupLabel];
            }
        }
    }
    return $best ?? ['score' => 0, 'href' => '', 'label' => '', 'group' => ''];
}

function aifl_sidebar(array $user, array $groups, array $active): string
{
    $html = '<aside class="sidebar" id="sidebar" aria-label="Workspace navigation">';
    $html .= '<div class="sidebar-head"><a class="brand" href="/dashboard" aria-label="AIFL dashboard">' . aifl_brand() . '</a>'
        . '<button type="button" class="icon-btn sidebar-collapse" data-sidebar-collapse aria-label="Collapse sidebar" aria-pressed="false">'
        . '<svg class="icon collapse-glyph" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 6-6 6 6 6"/><path d="M20 4v16"/></svg>'
        . '</button></div>';

    $html .= '<nav class="side-nav" aria-label="Sections">';
    foreach ($groups as $groupLabel => $items) {
        $html .= '<div class="side-group"><p class="side-group-label">' . e($groupLabel) . '</p><ul>';
        foreach ($items as $item) {
            [$label, $href, $icon] = $item;
            $current = $href === $active['href'];
            $html .= '<li><a href="' . e($href) . '" title="' . e($label) . '"' . ($current ? ' class="is-active" aria-current="page"' : '') . '>'
                . aifl_icon($icon) . '<span class="side-link-label">' . e($label) . '</span></a></li>';
        }
        $html .= '</ul></div>';
    }
    $html .= '</nav>';

    $html .= '<div class="side-account">'
        . '<a class="side-user" href="/profile" title="Profile">'
        . '<span class="avatar" aria-hidden="true">' . e(aifl_initials((string) $user['display_name'])) . '</span>'
        . '<span class="side-user-copy"><strong>' . e($user['display_name']) . '</strong><small>' . e(aifl_role_label((string) $user['role'])) . '</small></span>'
        . '</a>'
        . '<form method="post" action="/logout" class="side-logout-form"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<button class="side-logout" type="submit" title="Log out">' . aifl_icon('logout') . '<span class="side-link-label">Log out</span></button></form>'
        . '</div></aside>';

    return $html;
}

function aifl_topbar(array $user, array $active, string $title): string
{
    $crumb = $title;
    if ($active['label'] !== '' && $active['label'] !== $title && $title !== 'Dashboard') {
        $crumb = $active['label'];
    }

    return '<header class="topbar">'
        . '<button type="button" class="icon-btn drawer-toggle" data-drawer-open aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation">' . aifl_icon('menu', 20) . '</button>'
        . '<nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/dashboard">' . e(aifl_role_label((string) $user['role'])) . '</a></li><li aria-current="page">' . e($crumb) . '</li></ol></nav>'
        . '<div class="topbar-actions">'
        . '<span class="badge badge--role">' . e((string) $user['role']) . '</span>'
        . '<details class="account-menu"><summary aria-label="Account menu"><span class="avatar avatar--sm" aria-hidden="true">' . e(aifl_initials((string) $user['display_name'])) . '</span>' . aifl_icon('chevron', 14) . '</summary>'
        . '<div class="menu-popover" role="group" aria-label="Account">'
        . '<div class="menu-id"><strong>' . e($user['display_name']) . '</strong><small>' . e((string) $user['email']) . '</small></div>'
        . '<a href="/profile">' . aifl_icon('user', 16) . 'Profile</a>'
        . '<a href="/dashboard">' . aifl_icon('dashboard', 16) . 'Dashboard</a>'
        . '<form method="post" action="/logout"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button type="submit">' . aifl_icon('logout', 16) . 'Log out</button></form>'
        . '</div></details>'
        . '</div></header>';
}

function aifl_app_footer(): string
{
    return '<footer class="workspace-footer"><p>&copy; 2026 AIFL</p><p>Simulated marketplace &middot; USD ledger &middot; No real funds are transferred.</p></footer>';
}

function aifl_auth_aside(string $kind): string
{
    if ($kind === 'register') {
        return '<p class="eyebrow"><span class="signal-dot"></span>Join AIFL</p>'
            . '<h2>Bring a brief.<br>Or bring <em>your craft</em>.</h2>'
            . '<p class="auth-lede">One accountable place to hire AI specialists, sell packaged services and keep every engagement on record.</p>'
            . '<ul class="auth-points">'
            . '<li>Six AI disciplines with clear service categories</li>'
            . '<li>Client and freelancer accounts share one workflow</li>'
            . '<li>Simulated payments, reviews and dispute records</li>'
            . '</ul>'
            . '<figure class="auth-art"><canvas data-neural-canvas aria-hidden="true"></canvas><figcaption class="auth-art-caption"><span class="signal-dot orange"></span>Neural field &middot; ambient, reduced-motion aware</figcaption></figure>';
    }

    return '<p class="eyebrow"><span class="signal-dot"></span>Intelligence in motion</p>'
        . '<h2>The work is <em>specialised</em>.<br>So is the marketplace.</h2>'
        . '<p class="auth-lede">Sign in to review proposals, manage delivery and follow every project record from brief to review.</p>'
        . '<ul class="auth-points">'
        . '<li>Projects, proposals and assignments in one place</li>'
        . '<li>Services, orders and simulated payment records</li>'
        . '<li>Reviews and private disputes with a clear trail</li>'
        . '</ul>'
        . '<figure class="auth-art"><canvas data-neural-canvas aria-hidden="true"></canvas><figcaption class="auth-art-caption"><span class="signal-dot orange"></span>Neural field &middot; ambient, reduced-motion aware</figcaption></figure>';
}

/**
 * Shared document shell.
 *
 * $options['auth'] = 'login'|'register' renders the split-screen authentication
 * layout. $options['eyebrow'] overrides the page eyebrow. Signed-in requests get
 * the sidebar workspace; guests get the marketing header.
 */
function layout(string $title, string $content, array $options = []): void
{
    $user = current_user();
    $content = aifl_decorate_status_badges($content);
    $path = aifl_current_path();
    $themeColor = '#08090D';

    $head = '<meta name="description" content="AIFL connects organisations with AI freelancers for project work, packaged services and accountable delivery.">'
        . '<meta name="theme-color" content="' . $themeColor . '">'
        . '<link rel="icon" href="/favicon.svg" type="image/svg+xml">'
        . '<link rel="preload" href="/assets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="preload" href="/assets/fonts/instrument-serif-italic.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="stylesheet" href="' . e(asset_url('app.css')) . '">'
        . '<link rel="stylesheet" href="' . e(asset_url('profile.css')) . '">'
        . '<script src="' . e(asset_url('app.js')) . '" defer></script>';

    $authKind = $options['auth'] ?? null;
    $docTitle = e($title) . ' · AIFL';

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $docTitle . '</title>' . $head . '</head><body>'
        . '<a class="skip-link" href="#main">Skip to content</a>';

    if ($authKind !== null) {
        $foot = $options['foot'] ?? '';
        echo '<div class="auth-shell">'
            . '<main class="auth-main" id="main">'
            . '<div class="auth-top"><a class="brand" href="/" aria-label="AIFL home">' . aifl_brand() . '</a>'
            . '<a class="auth-help" href="/">Back to homepage</a></div>'
            . '<div class="auth-card"><p class="eyebrow"><span class="signal-dot"></span>' . ($authKind === 'register' ? 'Create an account' : 'Welcome back') . '</p>'
            . '<h1 class="auth-title">' . e($title) . '</h1>'
            . ($options['subtitle'] ? '<p class="auth-subtitle">' . e($options['subtitle']) . '</p>' : '')
            . $content
            . ($foot !== '' ? '<div class="auth-foot">' . $foot . '</div>' : '')
            . '</div>'
            . '<p class="auth-legal">&copy; 2026 AIFL &middot; Simulated marketplace &middot; No real funds are transferred.</p>'
            . '</main>'
            . '<aside class="auth-visual">' . aifl_auth_aside($authKind) . '</aside>'
            . '</div></body></html>';
        return;
    }

    if ($user) {
        $groups = aifl_nav_model((string) $user['role']);
        $active = aifl_nav_state($groups, $path);
        $eyebrow = $options['eyebrow'] ?? ($active['group'] !== '' ? $active['group'] : aifl_role_label((string) $user['role']));

        echo '<div class="app" data-app>'
            . '<div class="drawer-scrim" data-drawer-close hidden></div>'
            . '<button type="button" class="drawer-close" data-drawer-close aria-label="Close navigation">' . aifl_icon('close', 20) . '</button>'
            . aifl_sidebar($user, $groups, $active)
            . '<div class="workspace">'
            . aifl_topbar($user, $active, $title)
            . '<main id="main" class="workspace-main"><div class="page-shell">'
            . '<header class="page-head"><p class="eyebrow">' . e($eyebrow) . '</p><h1>' . e($title) . '</h1>'
            . (!empty($options['lede']) ? '<p class="page-lede">' . e($options['lede']) . '</p>' : '')
            . '</header>' . $content . '</div></main>'
            . aifl_app_footer()
            . '</div></div></body></html>';
        return;
    }

    echo '<header class="site-header"><div class="nav-shell">'
        . '<a class="brand" href="/" aria-label="AIFL home">' . aifl_brand() . '</a>'
        . '<nav class="nav-primary" aria-label="Primary"><a href="/projects">Find work</a><a href="/freelancers">Find talent</a><a href="/gigs">Explore services</a></nav>'
        . '<div class="nav-actions"><a class="nav-login" href="/login">Log in</a><a class="btn btn-primary btn-sm" href="/register">Get started</a></div>'
        . '</div></header>'
        . '<main id="main" class="guest-main"><div class="page-shell">'
        . '<header class="page-head"><p class="eyebrow">' . e($options['eyebrow'] ?? 'AIFL workspace') . '</p><h1>' . e($title) . '</h1></header>'
        . $content . '</div></main>'
        . '<footer class="site-footer"><div class="footer-base"><p>&copy; 2026 AIFL</p><p>Simulated marketplace &middot; USD ledger &middot; No real funds are transferred.</p></div></footer>'
        . '</body></html>';
}

session_name('aifl_session');
session_set_cookie_params([
    'httponly' => true,
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'samesite' => 'Lax',
]);
session_start();
