<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/healthz') {
    try {
        app_db()->query('SELECT 1');
        header('Content-Type: text/plain; charset=utf-8');
        echo "ok\n";
    } catch (Throwable) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo "unavailable\n";
    }
    exit;
}

function alert_message(string $message, bool $success = false): string
{
    return '<div class="alert ' . ($success ? 'success' : '') . '">' . e($message) . '</div>';
}

function message_contact_button(int $otherUserId, string $label = 'Message'): string
{
    if (!messaging_enabled()) {
        return '';
    }
    return '<form method="post" action="/messages/start" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="user_id" value="' . $otherUserId . '"><button class="btn btn-ghost btn-sm" type="submit">' . e($label) . '</button></form>';
}

/** Null when the client may still edit the brief; otherwise the reason it is locked. */
function project_edit_block_reason(array $project): ?string
{
    if ($project['status'] === 'DRAFT') {
        return null;
    }
    if ($project['status'] === 'OPEN') {
        $stmt = app_db()->prepare("SELECT COUNT(*) FROM proposals WHERE project_id=? AND status='SUBMITTED'");
        $stmt->execute([$project['id']]);
        return (int) $stmt->fetchColumn() === 0 ? null : 'This project has active proposals, so the brief is locked to keep those offers valid.';
    }
    return match ($project['status']) {
        'CANCELLED' => 'Cancelled projects are read-only.',
        'COMPLETED' => 'Completed projects are kept as a permanent record.',
        default => 'Work has been assigned, so the brief is locked. Use the assignment workflow or raise a dispute instead.',
    };
}

function password_toggle(): string
{
    return '<button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">'
        . '<span class="eye-on">' . aifl_icon('eye', 17) . '</span>'
        . '<span class="eye-off" hidden>' . aifl_icon('eye-off', 17) . '</span></button>';
}

function login_form(string $error = ''): string
{
    return '<form method="post" action="/login" class="auth-form">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . ($error !== '' ? alert_message($error) : '')
        . '<div class="field"><label for="login-email">Email</label><input id="login-email" type="email" name="email" required autocomplete="email" value="' . form_value('email') . '"></div>'
        . '<div class="field"><label for="login-password">Password</label><div class="field-password"><input id="login-password" type="password" name="password" required autocomplete="current-password">' . password_toggle() . '</div></div>'
        . '<button class="btn btn-primary btn-block" type="submit">Sign in</button>'
        . '</form>';
}

function register_form(string $error = ''): string
{
    $role = form_value('role');
    $client = $role !== 'FREELANCER';

    return '<form method="post" action="/register" class="auth-form">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . ($error !== '' ? alert_message($error) : '')
        . '<div class="field"><label for="register-name">Display name</label><input id="register-name" name="display_name" maxlength="100" required autocomplete="name" value="' . form_value('display_name') . '"></div>'
        . '<div class="field"><label for="register-email">Email</label><input id="register-email" type="email" name="email" maxlength="254" required autocomplete="email" value="' . form_value('email') . '"></div>'
        . '<div class="field"><label for="register-password">Password</label><div class="field-password"><input id="register-password" type="password" name="password" minlength="10" required autocomplete="new-password" aria-describedby="register-password-hint">' . password_toggle() . '</div><p class="field-hint" id="register-password-hint">At least 10 characters.</p></div>'
        . '<fieldset class="role-picker"><legend>Account type</legend><div class="role-options">'
        . '<label class="role-option"><input type="radio" name="role" value="CLIENT" required' . ($client ? ' checked' : '') . '><span class="role-glyph" aria-hidden="true">' . aifl_icon('briefcase', 16) . '</span><span class="role-copy"><strong>Client</strong><small>I want to hire AI talent.</small></span></label>'
        . '<label class="role-option"><input type="radio" name="role" value="FREELANCER" required' . (!$client ? ' checked' : '') . '><span class="role-glyph" aria-hidden="true">' . aifl_icon('sparkles', 16) . '</span><span class="role-copy"><strong>Freelancer</strong><small>I want to provide AI services.</small></span></label>'
        . '</div></fieldset>'
        . '<button class="btn btn-primary btn-block" type="submit">Create account</button>'
        . '</form>';
}

try {
    if ($path === '/' && $method === 'GET') {
        if (current_user()) {
            redirect('/dashboard');
        }
        require dirname(__DIR__) . '/src/views/home.php';
        exit;
    }

    if ($path === '/logout' && $method === 'POST') {
        verify_csrf();
        $_SESSION = [];
        session_destroy();
        redirect('/login');
    }

    if ($path === '/login' && $method === 'GET') {
        if (current_user()) {
            redirect('/dashboard');
        }
        layout('Log in', login_form(), [
            'auth' => 'login',
            'subtitle' => 'Continue to your workspace and pick up where you left off.',
            'foot' => 'New here? <a href="/register">Create an account</a>.',
        ]);
        exit;
    }
    if ($path === '/login' && $method === 'POST') {
        verify_csrf();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $stmt = app_db()->prepare('SELECT id,email,password_hash,role,status,display_name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || $user['status'] !== 'ACTIVE' || !password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
            http_response_code(401);
            layout('Log in', login_form('The email or password is not correct.'), [
                'auth' => 'login',
                'subtitle' => 'Continue to your workspace and pick up where you left off.',
                'foot' => 'New here? <a href="/register">Create an account</a>.',
            ]);
            exit;
        }
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        redirect('/dashboard');
    }

    if ($path === '/register' && $method === 'GET') {
        if (current_user()) {
            redirect('/dashboard');
        }
        layout('Create your account', register_form(), [
            'auth' => 'register',
            'subtitle' => 'One account for hiring AI talent or delivering AI services.',
            'foot' => 'Already have an account? <a href="/login">Sign in</a>.',
        ]);
        exit;
    }
    if ($path === '/register' && $method === 'POST') {
        verify_csrf();
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? '');
        if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || !in_array($role, ['CLIENT', 'FREELANCER'], true)) {
            http_response_code(422);
            layout('Create your account', register_form('Use a valid name, email, password of at least 10 characters and account type.'), [
                'auth' => 'register',
                'subtitle' => 'One account for hiring AI talent or delivering AI services.',
                'foot' => 'Already have an account? <a href="/login">Sign in</a>.',
            ]);
            exit;
        }
        $db = app_db();
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('INSERT INTO users(email,password_hash,role,display_name) VALUES(?,?,?,?)');
            $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $role, $name]);
            $id = (int) $db->lastInsertId();
            $db->prepare($role === 'CLIENT' ? 'INSERT INTO client_profiles(user_id) VALUES(?)' : 'INSERT INTO freelancer_profiles(user_id) VALUES(?)')->execute([$id]);
            $db->commit();
        } catch (PDOException $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ((int) $error->errorInfo[1] === 1062) {
                http_response_code(409);
                layout('Create your account', register_form('That email is already registered. Try signing in instead.'), [
                    'auth' => 'register',
                    'subtitle' => 'One account for hiring AI talent or delivering AI services.',
                    'foot' => 'Already have an account? <a href="/login">Sign in</a>.',
                ]);
                exit;
            }
            throw $error;
        }
        redirect('/login');
    }

    $user = require_user();

    if ($path === '/dashboard' && $method === 'GET') {
        $db = app_db();
        $tile = fn(string $label, string $value, string $note, string $tone, string $icon): string =>
            '<div class="metric-tile metric-tile--' . $tone . '"><span class="metric-label">' . aifl_icon($icon, 14) . e($label) . '</span>'
            . '<strong class="metric-tile-value">' . e($value) . '</strong><span class="metric-tile-note">' . e($note) . '</span></div>';

        if ($user['role'] === 'CLIENT') {
            $stmt = $db->prepare('SELECT status, COUNT(*) total FROM projects WHERE client_id = ? GROUP BY status ORDER BY status');
            $stmt->execute([$user['id']]);
            $rows = $stmt->fetchAll();
            $statusTotals = [];
            foreach ($rows as $row) {
                $statusTotals[$row['status']] = (int) $row['total'];
            }
            $orders = $db->prepare("SELECT COUNT(*) FROM gig_orders WHERE client_id=? AND status IN ('PENDING','IN_PROGRESS','DELIVERED','REVISION_REQUESTED')");
            $orders->execute([$user['id']]);
            $orderCount = (int) $orders->fetchColumn();
            $proposals = $db->prepare("SELECT COUNT(*) FROM proposals p JOIN projects pr ON pr.id=p.project_id WHERE pr.client_id=? AND p.status='SUBMITTED'");
            $proposals->execute([$user['id']]);
            $proposalCount = (int) $proposals->fetchColumn();
            $recent = $db->prepare('SELECT p.id,p.title,p.status,p.budget_min,p.budget_max,s.name service_name,(SELECT COUNT(*) FROM proposals pr WHERE pr.project_id=p.id) proposal_count FROM projects p JOIN ai_services s ON s.id=p.service_id WHERE p.client_id=? ORDER BY p.updated_at DESC,p.id DESC LIMIT 4');
            $recent->execute([$user['id']]);
            $recentRows = $recent->fetchAll();
            $maxStatus = $statusTotals ? max($statusTotals) : 1;

            $content = '<section class="welcome-strip"><div><p class="eyebrow"><span class="signal-dot"></span>Hiring workspace</p><h2>Hire with a clear record.</h2><p>Post a brief, compare proposals and follow delivery from assignment to simulated payment.</p></div>'
                . '<div class="welcome-actions"><a class="btn btn-primary" href="/projects/new">Post a project</a><a class="btn btn-ghost" href="/freelancers">Find talent</a></div></section>';
            $content .= '<div class="metric-grid">'
                . $tile('Projects', (string) array_sum($statusTotals), 'Total created', 'info', 'folder')
                . $tile('Proposals', (string) $proposalCount, 'Waiting for your review', 'accent', 'clipboard')
                . $tile('Completed', (string) ($statusTotals['COMPLETED'] ?? 0), 'Projects finished', 'success', 'check')
                . $tile('Active orders', (string) $orderCount, 'Service orders in flight', 'neutral', 'briefcase')
                . '</div>';
            $content .= '<div class="split-grid"><section class="panel"><div class="panel-head"><div><h2>Recent projects</h2><p class="panel-lede">Latest briefs by last update.</p></div><a class="link-arrow" href="/my/projects">All projects ' . aifl_icon('arrow', 15) . '</a></div>';
            $content .= $recentRows
                ? '<div class="list-stack">' . implode('', array_map(fn($p) => '<div class="list-row"><div class="list-row-main"><strong><a href="/projects/' . e($p['id']) . '">' . e($p['title']) . '</a></strong><small>' . e($p['service_name']) . ' &middot; $' . e($p['budget_min']) . '–$' . e($p['budget_max']) . ' &middot; ' . e($p['proposal_count']) . ' proposals</small></div><div class="list-row-side"><span class="badge">' . e($p['status']) . '</span><a class="btn btn-ghost btn-sm" href="/projects/' . e($p['id']) . '">Open</a></div></div>', $recentRows)) . '</div>'
                : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('folder', 20) . '</span><h3>Your hiring workspace is ready</h3><p>Post your first project to start receiving proposals from AI specialists.</p><a class="btn btn-primary" href="/projects/new">Post a project</a></div>';
            $content .= '</section><div class="list-stack">';
            $content .= '<section class="panel"><div class="panel-head"><div><h2>Needs your attention</h2><p class="panel-lede">Where your next decision is waiting.</p></div></div><div class="list-stack">'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($proposalCount) . ' proposals awaiting review</strong><small>Compare offers on your open briefs.</small></div><a class="btn btn-ghost btn-sm" href="/my/projects">Review</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($orderCount) . ' active gig orders</strong><small>Track delivery in your order queue.</small></div><a class="btn btn-ghost btn-sm" href="/my/orders">Open</a></div>'
                . '</div></section>';
            $content .= '<section class="panel"><div class="panel-head"><div><h2>Project status</h2><p class="panel-lede">Every brief you have created.</p></div></div>';
            $content .= $statusTotals
                ? '<div class="status-breakdown">' . implode('', array_map(function ($status, $total) use ($maxStatus) {
                    $tone = aifl_status_tone((string) $status) ?? 'neutral';
                    $width = max(6, (int) round($total / $maxStatus * 100));
                    return '<div class="status-line"><span>' . e(str_replace('_', ' ', (string) $status)) . '</span><div class="status-track"><i class="is-' . $tone . '" style="width:' . $width . '%"></i></div><b>' . e($total) . '</b></div>';
                }, array_keys($statusTotals), $statusTotals)) . '</div>'
                : '<p class="muted">Status appears once you create a project.</p>';
            $content .= '</section></div></div>';
        } elseif ($user['role'] === 'FREELANCER') {
            $proposals = $db->prepare("SELECT COUNT(*) FROM proposals WHERE freelancer_id=? AND status='SUBMITTED'");
            $proposals->execute([$user['id']]);
            $orders = $db->prepare("SELECT COUNT(*) FROM gig_orders WHERE freelancer_id=? AND status IN ('PENDING','IN_PROGRESS','DELIVERED','REVISION_REQUESTED')");
            $orders->execute([$user['id']]);
            $gigs = $db->prepare("SELECT COUNT(*) FROM gigs WHERE freelancer_id=? AND status='PUBLISHED'");
            $gigs->execute([$user['id']]);
            $assignments = $db->prepare("SELECT COUNT(*) FROM assignments a JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id JOIN projects p ON p.id=a.project_id WHERE pr.freelancer_id=? AND p.status IN ('ASSIGNED','IN_PROGRESS','SUBMITTED_FOR_REVIEW')");
            $assignments->execute([$user['id']]);
            $recent = $db->prepare('SELECT pr.id,pr.status,pr.bid_amount,pr.estimated_days,pr.created_at,p.id project_id,p.title FROM proposals pr JOIN projects p ON p.id=pr.project_id WHERE pr.freelancer_id=? ORDER BY pr.created_at DESC LIMIT 4');
            $recent->execute([$user['id']]);
            $recentRows = $recent->fetchAll();

            $content = '<section class="welcome-strip"><div><p class="eyebrow"><span class="signal-dot orange"></span>Freelancer workspace</p><h2>Deliver work that compounds.</h2><p>Find relevant briefs, keep proposals moving and manage every order and assignment.</p></div>'
                . '<div class="welcome-actions"><a class="btn btn-primary" href="/projects">Find projects</a><a class="btn btn-ghost" href="/my/gigs">Manage gigs</a></div></section>';
            $content .= '<div class="metric-grid">'
                . $tile('Proposals', (string) $proposals->fetchColumn(), 'Submitted and awaiting a decision', 'accent', 'clipboard')
                . $tile('Assignments', (string) $assignments->fetchColumn(), 'Active project engagements', 'info', 'layers')
                . $tile('Orders', (string) $orders->fetchColumn(), 'Active gig orders', 'neutral', 'briefcase')
                . $tile('Published gigs', (string) $gigs->fetchColumn(), 'Live services in the marketplace', 'success', 'sparkles')
                . '</div>';
            $content .= '<div class="split-grid"><section class="panel"><div class="panel-head"><div><h2>Recent proposals</h2><p class="panel-lede">Your latest offers and their status.</p></div><a class="link-arrow" href="/projects">Browse projects ' . aifl_icon('arrow', 15) . '</a></div>';
            $content .= $recentRows
                ? '<div class="list-stack">' . implode('', array_map(fn($p) => '<div class="list-row"><div class="list-row-main"><strong><a href="/projects/' . e($p['project_id']) . '">' . e($p['title']) . '</a></strong><small>$' . e($p['bid_amount']) . ' &middot; ' . e($p['estimated_days']) . ' days &middot; ' . e(date('j M Y', strtotime((string) $p['created_at']))) . '</small></div><div class="list-row-side"><span class="badge">' . e($p['status']) . '</span><a class="btn btn-ghost btn-sm" href="/projects/' . e($p['project_id']) . '">Open</a></div></div>', $recentRows)) . '</div>'
                : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('search', 20) . '</span><h3>Your pipeline starts here</h3><p>Browse open briefs and send a proposal that matches your discipline.</p><a class="btn btn-primary" href="/projects">Find projects</a></div>';
            $content .= '</section><div class="list-stack">';
            $content .= '<section class="panel"><div class="panel-head"><div><h2>Delivery</h2><p class="panel-lede">Keep active work moving.</p></div></div><div class="list-stack">'
                . '<div class="list-row"><div class="list-row-main"><strong>Orders</strong><small>Accept, deliver and respond to revisions.</small></div><a class="btn btn-ghost btn-sm" href="/my/orders">Open</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>Assignments</strong><small>Project work accepted from your proposals.</small></div><a class="btn btn-ghost btn-sm" href="/my/assignments">Open</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>Payments</strong><small>Simulated ledger and outstanding balances.</small></div><a class="btn btn-ghost btn-sm" href="/my/payments">Open</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>Profile and portfolio</strong><small>Skills, services and work samples clients see.</small></div><a class="btn btn-ghost btn-sm" href="/profile">Edit</a></div>'
                . '</div></section></div></div>';
        } elseif ($user['role'] === 'ADMIN') {
            $counts = $db->query("SELECT (SELECT COUNT(*) FROM users WHERE status='SUSPENDED') suspended, (SELECT COUNT(*) FROM projects WHERE status='OPEN') open_projects, (SELECT COUNT(*) FROM payments WHERE status='SUBMITTED') pending_payments, (SELECT COUNT(*) FROM disputes WHERE status IN ('OPEN','IN_REVIEW')) live_disputes, (SELECT COUNT(*) FROM users WHERE role IN ('CLIENT','FREELANCER') AND status='ACTIVE') active_accounts")->fetch();

            $content = '<section class="welcome-strip"><div><p class="eyebrow"><span class="signal-dot"></span>Admin operations</p><h2>Keep every signal in view.</h2><p>Accounts, payments, disputes and marketplace activity in one operational workspace.</p></div>'
                . '<div class="welcome-actions"><a class="btn btn-primary" href="/admin/activity">Monitor activity</a><a class="btn btn-ghost" href="/reports">Open reports</a></div></section>';
            $content .= '<div class="metric-grid">'
                . $tile('Open projects', (string) $counts['open_projects'], 'Visible to freelancers', 'info', 'folder')
                . $tile('Pending payments', (string) $counts['pending_payments'], 'Awaiting confirmation', 'accent', 'cash')
                . $tile('Live disputes', (string) $counts['live_disputes'], 'Open or in review', 'neutral', 'shield')
                . $tile('Suspended accounts', (string) $counts['suspended'], 'Restricted access', 'success', 'users')
                . '</div>';
            $content .= '<div class="split-grid"><section class="panel"><div class="panel-head"><div><h2>Operational priorities</h2><p class="panel-lede">Queues that need a decision.</p></div></div><div class="list-stack">'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($counts['pending_payments']) . ' payments awaiting confirmation</strong><small>Review submitted simulated payments.</small></div><a class="btn btn-ghost btn-sm" href="/admin/payments">Review</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($counts['live_disputes']) . ' disputes open or in review</strong><small>Triage, resolve or dismiss private cases.</small></div><a class="btn btn-ghost btn-sm" href="/admin/disputes">Open queue</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($counts['suspended']) . ' suspended accounts</strong><small>Reactivate accounts after review.</small></div><a class="btn btn-ghost btn-sm" href="/admin/accounts">Manage</a></div>'
                . '<div class="list-row"><div class="list-row-main"><strong>' . e($counts['active_accounts']) . ' active client and freelancer accounts</strong><small>Marketplace participation.</small></div><a class="btn btn-ghost btn-sm" href="/admin/accounts">View</a></div>'
                . '</div></section><div class="list-stack">';
            $content .= '<section class="panel"><div class="panel-head"><div><h2>Quick access</h2><p class="panel-lede">Catalog and communication controls.</p></div></div><div class="cluster">'
                . '<a class="btn btn-ghost btn-sm" href="/admin/services">Services</a><a class="btn btn-ghost btn-sm" href="/admin/skills">Skills</a><a class="btn btn-ghost btn-sm" href="/admin/announcements">Announcements</a><a class="btn btn-ghost btn-sm" href="/reports">Reports</a>'
                . '</div></section>';
            $content .= '<section class="panel"><div class="panel-head"><div><h2>Platform record</h2><p class="panel-lede">Reporting uses recorded platform data only.</p></div></div><p class="muted">Confirmed payment volume is simulated principal; estimated platform revenue is calculated separately at 5%.</p><a class="link-arrow" href="/reports">Open reports ' . aifl_icon('arrow', 15) . '</a></section></div></div>';
        } else {
            $counts = $db->query("SELECT (SELECT COUNT(*) FROM projects) projects, (SELECT COUNT(*) FROM payments WHERE status='CONFIRMED') confirmed_payments, (SELECT COUNT(*) FROM users WHERE role='FREELANCER' AND status='ACTIVE') freelancers, (SELECT COUNT(*) FROM users WHERE role='CLIENT' AND status='ACTIVE') clients")->fetch();

            $content = '<section class="welcome-strip"><div><p class="eyebrow"><span class="signal-dot"></span>Decision workspace</p><h2>Read the platform clearly.</h2><p>Project activity, account participation and simulated payment volume, reported from recorded data.</p></div>'
                . '<div class="welcome-actions"><a class="btn btn-primary" href="/reports">Open reports</a></div></section>';
            $content .= '<div class="metric-grid">'
                . $tile('Projects', (string) $counts['projects'], 'Tracked across the platform', 'info', 'folder')
                . $tile('Confirmed payments', (string) $counts['confirmed_payments'], 'Simulated payment records', 'success', 'cash')
                . $tile('Active freelancers', (string) $counts['freelancers'], 'Available accounts', 'accent', 'users')
                . $tile('Active clients', (string) $counts['clients'], 'Hiring accounts', 'neutral', 'briefcase')
                . '</div>';
            $content .= '<div class="split-grid"><section class="panel"><div class="panel-head"><div><h2>Reporting</h2><p class="panel-lede">Full breakdowns with tables and accessible charts.</p></div></div><p class="muted">Reports cover project status, proposals, service performance, monthly trends, account activity and simulated payment volume.</p><a class="link-arrow" href="/reports">Go to reports ' . aifl_icon('arrow', 15) . '</a></section><section class="panel"><div class="panel-head"><div><h2>Data integrity</h2><p class="panel-lede">How to read the figures.</p></div></div><p class="muted">No metrics are estimated beyond the documented 5% simulated platform fee. All records come from the marketplace database.</p></section></div>';
        }

        $announcements = $db->query("SELECT title, body FROM announcements WHERE status='PUBLISHED' ORDER BY published_at DESC, id DESC LIMIT 5")->fetchAll();
        $content .= '<section class="panel announcements-card mt-4"><div class="panel-head"><div><h2>Announcements</h2><p class="panel-lede">Platform updates published by administrators.</p></div><span class="badge">Latest</span></div>'
            . ($announcements ? '<div class="announcement-list">' . implode('', array_map(fn($a) => '<article class="announcement-item"><h3>' . e($a['title']) . '</h3><p>' . nl2br(e($a['body'])) . '</p></article>', $announcements)) . '</div>' : '<p class="muted">No announcements published.</p>')
            . '</section>';

        layout('Dashboard', $content);
        exit;
    }

    if ($path === '/my/projects' && $method === 'GET' && $user['role'] === 'CLIENT') {
        $stmt = app_db()->prepare('SELECT p.id,p.title,p.status,p.budget_min,p.budget_max,p.created_at,s.name service_name,(SELECT COUNT(*) FROM proposals pr WHERE pr.project_id=p.id) proposal_count,(SELECT COUNT(*) FROM proposals pr WHERE pr.project_id=p.id AND pr.status=\'SUBMITTED\') active_proposal_count FROM projects p JOIN ai_services s ON s.id=p.service_id WHERE p.client_id=? ORDER BY p.updated_at DESC,p.id DESC');
        $stmt->execute([$user['id']]);
        $projects = $stmt->fetchAll();
        $content = '<div class="filter-bar"><p class="muted">' . e(count($projects)) . ' project' . (count($projects) === 1 ? '' : 's') . ' on record</p><div class="cluster"><a class="btn btn-primary btn-sm" href="/projects/new">Post a project</a><a class="btn btn-ghost btn-sm" href="/freelancers">Find talent</a></div></div>';
        $content .= $projects
            ? '<section class="panel"><div class="panel-head"><div><h2>All projects</h2><p class="panel-lede">Every brief you have created, newest first.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Budget</th><th scope="col">Proposals</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(function ($p) {
                $pid = (int) $p['id'];
                $editable = $p['status'] === 'DRAFT' || ($p['status'] === 'OPEN' && (int) $p['active_proposal_count'] === 0);
                $actions = ['<a class="btn btn-ghost btn-sm" href="/projects/' . $pid . '">Open</a>'];
                if ($editable) { $actions[] = '<a class="btn btn-ghost btn-sm" href="/projects/' . $pid . '/edit">Edit</a>'; }
                if (in_array($p['status'], ['DRAFT', 'OPEN'], true)) {
                    $actions[] = '<form method="post" action="/projects/' . $pid . '/cancel" class="inline" data-confirm="Cancel this project? It closes to new proposals and keeps its record."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Cancel</button></form>';
                }
                if ($p['status'] === 'DRAFT' && (int) $p['proposal_count'] === 0) {
                    $actions[] = '<form method="post" action="/projects/' . $pid . '/delete" class="inline" data-confirm="Delete this draft permanently? This cannot be undone."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Delete</button></form>';
                }
                return '<tr><td><a href="/projects/' . $pid . '">' . e($p['title']) . '</a><br><small class="muted">' . e($p['service_name']) . '</small></td><td><span class="badge">' . e($p['status']) . '</span></td><td class="num">$' . e($p['budget_min']) . ' – $' . e($p['budget_max']) . '</td><td class="num">' . e($p['proposal_count']) . '</td><td><div class="cluster">' . implode('', $actions) . '</div></td></tr>';
            }, $projects)) . '</tbody></table></div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('folder', 20) . '</span><h2>Your hiring workspace is ready</h2><p>Post your first project to start receiving proposals from AI specialists.</p><a class="btn btn-primary" href="/projects/new">Post a project</a></div>';
        layout('My projects', $content, ['lede' => 'Track every brief from draft through publishing, proposals and delivery.']);
        exit;
    }

    if ($path === '/profile' && $method === 'GET') {
        if (!in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
            layout('Staff profile', '<section class="profile-layout"><section class="panel"><span class="badge">' . e($user['role']) . ' account</span><h2>' . e($user['display_name']) . '</h2><p class="muted">This staff account is managed through role-specific administration and reporting workspaces. Client and freelancer profile controls are not available for staff accounts.</p></section><aside class="profile-sidebar"><div class="profile-avatar">' . e(strtoupper(substr($user['display_name'], 0, 1))) . '</div><h2>' . e($user['display_name']) . '</h2><p class="muted">' . e($user['role']) . '</p><span class="badge">Staff access</span></aside></section>');
            exit;
        }
        $table = $user['role'] === 'CLIENT' ? 'client_profiles' : 'freelancer_profiles';
        $stmt = app_db()->prepare("SELECT * FROM {$table} WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $profile = $stmt->fetch() ?: [];
        $db = app_db();
        $nameStmt = $db->prepare('SELECT display_name FROM users WHERE id=?');
        $nameStmt->execute([$user['id']]);
        $displayName = (string) $nameStmt->fetchColumn();
        $postSections = '';
        if ($user['role'] === 'CLIENT') {
            $organization = null;
            if (!empty($profile['organization_id'])) {
                $orgStmt = $db->prepare('SELECT name,website FROM organizations WHERE id=?');
                $orgStmt->execute([$profile['organization_id']]);
                $organization = $orgStmt->fetch();
            }
            $stats = $db->prepare("SELECT COUNT(*) projects, SUM(status='COMPLETED') completed, COALESCE((SELECT SUM(pay.amount) FROM payments pay JOIN projects pp ON pp.id=pay.assignment_project_id WHERE pp.client_id=? AND pay.status='CONFIRMED'),0) confirmed_volume FROM projects WHERE client_id=?");
            $stats->execute([$user['id'], $user['id']]);
            $clientStats = $stats->fetch() ?: ['projects' => 0, 'completed' => 0, 'confirmed_volume' => 0];
            $extra = '<div class="profile-form-grid"><div><h3>Company details</h3><label>Display name<input name="display_name" maxlength="100" value="' . e($displayName) . '" required></label><label>Company name<input name="company_name" maxlength="160" value="' . e($profile['company_name'] ?? '') . '" placeholder="Your company or team"></label><label>Industry<input name="industry" maxlength="120" value="' . e($profile['industry'] ?? '') . '"></label><label>Company size<select name="company_size"><option value="">Select size</option>' . implode('', array_map(fn($v) => '<option ' . (($profile['company_size'] ?? '') === $v ? 'selected' : '') . '>' . e($v) . '</option>', ['Solo','2-10','11-50','51-200','201+'])) . '</select></label><label>Location<input name="location" maxlength="120" value="' . e($profile['location'] ?? '') . '" placeholder="City, country or remote"></label><label>Website<input type="url" name="website_url" maxlength="500" value="' . e($profile['website_url'] ?? '') . '"></label><label>Organization name<input name="organization_name" maxlength="120" value="' . e($organization['name'] ?? '') . '" placeholder="Optional team organization"></label><label>Organization website<input type="url" name="organization_website" maxlength="500" value="' . e($organization['website'] ?? '') . '"></label></div><div><h3>Overview and hiring needs</h3><label>About your company<textarea name="company_description" maxlength="1200" placeholder="Tell freelancers what your company does.">' . e($profile['company_description'] ?? '') . '</textarea></label><label>What are you hiring for?<textarea name="hiring_needs" maxlength="1000" placeholder="Describe the expertise and outcomes you usually need.">' . e($profile['hiring_needs'] ?? '') . '</textarea></label><label>Profile bio<textarea name="bio" maxlength="1200">' . e($profile['bio'] ?? '') . '</textarea></label></div></div>';
            $preview = '<aside class="profile-sidebar"><div class="profile-avatar">' . e(strtoupper(substr($displayName, 0, 1))) . '</div><h2>' . e($displayName) . '</h2><p class="muted">' . e($profile['company_name'] ?: 'Independent client') . '</p><div class="profile-stat-grid"><div><strong>' . e($clientStats['projects']) . '</strong><small>Projects posted</small></div><div><strong>' . e($clientStats['completed']) . '</strong><small>Completed</small></div><div><strong>$' . e(number_format((float) $clientStats['confirmed_volume'], 2)) . '</strong><small>Confirmed spend</small></div></div><span class="badge">Client profile</span></aside>';
        } else {
            $stats = $db->prepare("SELECT v.*, (SELECT COUNT(*) FROM gigs g WHERE g.freelancer_id=v.user_id AND g.status='PUBLISHED') published_gigs, (SELECT COUNT(*) FROM gig_orders o WHERE o.freelancer_id=v.user_id AND o.status='COMPLETED') gig_completed FROM v_freelancer_project_summary v WHERE v.user_id=?");
            $stats->execute([$user['id']]);
            $freelancerStats = $stats->fetch() ?: ['average_rating' => null, 'review_count' => 0, 'completed' => 0, 'published_gigs' => 0, 'gig_completed' => 0];
            $skills = $db->prepare("SELECT s.name,fs.proficiency FROM freelancer_skills fs JOIN ai_skills s ON s.id=fs.skill_id WHERE fs.freelancer_id=? AND s.is_active=1 ORDER BY s.name");
            $skills->execute([$user['id']]);
            $skillRows = $skills->fetchAll();
            $services = $db->prepare("SELECT s.name FROM freelancer_services fs JOIN ai_services s ON s.id=fs.service_id WHERE fs.freelancer_id=? AND s.is_active=1 ORDER BY s.name");
            $services->execute([$user['id']]);
            $serviceRows = $services->fetchAll();
            $portfolio = $db->prepare('SELECT p.*,s.name service_name FROM freelancer_portfolio_items p LEFT JOIN ai_services s ON s.id=p.service_id WHERE p.freelancer_id=? ORDER BY p.created_at DESC');
            $portfolio->execute([$user['id']]);
            $portfolioRows = $portfolio->fetchAll();
            $rating = $freelancerStats['average_rating'] === null ? 'Not rated' : e(number_format((float) $freelancerStats['average_rating'], 2) . ' / 5');
            $extra = '<div class="profile-form-grid"><div><h3>Professional identity</h3><label>Display name<input name="display_name" maxlength="100" value="' . e($displayName) . '" required></label><label>Professional headline<input name="headline" maxlength="120" value="' . e($profile['headline'] ?? '') . '" placeholder="e.g. Machine Learning Engineer"></label><label>Hourly rate (USD)<input type="number" step="0.01" min="1" name="hourly_rate" value="' . e($profile['hourly_rate'] ?? '') . '"></label><label>Availability<select name="availability">' . implode('', array_map(fn($v) => '<option ' . (($profile['availability'] ?? 'AVAILABLE') === $v ? 'selected' : '') . '>' . e($v) . '</option>', ['AVAILABLE','LIMITED','UNAVAILABLE'])) . '</select></label><label>Experience level<select name="experience_level">' . implode('', array_map(fn($v) => '<option ' . (($profile['experience_level'] ?? 'INTERMEDIATE') === $v ? 'selected' : '') . '>' . e($v) . '</option>', ['ENTRY','INTERMEDIATE','EXPERT'])) . '</select></label><label>Timezone<input name="timezone" maxlength="64" value="' . e($profile['timezone'] ?? 'UTC') . '"></label><label>Languages<input name="languages" maxlength="500" value="' . e($profile['languages'] ?? '') . '" placeholder="English, Sinhala"></label><label>Portfolio URL<input type="url" name="portfolio_url" maxlength="500" value="' . e($profile['portfolio_url'] ?? '') . '"></label></div><div><h3>Overview and expertise</h3><label>Professional overview<textarea name="bio" maxlength="1200" placeholder="Explain your expertise, approach and outcomes.">' . e($profile['bio'] ?? '') . '</textarea></label><div class="profile-section"><h3>Skills</h3><p>' . ($skillRows ? implode(' ', array_map(fn($s) => '<span class="tag">' . e($s['name']) . ' · ' . e($s['proficiency']) . '</span> ', $skillRows)) : '<span class="muted">Add skills from your profile workspace.</span>') . '</p><h3>Services</h3><p>' . ($serviceRows ? implode(' ', array_map(fn($s) => '<span class="tag">' . e($s['name']) . '</span> ', $serviceRows)) : '<span class="muted">Add services from your profile workspace.</span>') . '</p></div></div></div>';
            $portfolioHtml = $portfolioRows ? implode('', array_map(fn($p) => '<article class="card"><h3>' . e($p['title']) . '</h3><p>' . e($p['description']) . '</p>' . ($p['project_url'] ? '<a href="' . e($p['project_url']) . '" rel="noopener">View project</a>' : '') . '</article>', $portfolioRows)) : '<p class="muted">Showcase selected work to help clients understand your capabilities.</p>';
            $preview = '<aside class="profile-sidebar"><div class="profile-avatar">' . e(strtoupper(substr($displayName, 0, 1))) . '</div><h2>' . e($displayName) . '</h2><p><strong>' . e($profile['headline'] ?? 'AI freelancer') . '</strong></p><p class="muted">' . e($profile['availability'] ?? 'AVAILABLE') . ' · ' . e($profile['experience_level'] ?? 'INTERMEDIATE') . '</p><div class="profile-stat-grid"><div><strong>' . $rating . '</strong><small>Client rating</small></div><div><strong>' . e($freelancerStats['completed'] + $freelancerStats['gig_completed']) . '</strong><small>Completed</small></div><div><strong>' . e($freelancerStats['published_gigs']) . '</strong><small>Published gigs</small></div></div><span class="badge">Freelancer profile</span></aside>';
            $allSkills = $db->query('SELECT id,name FROM ai_skills WHERE is_active=1 ORDER BY name')->fetchAll();
            $allServices = $db->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
            $catalogControls = '<section class="panel"><div class="panel-head"><div><h2>Expertise catalog</h2><p class="panel-lede">Choose the skills and services clients see on your public profile.</p></div></div><div class="grid"><form method="post" action="/profile/catalog" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="catalog" value="skills"><input type="hidden" name="action" value="add"><label>Skill<select name="catalog_id" required>' . implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '">' . e($s['name']) . '</option>', $allSkills)) . '</select></label><label>Proficiency<select name="proficiency"><option>BEGINNER</option><option selected>INTERMEDIATE</option><option>ADVANCED</option></select></label><button class="btn btn-primary btn-sm">Add skill</button></form><form method="post" action="/profile/catalog" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="catalog" value="services"><input type="hidden" name="action" value="add"><label>Service<select name="catalog_id" required>' . implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '">' . e($s['name']) . '</option>', $allServices)) . '</select></label><button class="btn btn-primary btn-sm">Add service</button></form></div></section>';
            $postSections = $catalogControls . '<section class="panel"><div class="panel-head"><div><h2>Portfolio</h2><p class="panel-lede">Showcase selected work that demonstrates your capabilities.</p></div></div><div class="grid">' . $portfolioHtml . '</div><div class="section-heading mt-5"><h3>Add a portfolio item</h3><p class="muted">Shown on your public profile.</p></div><form method="post" action="/profile/portfolio" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label>Project title<input name="title" maxlength="160" placeholder="Project title" required></label><label>Description<textarea name="description" maxlength="1200" placeholder="What did you build and what was the result?" required></textarea></label><label>Project URL<input type="url" name="project_url" maxlength="500" placeholder="Optional project URL"></label><button class="btn btn-primary btn-sm">Add work sample</button></form></section>';
        }
        $profileForm = '<section class="panel"><div class="panel-head"><div><h2>Profile settings</h2><p class="panel-lede">Keep your public profile current so clients and freelancers know what to expect.</p></div></div><form method="post" action="/profile" class="profile-form"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">' . $extra . '<div class="actions"><button class="btn btn-primary">Save profile</button></div></form></section>';
        layout($user['role'] === 'CLIENT' ? 'Client profile' : 'Freelancer profile', '<div class="profile-layout"><div class="stack">' . $profileForm . $postSections . '</div>' . $preview . '</div>', ['lede' => $user['role'] === 'CLIENT' ? 'Your company details shape how freelancers understand your briefs.' : 'Your profile is how clients find, evaluate and hire you.']);
        exit;
    }
    if ($path === '/profile' && $method === 'POST') {
        verify_csrf();
        if (!in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
            http_response_code(403);
            exit('Staff profile fields cannot be edited here.');
        }
        $db = app_db();
        if ($user['role'] === 'CLIENT') {
            $db->prepare('UPDATE users SET display_name=? WHERE id=?')->execute([trim((string) ($_POST['display_name'] ?? '')), $user['id']]);
            $db->prepare('UPDATE client_profiles SET company_name=?,company_description=?,website_url=?,industry=?,company_size=?,location=?,hiring_needs=?,bio=? WHERE user_id=?')->execute([trim((string) ($_POST['company_name'] ?? '')) ?: null, trim((string) ($_POST['company_description'] ?? '')) ?: null, trim((string) ($_POST['website_url'] ?? '')) ?: null, trim((string) ($_POST['industry'] ?? '')) ?: null, trim((string) ($_POST['company_size'] ?? '')) ?: null, trim((string) ($_POST['location'] ?? '')) ?: null, trim((string) ($_POST['hiring_needs'] ?? '')) ?: null, trim((string) ($_POST['bio'] ?? '')) ?: null, $user['id']]);
            $organizationName = trim((string) ($_POST['organization_name'] ?? ''));
            $organizationWebsite = trim((string) ($_POST['organization_website'] ?? '')) ?: null;
            if ($organizationName !== '') {
                $db->beginTransaction();
                $existingOrg = $db->prepare('SELECT organization_id FROM client_profiles WHERE user_id=? FOR UPDATE');
                $existingOrg->execute([$user['id']]);
                $organizationId = (int) $existingOrg->fetchColumn();
                if ($organizationId > 0) $db->prepare('UPDATE organizations SET name=?,website=? WHERE id=?')->execute([$organizationName, $organizationWebsite, $organizationId]);
                else {
                    $db->prepare('INSERT INTO organizations(name,website) VALUES(?,?)')->execute([$organizationName, $organizationWebsite]);
                    $organizationId = (int) $db->lastInsertId();
                    $db->prepare('UPDATE client_profiles SET organization_id=? WHERE user_id=?')->execute([$organizationId, $user['id']]);
                }
                $db->commit();
            } else {
                $db->prepare('UPDATE client_profiles SET organization_id=NULL WHERE user_id=?')->execute([$user['id']]);
            }
        } elseif ($user['role'] === 'FREELANCER') {
            $db->prepare('UPDATE users SET display_name=? WHERE id=?')->execute([trim((string) ($_POST['display_name'] ?? '')), $user['id']]);
            $db->prepare('UPDATE freelancer_profiles SET headline=?,bio=?,portfolio_url=?,timezone=?,hourly_rate=?,availability=?,experience_level=?,languages=? WHERE user_id=?')->execute([trim((string) ($_POST['headline'] ?? '')) ?: null, trim((string) ($_POST['bio'] ?? '')) ?: null, trim((string) ($_POST['portfolio_url'] ?? '')) ?: null, trim((string) ($_POST['timezone'] ?? 'UTC')) ?: 'UTC', (float) ($_POST['hourly_rate'] ?? 0) > 0 ? number_format((float) $_POST['hourly_rate'], 2, '.', '') : null, in_array($_POST['availability'] ?? '', ['AVAILABLE','LIMITED','UNAVAILABLE'], true) ? $_POST['availability'] : 'AVAILABLE', in_array($_POST['experience_level'] ?? '', ['ENTRY','INTERMEDIATE','EXPERT'], true) ? $_POST['experience_level'] : 'INTERMEDIATE', trim((string) ($_POST['languages'] ?? '')) ?: null, $user['id']]);
        }
        redirect('/profile');
    }

    if ($path === '/profile/portfolio' && $method === 'POST' && $user['role'] === 'FREELANCER') {
        verify_csrf();
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $url = trim((string) ($_POST['project_url'] ?? '')) ?: null;
        if (mb_strlen($title) < 3 || mb_strlen($description) < 20) { http_response_code(422); exit('Portfolio title and description are required.'); }
        app_db()->prepare('INSERT INTO freelancer_portfolio_items(freelancer_id,title,description,project_url) VALUES(?,?,?,?)')->execute([$user['id'], $title, $description, $url]);
        redirect('/profile');
    }

    if ($path === '/profile/catalog' && $method === 'POST' && $user['role'] === 'FREELANCER') {
        verify_csrf();
        $catalog = (string) ($_POST['catalog'] ?? '');
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['catalog_id'] ?? 0);
        if (!in_array($catalog, ['skills', 'services'], true) || !in_array($action, ['add', 'remove'], true) || $id < 1) { http_response_code(422); exit('Invalid catalog update.'); }
        if ($catalog === 'skills') {
            if ($action === 'add') app_db()->prepare('INSERT INTO freelancer_skills(freelancer_id,skill_id,proficiency) VALUES(?,?,?) ON DUPLICATE KEY UPDATE proficiency=VALUES(proficiency)')->execute([$user['id'], $id, in_array($_POST['proficiency'] ?? '', ['BEGINNER','INTERMEDIATE','ADVANCED'], true) ? $_POST['proficiency'] : 'INTERMEDIATE']);
            else app_db()->prepare('DELETE FROM freelancer_skills WHERE freelancer_id=? AND skill_id=?')->execute([$user['id'], $id]);
        } else {
            if ($action === 'add') app_db()->prepare('INSERT IGNORE INTO freelancer_services(freelancer_id,service_id) VALUES(?,?)')->execute([$user['id'], $id]);
            else app_db()->prepare('DELETE FROM freelancer_services WHERE freelancer_id=? AND service_id=?')->execute([$user['id'], $id]);
        }
        redirect('/profile');
    }

    if ($path === '/projects' && $method === 'GET') {
        $service = (int) ($_GET['service'] ?? 0);
        $keyword = trim((string) ($_GET['q'] ?? ''));
        $sql = "SELECT p.id,p.title,p.description,p.budget_min,p.budget_max,p.status,s.name service_name,u.display_name client_name FROM projects p JOIN ai_services s ON s.id=p.service_id JOIN users u ON u.id=p.client_id WHERE p.status='OPEN'";
        $params = [];
        if ($keyword !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.description LIKE ? OR s.name LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($params, $like, $like, $like);
        }
        if ($service > 0) {
            $sql .= ' AND p.service_id = ?';
            $params[] = $service;
        }
        $sql .= ' ORDER BY p.published_at DESC, p.id DESC LIMIT 20';
        $stmt = app_db()->prepare($sql);
        $stmt->execute($params);
        $projects = $stmt->fetchAll();
        $services = app_db()->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
        $filter = '<form class="filter-bar" method="get" action="/projects"><div class="search-bar">' . aifl_icon('search', 16) . '<input name="q" value="' . e($keyword) . '" placeholder="Search titles, descriptions or services" aria-label="Search projects"><select name="service" aria-label="Filter by service"><option value="0">All services</option>' . implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '"' . ($service === (int) $s['id'] ? ' selected' : '') . '>' . e($s['name']) . '</option>', $services)) . '</select><button class="btn btn-ghost btn-sm" type="submit">Filter</button></div>' . ($user['role'] === 'CLIENT' ? '<a class="btn btn-primary btn-sm" href="/projects/new">Post a project</a>' : '') . '</form>';
        $cards = $projects ? '<div class="grid grid-3">' . implode('', array_map(fn($p) => '<article class="card project-card"><div class="project-top"><span class="badge">' . e($p['service_name']) . '</span><span class="project-budget">$' . e($p['budget_min']) . ' – $' . e($p['budget_max']) . '</span></div><h2><a href="/projects/' . e($p['id']) . '">' . e($p['title']) . '</a></h2><p class="project-desc">' . e(mb_strimwidth($p['description'], 0, 170, '…')) . '</p><div class="project-meta"><span>' . aifl_icon('user', 14) . e($p['client_name']) . '</span><span class="badge">' . e($p['status']) . '</span><a class="project-open" href="/projects/' . e($p['id']) . '">View brief ' . aifl_icon('arrow', 13) . '</a></div></article>', $projects)) . '</div>' : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('search', 20) . '</span><h2>No open projects match this filter</h2><p>Try a broader keyword or clear the service filter.</p><a class="btn btn-ghost" href="/projects">Clear filters</a></div>';
        layout('Browse projects', $filter . $cards, ['lede' => 'Open briefs from clients hiring across AI disciplines.']);
        exit;
    }

    if ($path === '/projects/new' && $method === 'GET') {
        if ($user['role'] !== 'CLIENT') { http_response_code(403); layout('Not allowed', alert_message('Only clients can post projects.')); exit; }
        $services = app_db()->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
        $serviceOptions = implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '">' . e($s['name']) . '</option>', $services));
        $form = '<form method="post" action="/projects" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Step 1</p><h2>Define the brief</h2><p class="panel-lede">A clear title and outcome help the right specialists respond.</p></div></div>'
            . '<label for="project-title">Project title<input id="project-title" name="title" maxlength="120" placeholder="e.g. Fine-tune a support ticket classifier" required></label>'
            . '<label for="project-service">Primary AI service<select id="project-service" name="service_id" required>' . $serviceOptions . '</select></label>'
            . '<label for="project-description">Description and outcome<textarea id="project-description" name="description" rows="8" maxlength="4000" placeholder="Describe the problem, the data involved and what a successful result looks like." required></textarea></label>'
            . '</section>'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Step 2</p><h2>Budget and timing</h2><p class="panel-lede">Submitted proposals must fall inside this range.</p></div></div><div class="grid">'
            . '<label for="project-budget-min">Minimum budget (USD)<input id="project-budget-min" type="number" step="0.01" min="0.01" name="budget_min" required></label>'
            . '<label for="project-budget-max">Maximum budget (USD)<input id="project-budget-max" type="number" step="0.01" min="0.01" name="budget_max" required></label>'
            . '<label for="project-target">Requested date<input id="project-target" type="date" name="target_date"></label></div></section>'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Step 3</p><h2>Review and save</h2><p class="panel-lede">Saving creates a draft. Add at least one requirement and one required skill before publishing.</p></div></div><div class="cluster"><button class="btn btn-primary" type="submit">Save draft</button><a class="btn btn-ghost" href="/my/projects">Cancel</a></div></section>'
            . '</form>';
        layout('Post a project', $form, ['lede' => 'Create a structured brief that AI specialists can respond to.']);
        exit;
    }
    if ($path === '/projects' && $method === 'POST') {
        verify_csrf();
        if ($user['role'] !== 'CLIENT') { http_response_code(403); exit('Forbidden'); }
        $min = (float) ($_POST['budget_min'] ?? 0);
        $max = (float) ($_POST['budget_max'] ?? 0);
        if (trim((string) ($_POST['title'] ?? '')) === '' || $min <= 0 || $min > $max) { layout('Post a project', alert_message('Enter a title and valid budget range.') . '<p><a href="/projects/new">Try again</a></p>'); exit; }
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare('INSERT INTO projects(client_id,service_id,title,description,budget_min,budget_max,target_date) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$user['id'], (int) $_POST['service_id'], trim((string) $_POST['title']), trim((string) $_POST['description']), number_format($min, 2, '.', ''), number_format($max, 2, '.', ''), ($_POST['target_date'] ?? '') ?: null]);
        $id = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO project_status_history(project_id,to_status,actor_user_id) VALUES(?,'DRAFT',?)")->execute([$id, $user['id']]);
        $db->commit();
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)$#', $path, $match) && $method === 'GET') {
        $id = (int) $match[1];
        $stmt = app_db()->prepare('SELECT p.*,s.name service_name,u.display_name client_name FROM projects p JOIN ai_services s ON s.id=p.service_id JOIN users u ON u.id=p.client_id WHERE p.id=?');
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        if (!$project || ($project['status'] !== 'OPEN' && (int) $project['client_id'] !== (int) $user['id'])) { http_response_code(404); layout('Project not found', alert_message('This project is not available.')); exit; }
        $actions = '';
        if ($user['role'] === 'FREELANCER' && $project['status'] === 'OPEN') {
            $ownProposal = app_db()->prepare('SELECT id,status,cover_note,bid_amount,estimated_days FROM proposals WHERE project_id=? AND freelancer_id=?');
            $ownProposal->execute([$id, $user['id']]);
            $ownProposal = $ownProposal->fetch();
            $actions = $ownProposal && $ownProposal['status'] === 'SUBMITTED'
                ? '<section class="panel"><div class="panel-head"><div><h2>Your proposal</h2><p class="panel-lede">Submitted and awaiting the client decision.</p></div><span class="badge">' . e($ownProposal['status']) . '</span></div><div class="ledger"><div class="ledger-item"><span>Offer</span><strong class="ledger-value">$' . e($ownProposal['bid_amount']) . '</strong></div><div class="ledger-item"><span>Duration</span><strong class="ledger-value">' . e($ownProposal['estimated_days']) . ' days</strong></div></div><p class="talent-bio mt-3">' . nl2br(e($ownProposal['cover_note'])) . '</p><form method="post" action="/projects/' . $id . '/proposals/' . e($ownProposal['id']) . '/withdraw"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost" type="submit">Withdraw proposal</button></form></section>'
                : '<section class="panel"><div class="panel-head"><div><h2>Submit a proposal</h2><p class="panel-lede">Your price must fall inside the client budget.</p></div></div><form method="post" action="/projects/' . $id . '/proposals" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="proposal-cover-note">Cover note<textarea id="proposal-cover-note" name="cover_note" minlength="30" maxlength="3000" rows="6" required placeholder="Explain your approach, relevant experience and deliverables."></textarea></label><div class="grid"><label for="proposal-bid">Proposed price<input id="proposal-bid" type="number" name="bid_amount" min="0.01" step="0.01" required></label><label for="proposal-days">Estimated days<input id="proposal-days" type="number" name="estimated_days" min="1" max="365" required></label></div><div class="cluster"><button class="btn btn-primary" type="submit">Send proposal</button><span class="muted">Cover note needs at least 30 characters.</span></div></form></section>';
        }
        $isOwnerClient = $user['role'] === 'CLIENT' && (int) $project['client_id'] === (int) $user['id'];
        $editReason = $isOwnerClient ? project_edit_block_reason($project) : null;
        if ($isOwnerClient && $editReason === null) {
            $requirements = app_db()->prepare('SELECT id,requirement_text FROM project_requirements WHERE project_id=? ORDER BY id');
            $requirements->execute([$id]);
            $requirementRows = $requirements->fetchAll();
            $skills = app_db()->query('SELECT id,name FROM ai_skills WHERE is_active=1 ORDER BY name')->fetchAll();
            $linkedSkills = app_db()->prepare('SELECT s.name FROM project_skills ps JOIN ai_skills s ON s.id=ps.skill_id WHERE ps.project_id=? ORDER BY s.name');
            $linkedSkills->execute([$id]);
            $skillRows = $linkedSkills->fetchAll();
            $skillOptions = implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '">' . e($s['name']) . '</option>', $skills));
            $actions = '<section class="panel"><div class="panel-head"><div><h2>Requirements and skills</h2><p class="panel-lede">Add at least one requirement and one required skill before publishing.</p></div><span class="badge">' . e($project['status']) . '</span></div>'
                . ($requirementRows ? '<div class="list-stack">' . implode('', array_map(fn($r) => '<div class="list-row"><div class="list-row-main"><strong>' . e($r['requirement_text']) . '</strong></div><form method="post" action="/projects/' . $id . '/requirements/' . e($r['id']) . '/remove" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">Remove</button></form></div>', $requirementRows)) . '</div>' : '<p class="muted">Add at least one written requirement.</p>')
                . '<form method="post" action="/projects/' . $id . '/requirements/add" class="filter-bar mt-3"><div class="search-bar"><input name="requirement_text" maxlength="500" placeholder="Describe one requirement" required aria-label="New requirement"><button class="btn btn-ghost btn-sm" type="submit">Add requirement</button></div></form>'
                . '<div class="profile-section"><h3>Required skills</h3><div class="cluster mt-2">' . ($skillRows ? implode('', array_map(fn($s) => '<span class="tag">' . e($s['name']) . '</span>', $skillRows)) : '<span class="muted">Add at least one skill.</span>') . '</div><form method="post" action="/projects/' . $id . '/skills/add" class="cluster mt-3"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label class="sr-only" for="project-skill">Required skill</label><select id="project-skill" name="skill_id" required>' . $skillOptions . '</select><button class="btn btn-ghost btn-sm" type="submit">Add skill</button></form></div>'
                . ($project['status'] === 'DRAFT' ? '<form method="post" action="/projects/' . $id . '/publish" class="mt-4"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-primary" type="submit">Publish project</button></form>' : '') . '</section>';
        }
        $ownerManage = '';
        if ($isOwnerClient) {
            $parts = [];
            if ($editReason === null) { $parts[] = '<a class="btn btn-ghost btn-sm" href="/projects/' . $id . '/edit">Edit project</a>'; }
            if (in_array($project['status'], ['DRAFT', 'OPEN'], true)) {
                $parts[] = '<form method="post" action="/projects/' . $id . '/cancel" class="inline" data-confirm="Cancel this project? It closes to new proposals and keeps its record."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Cancel project</button></form>';
            }
            if ($project['status'] === 'DRAFT') {
                $pc = app_db()->prepare('SELECT COUNT(*) FROM proposals WHERE project_id=?');
                $pc->execute([$id]);
                if ((int) $pc->fetchColumn() === 0) {
                    $parts[] = '<form method="post" action="/projects/' . $id . '/delete" class="inline" data-confirm="Delete this draft permanently? This cannot be undone."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Delete draft</button></form>';
                }
            }
            $note = $editReason !== null ? '<p class="muted mt-2">' . e($editReason) . '</p>' : '';
            if ($parts || $note !== '') {
                $ownerManage = '<section class="panel"><div class="panel-head"><div><h2>Project actions</h2><p class="panel-lede">Edit, cancel or remove this brief.</p></div></div><div class="cluster">' . implode('', $parts) . '</div>' . $note . '</section>';
            }
        }
        $proposalPanel = '';
        if ($user['role'] === 'CLIENT' && (int) $project['client_id'] === (int) $user['id']) {
            $proposalStmt = app_db()->prepare('SELECT p.id,p.freelancer_id,p.bid_amount,p.estimated_days,p.cover_note,p.status,u.display_name FROM proposals p JOIN users u ON u.id=p.freelancer_id WHERE p.project_id=? ORDER BY p.created_at DESC');
            $proposalStmt->execute([$id]);
            $proposals = $proposalStmt->fetchAll();
            $proposalPanel = '<section class="panel"><div class="panel-head"><div><h2>Proposals</h2><p class="panel-lede">Compare offers and select one freelancer.</p></div><span class="badge">' . e(count($proposals)) . '</span></div>' . ($proposals ? '<div class="list-stack">' . implode('', array_map(fn($p) => '<article class="list-row"><div class="list-row-main"><strong>' . e($p['display_name']) . '</strong><small>$' . e($p['bid_amount']) . ' &middot; ' . e($p['estimated_days']) . ' days &middot; ' . e(mb_strimwidth($p['cover_note'], 0, 90, '…')) . '</small></div><div class="list-row-side"><span class="badge">' . e($p['status']) . '</span>' . message_contact_button((int) $p['freelancer_id']) . ($project['status'] === 'OPEN' && $p['status'] === 'SUBMITTED' ? '<form method="post" action="/projects/' . $id . '/proposals/' . e($p['id']) . '/accept"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-primary btn-sm" type="submit">Accept</button></form>' : '') . '</div></article>', $proposals)) . '</div>' : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('clipboard', 20) . '</span><h3>No proposals yet</h3><p>Published briefs are visible to matching freelancers.</p></div>') . '</section>';
        }
        $meta = '<div class="stat-row"><div><span>Budget</span><strong>$' . e($project['budget_min']) . ' – $' . e($project['budget_max']) . '</strong></div><div><span>Posted by</span><strong>' . e($project['client_name']) . '</strong></div><div><span>Service</span><strong>' . e($project['service_name']) . '</strong></div></div>';
        $brief = '<section class="panel mt-4"><div class="panel-head"><div><h2>Brief</h2><p class="panel-lede">What the client needs delivered.</p></div><span class="badge">' . e($project['status']) . '</span></div><p class="talent-bio">' . nl2br(e($project['description'])) . '</p><div class="actions"><a class="btn btn-ghost btn-sm" href="/projects">Back to projects</a></div></section>';
        layout($project['title'], $meta . $brief . '<div class="mt-4">' . $ownerManage . $actions . $proposalPanel . '</div>', ['lede' => 'Project brief, proposal comparison and delivery status.']);
        exit;
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/publish$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $id = (int) $match[1];
        $check = app_db()->prepare('SELECT (SELECT COUNT(*) FROM project_requirements WHERE project_id=?) requirements, (SELECT COUNT(*) FROM project_skills WHERE project_id=?) skills');
        $check->execute([$id, $id]);
        $counts = $check->fetch();
        if ((int) $counts['requirements'] < 1 || (int) $counts['skills'] < 1) {
            http_response_code(422);
            layout('Project needs more detail', alert_message('Add at least one written requirement and one required skill before publishing.') . '<a href="/projects/' . $id . '">Return to draft</a>');
            exit;
        }
        $stmt = app_db()->prepare("UPDATE projects SET status='OPEN', published_at=COALESCE(published_at,UTC_TIMESTAMP(6)) WHERE id=? AND client_id=? AND status='DRAFT'");
        $stmt->execute([$id, $user['id']]);
        if ($stmt->rowCount() === 1) {
            app_db()->prepare("INSERT INTO project_status_history(project_id,from_status,to_status,actor_user_id) VALUES(?,'DRAFT','OPEN',?)")->execute([$id, $user['id']]);
        }
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/(requirements|skills)/add$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $id = (int) $match[1];
        $owner = app_db()->prepare('SELECT id,client_id,status FROM projects WHERE id=?');
        $owner->execute([$id]);
        $project = $owner->fetch();
        if (!$project || (int) $project['client_id'] !== (int) $user['id']) { http_response_code(403); exit('Forbidden'); }
        $reason = project_edit_block_reason($project);
        if ($reason !== null) { http_response_code(422); exit($reason); }
        if ($match[2] === 'requirements') {
            $text = trim((string) ($_POST['requirement_text'] ?? ''));
            if ($text === '') { http_response_code(422); exit('Requirement text is required'); }
            app_db()->prepare('INSERT INTO project_requirements(project_id,requirement_text) VALUES(?,?)')->execute([$id, $text]);
        } else {
            app_db()->prepare('INSERT IGNORE INTO project_skills(project_id,skill_id) VALUES(?,?)')->execute([$id, (int) $_POST['skill_id']]);
        }
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/requirements/([1-9][0-9]*)/remove$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $id = (int) $match[1];
        $owner = app_db()->prepare('SELECT id,client_id,status FROM projects WHERE id=?');
        $owner->execute([$id]);
        $project = $owner->fetch();
        if (!$project || (int) $project['client_id'] !== (int) $user['id']) { http_response_code(403); exit('Forbidden'); }
        $reason = project_edit_block_reason($project);
        if ($reason !== null) { http_response_code(422); exit($reason); }
        $stmt = app_db()->prepare('DELETE FROM project_requirements WHERE id=? AND project_id=?');
        $stmt->execute([(int) $match[2], $id]);
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/edit$#', $path, $match) && $method === 'GET' && $user['role'] === 'CLIENT') {
        $id = (int) $match[1];
        $stmt = app_db()->prepare('SELECT * FROM projects WHERE id=? AND client_id=?');
        $stmt->execute([$id, $user['id']]);
        $project = $stmt->fetch();
        if (!$project) { http_response_code(403); layout('Not allowed', alert_message('You can only edit your own projects.')); exit; }
        $reason = project_edit_block_reason($project);
        if ($reason !== null) { http_response_code(422); layout('Project locked', alert_message($reason) . '<p><a href="/projects/' . $id . '">Back to project</a></p>'); exit; }
        $services = app_db()->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
        $serviceOptions = implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '"' . ((int) $s['id'] === (int) $project['service_id'] ? ' selected' : '') . '>' . e($s['name']) . '</option>', $services));
        $form = '<form method="post" action="/projects/' . $id . '/edit" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Brief</p><h2>Edit the project</h2><p class="panel-lede">Requirements and skills are managed on the project page.</p></div><span class="badge">' . e($project['status']) . '</span></div>'
            . '<label for="project-title">Project title<input id="project-title" name="title" maxlength="120" value="' . e($project['title']) . '" required></label>'
            . '<label for="project-service">Primary AI service<select id="project-service" name="service_id" required>' . $serviceOptions . '</select></label>'
            . '<label for="project-description">Description and outcome<textarea id="project-description" name="description" rows="8" maxlength="4000" required>' . e($project['description']) . '</textarea></label></section>'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Budget and timing</p><h2>Budget and deadline</h2><p class="panel-lede">Future proposals must fall inside this range.</p></div></div><div class="grid">'
            . '<label for="project-budget-min">Minimum budget (USD)<input id="project-budget-min" type="number" step="0.01" min="0.01" name="budget_min" value="' . e($project['budget_min']) . '" required></label>'
            . '<label for="project-budget-max">Maximum budget (USD)<input id="project-budget-max" type="number" step="0.01" min="0.01" name="budget_max" value="' . e($project['budget_max']) . '" required></label>'
            . '<label for="project-target">Requested date<input id="project-target" type="date" name="target_date" value="' . e($project['target_date'] ?? '') . '"></label></div></section>'
            . '<section class="panel"><div class="cluster"><button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-ghost" href="/projects/' . $id . '">Cancel</a></div></section>'
            . '</form>';
        layout('Edit project', $form, ['lede' => 'Update the brief, budget and deadline.']);
        exit;
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/edit$#', $path, $match) && $method === 'POST' && $user['role'] === 'CLIENT') {
        verify_csrf();
        $id = (int) $match[1];
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT * FROM projects WHERE id=? AND client_id=? FOR UPDATE');
        $stmt->execute([$id, $user['id']]);
        $project = $stmt->fetch();
        if (!$project) { $db->rollBack(); http_response_code(403); exit('Forbidden'); }
        $reason = project_edit_block_reason($project);
        if ($reason !== null) { $db->rollBack(); http_response_code(422); exit($reason); }
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $min = (float) ($_POST['budget_min'] ?? 0);
        $max = (float) ($_POST['budget_max'] ?? 0);
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $target = ($_POST['target_date'] ?? '') ?: null;
        if ($title === '' || mb_strlen($title) > 120 || $description === '' || $min <= 0 || $min > $max || $max > 999999999.99) { $db->rollBack(); http_response_code(422); exit('Enter a title, description and valid budget range.'); }
        if ($target !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $target)) { $db->rollBack(); http_response_code(422); exit('Enter a valid requested date.'); }
        $svc = $db->prepare('SELECT id FROM ai_services WHERE id=? AND is_active=1');
        $svc->execute([$serviceId]);
        if (!$svc->fetch()) { $db->rollBack(); http_response_code(422); exit('Choose an active service category.'); }
        $db->prepare('UPDATE projects SET title=?,service_id=?,description=?,budget_min=?,budget_max=?,target_date=? WHERE id=? AND client_id=?')->execute([$title, $serviceId, $description, number_format($min, 2, '.', ''), number_format($max, 2, '.', ''), $target, $id, $user['id']]);
        $db->commit();
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/cancel$#', $path, $match) && $method === 'POST' && $user['role'] === 'CLIENT') {
        verify_csrf();
        $id = (int) $match[1];
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT status FROM projects WHERE id=? AND client_id=? FOR UPDATE');
        $stmt->execute([$id, $user['id']]);
        $status = $stmt->fetchColumn();
        if ($status === false) { $db->rollBack(); http_response_code(403); exit('Forbidden'); }
        if (!in_array($status, ['DRAFT', 'OPEN'], true)) { $db->rollBack(); http_response_code(422); exit('Only draft or open projects can be cancelled. Assigned work must be resolved through the assignment workflow or a dispute.'); }
        $db->prepare("UPDATE projects SET status='CANCELLED' WHERE id=? AND client_id=?")->execute([$id, $user['id']]);
        $db->prepare('INSERT INTO project_status_history(project_id,from_status,to_status,actor_user_id,note) VALUES(?,?,?,?,?)')->execute([$id, $status, 'CANCELLED', $user['id'], 'Cancelled by the client.']);
        $db->commit();
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/delete$#', $path, $match) && $method === 'POST' && $user['role'] === 'CLIENT') {
        verify_csrf();
        $id = (int) $match[1];
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT status,(SELECT COUNT(*) FROM proposals pr WHERE pr.project_id=p.id) proposal_count,(SELECT COUNT(*) FROM assignments a WHERE a.project_id=p.id) assignment_count FROM projects p WHERE p.id=? AND p.client_id=? FOR UPDATE');
        $stmt->execute([$id, $user['id']]);
        $project = $stmt->fetch();
        if (!$project) { $db->rollBack(); http_response_code(403); exit('Forbidden'); }
        if ($project['status'] !== 'DRAFT' || (int) $project['proposal_count'] > 0 || (int) $project['assignment_count'] > 0) { $db->rollBack(); http_response_code(422); exit('Only drafts without proposals or assignments can be deleted. Cancel the project instead to keep its record.'); }
        $db->prepare('DELETE FROM project_skills WHERE project_id=?')->execute([$id]);
        $db->prepare('DELETE FROM project_requirements WHERE project_id=?')->execute([$id]);
        $db->prepare('DELETE FROM project_status_history WHERE project_id=?')->execute([$id]);
        $db->prepare('DELETE FROM projects WHERE id=? AND client_id=?')->execute([$id, $user['id']]);
        $db->commit();
        redirect('/my/projects');
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/proposals$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        if ($user['role'] !== 'FREELANCER') { http_response_code(403); exit('Forbidden'); }
        $id = (int) $match[1];
        $bid = (float) ($_POST['bid_amount'] ?? 0);
        $days = (int) ($_POST['estimated_days'] ?? 0);
        $note = trim((string) ($_POST['cover_note'] ?? ''));
        $db = app_db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT budget_min,budget_max,status FROM projects WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $project = $stmt->fetch();
            if (!$project || $project['status'] !== 'OPEN' || $bid < (float) $project['budget_min'] || $bid > (float) $project['budget_max'] || $days < 1 || $days > 365 || mb_strlen($note) < 30) {
                $db->rollBack();
                layout('Proposal not submitted', alert_message('Check that the project is open, your price is within budget, your note has at least 30 characters and your duration is 1–365 days.') . '<p><a href="/projects/' . $id . '">Return to project</a></p>');
                exit;
            }
            $stmt = $db->prepare('SELECT id,status FROM proposals WHERE project_id=? AND freelancer_id=? FOR UPDATE');
            $stmt->execute([$id, $user['id']]);
            $existing = $stmt->fetch();
            if ($existing && $existing['status'] === 'WITHDRAWN') {
                $stmt = $db->prepare("UPDATE proposals SET status='SUBMITTED', cover_note=?, bid_amount=?, estimated_days=? WHERE id=? AND status='WITHDRAWN'");
                $stmt->execute([$note, number_format($bid, 2, '.', ''), $days, (int) $existing['id']]);
            } elseif ($existing) {
                $db->rollBack();
                layout('Proposal already exists', alert_message('You already submitted a proposal for this project.'));
                exit;
            } else {
                $db->prepare('INSERT INTO proposals(project_id,freelancer_id,cover_note,bid_amount,estimated_days) VALUES(?,?,?,?,?)')->execute([$id, $user['id'], $note, number_format($bid, 2, '.', ''), $days]);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        redirect('/projects/' . $id);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/proposals/([1-9][0-9]*)/withdraw$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $stmt = app_db()->prepare("UPDATE proposals SET status='WITHDRAWN' WHERE id=? AND project_id=? AND freelancer_id=? AND status='SUBMITTED'");
        $stmt->execute([(int) $match[2], (int) $match[1], $user['id']]);
        if ($stmt->rowCount() !== 1) { http_response_code(409); exit('Proposal can no longer be withdrawn.'); }
        redirect('/projects/' . (int) $match[1]);
    }

    if (preg_match('#^/projects/([1-9][0-9]*)/proposals/([1-9][0-9]*)/accept$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        if ($user['role'] !== 'CLIENT') { http_response_code(403); exit('Forbidden'); }
        $projectId = (int) $match[1];
        $proposalId = (int) $match[2];
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT p.id,p.freelancer_id,p.status,pr.status project_status,pr.client_id,u.status freelancer_status FROM proposals p JOIN projects pr ON pr.id=p.project_id JOIN users u ON u.id=p.freelancer_id WHERE p.project_id=? AND p.id=? FOR UPDATE");
        $stmt->execute([$projectId, $proposalId]);
        $proposal = $stmt->fetch();
        if (!$proposal || (int) $proposal['client_id'] !== (int) $user['id'] || $proposal['project_status'] !== 'OPEN' || $proposal['status'] !== 'SUBMITTED' || $proposal['freelancer_status'] !== 'ACTIVE') {
            $db->rollBack();
            http_response_code(409);
            layout('Selection unavailable', alert_message('This proposal can no longer be selected.') . '<a href="/projects/' . $projectId . '">Return to project</a>');
            exit;
        }
        $db->prepare("UPDATE proposals SET status='ACCEPTED' WHERE project_id=? AND id=?")->execute([$projectId, $proposalId]);
        $db->prepare('INSERT INTO assignments(project_id,accepted_proposal_id) VALUES(?,?)')->execute([$projectId, $proposalId]);
        $db->prepare("UPDATE proposals SET status='REJECTED' WHERE project_id=? AND status='SUBMITTED' AND id<>?")->execute([$projectId, $proposalId]);
        $db->commit();
        redirect('/assignments/' . $projectId);
    }

    if ($path === '/my/assignments' && $method === 'GET') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $statusFilter = (string) ($_GET['status'] ?? '');
        $assignmentStatuses = ['ASSIGNED', 'IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'COMPLETED', 'CANCELLED'];
        if (!in_array($statusFilter, $assignmentStatuses, true)) { $statusFilter = ''; }
        $extra = '';
        $params = [$user['id']];
        if ($q !== '') { $extra .= ' AND p.title LIKE ?'; $params[] = '%' . $q . '%'; }
        if ($statusFilter !== '') { $extra .= ' AND p.status=?'; $params[] = $statusFilter; }
        $sql = $user['role'] === 'CLIENT'
            ? 'SELECT a.project_id,p.title,p.status,u.display_name other_party FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id JOIN users u ON u.id=pr.freelancer_id WHERE p.client_id=?' . $extra . ' ORDER BY a.assigned_at DESC'
            : 'SELECT a.project_id,p.title,p.status,u.display_name other_party FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id JOIN users u ON u.id=p.client_id WHERE pr.freelancer_id=?' . $extra . ' ORDER BY a.assigned_at DESC';
        $stmt = app_db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $statusOptions = '<option value="">All statuses</option>' . implode('', array_map(fn($s) => '<option value="' . $s . '"' . ($s === $statusFilter ? ' selected' : '') . '>' . ucwords(strtolower(str_replace('_', ' ', $s))) . '</option>', $assignmentStatuses));
        $filterBar = '<form method="get" action="/my/assignments" class="filter-bar"><p class="muted">' . e(count($rows)) . ' assignment' . (count($rows) === 1 ? '' : 's') . '</p><div class="search-bar"><input name="q" value="' . e($q) . '" maxlength="120" placeholder="Search by project title" aria-label="Search assignments"><label class="sr-only" for="assignment-status-filter">Status</label><select id="assignment-status-filter" name="status">' . $statusOptions . '</select><button class="btn btn-ghost btn-sm" type="submit">Filter</button>' . ($q !== '' || $statusFilter !== '' ? '<a class="btn btn-ghost btn-sm" href="/my/assignments">Reset</a>' : '') . '</div><a class="btn btn-primary btn-sm" href="/projects">' . ($user['role'] === 'CLIENT' ? 'Find talent' : 'Find work') . '</a></form>';
        $content = $filterBar . ($rows
            ? '<section class="panel"><div class="panel-head"><div><h2>Engagements</h2><p class="panel-lede">Work accepted from proposals, newest first.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">' . ($user['role'] === 'CLIENT' ? 'Freelancer' : 'Client') . '</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td><a href="/assignments/' . e($r['project_id']) . '">' . e($r['title']) . '</a></td><td><span class="badge">' . e($r['status']) . '</span></td><td>' . e($r['other_party']) . '</td><td><a class="btn btn-ghost btn-sm" href="/assignments/' . e($r['project_id']) . '">Open</a></td></tr>', $rows)) . '</tbody></table></div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('layers', 20) . '</span><h2>' . ($q !== '' || $statusFilter !== '' ? 'No matching assignments' : 'No assignments yet') . '</h2><p>' . ($q !== '' || $statusFilter !== '' ? 'Adjust the search or status filter to see more assignments.' : 'Assignments appear when a client accepts your proposal or selects a freelancer.') . '</p><a class="btn btn-ghost" href="' . ($q !== '' || $statusFilter !== '' ? '/my/assignments' : '/projects') . '">' . ($q !== '' || $statusFilter !== '' ? 'Clear filters' : 'Browse projects') . '</a></div>');
        layout('My assignments', $content, ['lede' => 'Project engagements with their live workflow status.']);
        exit;
    }

    if (preg_match('#^/assignments/([1-9][0-9]*)$#', $path, $match) && $method === 'GET') {
        $assignmentId = (int) $match[1];
        $stmt = app_db()->prepare('SELECT p.id,p.title,p.status,p.description,p.client_id,pr.freelancer_id,pr.bid_amount,fu.display_name freelancer_name,cu.display_name client_name FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id JOIN users fu ON fu.id=pr.freelancer_id JOIN users cu ON cu.id=p.client_id WHERE a.project_id=?');
        $stmt->execute([$assignmentId]);
        $assignment = $stmt->fetch();
        if (!$assignment || ((int) $assignment['client_id'] !== (int) $user['id'] && (int) $assignment['freelancer_id'] !== (int) $user['id'] && !in_array($user['role'], ['ADMIN', 'MANAGER'], true))) { http_response_code(404); layout('Assignment not found', alert_message('This assignment is not available.')); exit; }
        $controls = '';
        if ((int) $assignment['freelancer_id'] === (int) $user['id']) {
            if ($assignment['status'] === 'ASSIGNED') $controls .= '<form method="post" action="/assignments/' . $assignmentId . '/start"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-primary" type="submit">Start work</button></form>';
            if (in_array($assignment['status'], ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW'], true)) $controls .= '<form method="post" action="/assignments/' . $assignmentId . '/submit" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="assignment-delivery-note">Delivery note<textarea id="assignment-delivery-note" name="note" minlength="1" maxlength="2000" required></textarea></label><button class="btn btn-primary" type="submit">Submit delivery</button></form>';
        }
        if ((int) $assignment['client_id'] === (int) $user['id'] && $assignment['status'] === 'SUBMITTED_FOR_REVIEW') {
            $controls .= '<div class="actions"><form method="post" action="/assignments/' . $assignmentId . '/complete"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-primary" type="submit">Confirm completion</button></form></div><form method="post" action="/assignments/' . $assignmentId . '/request-revisions" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="assignment-revision-reason">Revision reason<textarea id="assignment-revision-reason" name="reason" minlength="1" maxlength="2000" required></textarea></label><button class="btn btn-ghost" type="submit">Request revisions</button></form>';
        }
        $payment = app_db()->prepare('SELECT agreed_total,confirmed_total,pending_total,outstanding,available_to_submit,payment_status FROM v_assignment_payment_summary WHERE project_id=?');
        $payment->execute([$assignmentId]);
        $payment = $payment->fetch();
        $paymentPanel = '<section class="panel"><div class="panel-head"><div><h2>Simulated payment ledger</h2><p class="panel-lede">No money is transferred. Confirmed payments are analytical records only.</p></div><span class="badge">' . e($payment['payment_status'] ?? 'PENDING') . '</span></div><div class="ledger"><div class="ledger-item"><span>Agreed</span><strong class="ledger-value">$' . e($payment['agreed_total'] ?? $assignment['bid_amount']) . '</strong></div><div class="ledger-item"><span>Confirmed</span><strong class="ledger-value">$' . e($payment['confirmed_total'] ?? '0.00') . '</strong></div><div class="ledger-item"><span>Pending</span><strong class="ledger-value">$' . e($payment['pending_total'] ?? '0.00') . '</strong></div><div class="ledger-item"><span>Available to submit</span><strong class="ledger-value">$' . e($payment['available_to_submit'] ?? $assignment['bid_amount']) . '</strong></div></div>';
        if ((int) $assignment['client_id'] === (int) $user['id'] && !in_array($assignment['status'], ['CANCELLED'], true) && (float) ($payment['available_to_submit'] ?? $assignment['bid_amount']) > 0) {
            $paymentPanel .= '<form method="post" action="/assignments/' . $assignmentId . '/payments" class="stack mt-4"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="reference" value="' . e(sprintf('%08d-%04d-%04d-%04d-%012d', random_int(0, 99999999), random_int(0, 9999), random_int(0, 9999), random_int(0, 9999), random_int(0, 999999999999))) . '"><label for="payment-amount">Amount<input id="payment-amount" type="number" step="0.01" min="0.01" max="' . e($payment['available_to_submit'] ?? $assignment['bid_amount']) . '" name="amount" required></label><label for="payment-memo">Memo<input id="payment-memo" name="memo" maxlength="250"></label><div class="cluster"><button class="btn btn-primary" type="submit">Submit simulated payment</button><span class="muted">Recorded for analysis only.</span></div></form>';
        }
        $paymentPanel .= '</section>';
        $reviewPanel = '';
        if ($assignment['status'] === 'COMPLETED' && in_array((int) $user['id'], [(int) $assignment['client_id'], (int) $assignment['freelancer_id']], true)) {
            $direction = (int) $user['id'] === (int) $assignment['client_id'] ? 'CLIENT_TO_FREELANCER' : 'FREELANCER_TO_CLIENT';
            $reviewRows = app_db()->prepare('SELECT direction,rating,comment FROM reviews WHERE assignment_project_id=? ORDER BY direction');
            $reviewRows->execute([$assignmentId]);
            $savedReviews = $reviewRows->fetchAll();
            $reviewCards = $savedReviews ? implode('', array_map(fn($review) => '<article class="review-card"><p><strong>' . e($review['direction'] === 'CLIENT_TO_FREELANCER' ? 'Client review' : 'Freelancer review') . '</strong> <span class="badge">' . e($review['rating']) . ' / 5</span></p><p>' . e($review['comment'] ?: 'No written comment.') . '</p></article>', $savedReviews)) : '<p class="muted">No reviews have been submitted yet.</p>';
            $existing = array_filter($savedReviews, fn($review) => $review['direction'] === $direction);
            $reviewPanel = '<section class="panel"><div class="panel-head"><div><h2>Reviews</h2><p class="panel-lede">Reviews unlock after completion.</p></div></div>' . $reviewCards;
            if (!$existing) {
                $reviewPanel .= '<div class="profile-section"><h3>Leave your review</h3><form method="post" action="/assignments/' . $assignmentId . '/reviews" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="review-rating">Rating<select id="review-rating" name="rating" required><option value="">Select rating</option><option value="5">5 — Excellent</option><option value="4">4 — Good</option><option value="3">3 — Fair</option><option value="2">2 — Poor</option><option value="1">1 — Very poor</option></select></label><label for="review-comment">Comment<textarea id="review-comment" name="comment" maxlength="1000" placeholder="Share useful feedback for the other party."></textarea></label><button class="btn btn-primary" type="submit">Submit review</button></form></div>';
            }
            $reviewPanel .= '</section>';
        }
        $disputePanel = '';
        $party = in_array((int) $user['id'], [(int) $assignment['client_id'], (int) $assignment['freelancer_id']], true);
        if ($party) {
            $disputes = app_db()->prepare('SELECT subject,status,description,resolution FROM disputes WHERE assignment_project_id=? ORDER BY created_at DESC');
            $disputes->execute([$assignmentId]);
            $disputeRows = $disputes->fetchAll();
            $disputePanel = '<section class="panel"><div class="panel-head"><div><h2>Private disputes</h2><p class="panel-lede">Visible only to the two parties and platform staff.</p></div></div>' . ($disputeRows ? '<div class="list-stack">' . implode('', array_map(fn($d) => '<article class="list-row"><div class="list-row-main"><strong>' . e($d['subject']) . '</strong><small>' . e($d['description']) . '</small>' . ($d['resolution'] ? '<small class="muted">Outcome: ' . e($d['resolution']) . '</small>' : '') . '</div><span class="badge">' . e($d['status']) . '</span></article>', $disputeRows)) . '</div>' : '<p class="muted">No dispute cases.</p>') . ($assignment['status'] !== 'CANCELLED' ? '<form method="post" action="/assignments/' . $assignmentId . '/disputes" class="stack mt-4"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="dispute-subject">Subject<input id="dispute-subject" name="subject" maxlength="120" required></label><label for="dispute-description">Complaint<textarea id="dispute-description" name="description" minlength="20" maxlength="2000" required></textarea></label><button class="btn btn-ghost" type="submit">Open private dispute</button></form>' : '') . '</section>';
        }
        $history = app_db()->prepare('SELECT h.*,u.display_name FROM project_status_history h JOIN users u ON u.id=h.actor_user_id WHERE h.project_id=? ORDER BY h.created_at DESC,h.id DESC');
        $history->execute([$assignmentId]);
        $events = $history->fetchAll();
        $timeline = $events ? '<ul class="timeline-list">' . implode('', array_map(fn($i, $h) => '<li class="' . ($i === 0 ? 'is-current' : 'is-done') . '"><span class="tl-title">' . e(str_replace('_', ' ', (string) $h['to_status'])) . '</span><span class="tl-meta">' . e($h['display_name']) . ' &middot; ' . e(date('j M Y H:i', strtotime((string) $h['created_at']))) . '</span>' . ($h['note'] ? '<span class="tl-note">' . e($h['note']) . '</span>' : '') . '</li>', array_keys($events), $events)) . '</ul>' : '<p class="muted">No timeline events recorded.</p>';
        $summary = '<div class="stat-row"><div><span>Client</span><strong>' . e($assignment['client_name']) . '</strong></div><div><span>Freelancer</span><strong>' . e($assignment['freelancer_name']) . '</strong></div><div><span>Agreed amount</span><strong>$' . e($assignment['bid_amount']) . '</strong></div></div>';
        $brief = '<section class="panel mt-4"><div class="panel-head"><div><h2>Project brief</h2><p class="panel-lede">The agreed project description.</p></div><span class="badge">' . e($assignment['status']) . '</span></div><p class="talent-bio">' . nl2br(e($assignment['description'])) . '</p></section>';
        $timelinePanel = '<section class="panel"><div class="panel-head"><div><h2>Workflow timeline</h2><p class="panel-lede">Recorded project status history.</p></div></div>' . $timeline . '</section>';
        $controlsPanel = $controls !== '' ? '<section class="panel"><div class="panel-head"><div><h2>Next actions</h2><p class="panel-lede">Available to your role in the current state.</p></div></div>' . $controls . '</section>' : '';
        $contactPanel = '';
        if (in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
            $otherId = (int) $assignment['client_id'] === (int) $user['id'] ? (int) $assignment['freelancer_id'] : (int) $assignment['client_id'];
            $contactButton = message_contact_button($otherId, 'Message ' . ($user['role'] === 'CLIENT' ? 'freelancer' : 'client'));
            if ($contactButton !== '') { $contactPanel = '<section class="panel mt-4"><div class="panel-head"><div><h2>Contact</h2><p class="panel-lede">Discuss the work privately.</p></div></div>' . $contactButton . '</section>'; }
        }
        $layout = $summary . $brief . ($controlsPanel !== '' ? '<div class="split-grid mt-4">' . $timelinePanel . $controlsPanel . '</div>' : $timelinePanel) . '<div class="mt-4">' . $paymentPanel . $reviewPanel . $disputePanel . '</div>' . $contactPanel;
        layout('Assignment: ' . $assignment['title'], $layout, ['lede' => 'Project delivery from assignment through review and simulated payment.']);
        exit;
    }

    if (preg_match('#^/assignments/([1-9][0-9]*)/disputes$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $assignmentId = (int) $match[1];
        $stmt = app_db()->prepare('SELECT p.client_id,pr.freelancer_id FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id WHERE a.project_id=?');
        $stmt->execute([$assignmentId]);
        $assignment = $stmt->fetch();
        if (!$assignment || !in_array((int) $user['id'], [(int) $assignment['client_id'], (int) $assignment['freelancer_id']], true)) { http_response_code(403); exit('Forbidden'); }
        $live = app_db()->prepare("SELECT COUNT(*) FROM disputes WHERE assignment_project_id=? AND status IN ('OPEN','IN_REVIEW')");
        $live->execute([$assignmentId]);
        if ((int) $live->fetchColumn() > 0) { http_response_code(409); exit('An active dispute already exists'); }
        app_db()->prepare('INSERT INTO disputes(assignment_project_id,opened_by_user_id,subject,description) VALUES(?,?,?,?)')->execute([$assignmentId, $user['id'], trim((string) ($_POST['subject'] ?? '')), trim((string) ($_POST['description'] ?? ''))]);
        redirect('/assignments/' . $assignmentId);
    }

    if ($path === '/my/payments' && $method === 'GET' && in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
        $sql = $user['role'] === 'CLIENT'
            ? 'SELECT v.project_id,p.title,v.agreed_total,v.confirmed_total,v.pending_total,v.outstanding,v.payment_status FROM v_assignment_payment_summary v JOIN projects p ON p.id=v.project_id WHERE p.client_id=? ORDER BY p.updated_at DESC'
            : 'SELECT v.project_id,p.title,v.agreed_total,v.confirmed_total,v.pending_total,v.outstanding,v.payment_status FROM v_assignment_payment_summary v JOIN projects p ON p.id=v.project_id JOIN proposals pr ON pr.project_id=p.id AND pr.id=(SELECT accepted_proposal_id FROM assignments WHERE project_id=p.id) WHERE pr.freelancer_id=? ORDER BY p.updated_at DESC';
        $stmt = app_db()->prepare($sql);
        $stmt->execute([$user['id']]);
        $rows = $stmt->fetchAll();
        $gigSql = $user['role'] === 'CLIENT'
            ? 'SELECT v.gig_order_id,g.title,v.agreed_total,v.confirmed_total,v.pending_total,v.outstanding,v.payment_status FROM v_gig_order_payment_summary v JOIN gig_orders o ON o.id=v.gig_order_id JOIN gigs g ON g.id=o.gig_id WHERE o.client_id=? ORDER BY o.updated_at DESC'
            : 'SELECT v.gig_order_id,g.title,v.agreed_total,v.confirmed_total,v.pending_total,v.outstanding,v.payment_status FROM v_gig_order_payment_summary v JOIN gig_orders o ON o.id=v.gig_order_id JOIN gigs g ON g.id=o.gig_id WHERE o.freelancer_id=? ORDER BY o.updated_at DESC';
        $gigStmt = app_db()->prepare($gigSql);
        $gigStmt->execute([$user['id']]);
        $gigRows = $gigStmt->fetchAll();
        $intro = $user['role'] === 'CLIENT' ? 'Review simulated payments, outstanding balances and available project budget.' : 'Review agreed project amounts, confirmed payments and outstanding balances for your work.';
        $totals = ['confirmed' => 0.0, 'pending' => 0.0, 'outstanding' => 0.0];
        foreach (array_merge($rows, $gigRows) as $row) {
            $totals['confirmed'] += (float) $row['confirmed_total'];
            $totals['pending'] += (float) $row['pending_total'];
            $totals['outstanding'] += (float) $row['outstanding'];
        }
        $summary = '<div class="stat-row"><div><span>Confirmed</span><strong>$' . e(number_format($totals['confirmed'], 2)) . '</strong></div><div><span>Pending review</span><strong>$' . e(number_format($totals['pending'], 2)) . '</strong></div><div><span>Outstanding</span><strong>$' . e(number_format($totals['outstanding'], 2)) . '</strong></div></div>'
            . '<p class="muted mt-3">All payment records are simulated analytical records. No funds are transferred.</p>';
        $assignmentPanel = '<section class="panel"><div class="panel-head"><div><h2>Assignment ledger</h2><p class="panel-lede">Agreed, confirmed, pending and outstanding amounts by project.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Agreed</th><th scope="col">Confirmed</th><th scope="col">Pending</th><th scope="col">Outstanding</th><th scope="col">Status</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td><a href="/assignments/' . e($r['project_id']) . '">' . e($r['title']) . '</a></td><td class="num">$' . e($r['agreed_total']) . '</td><td class="num">$' . e($r['confirmed_total']) . '</td><td class="num">$' . e($r['pending_total']) . '</td><td class="num">$' . e($r['outstanding']) . '</td><td><span class="badge">' . e($r['payment_status']) . '</span></td></tr>', $rows)) . '</tbody></table></div></section>';
        $gigPanel = $gigRows
            ? '<section class="panel"><div class="panel-head"><div><h2>Gig order ledger</h2><p class="panel-lede">Agreed, confirmed, pending and outstanding amounts by gig order.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Gig</th><th scope="col">Agreed</th><th scope="col">Confirmed</th><th scope="col">Pending</th><th scope="col">Outstanding</th><th scope="col">Status</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td><a href="/orders/' . e($r['gig_order_id']) . '">' . e($r['title']) . '</a></td><td class="num">$' . e($r['agreed_total']) . '</td><td class="num">$' . e($r['confirmed_total']) . '</td><td class="num">$' . e($r['pending_total']) . '</td><td class="num">$' . e($r['outstanding']) . '</td><td><span class="badge">' . e($r['payment_status']) . '</span></td></tr>', $gigRows)) . '</tbody></table></div></section>'
            : '';
        $content = $rows || $gigRows
            ? $summary . ($rows ? $assignmentPanel : '') . $gigPanel
            : $summary . '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('cash', 20) . '</span><h2>No payment records yet</h2><p>Ledger entries appear once an assignment is in place.</p><a class="btn btn-ghost" href="/my/assignments">Open assignments</a></div>';
        layout('Payment information', $content, ['lede' => $intro]);
        exit;
    }

    if ($path === '/messages' && $method === 'GET' && in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
        if (!messaging_enabled()) { http_response_code(404); layout('Not found', alert_message('We could not find that page.')); exit; }
        $isClient = $user['role'] === 'CLIENT';
        $stmt = app_db()->prepare('SELECT c.id,u.display_name other_name,'
            . '(SELECT m.body FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) last_body,'
            . '(SELECT m.created_at FROM messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) last_at,'
            . '(SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_id<>? AND m.read_at IS NULL) unread '
            . 'FROM conversations c JOIN users u ON u.id=' . ($isClient ? 'c.freelancer_id' : 'c.client_id') . ' WHERE ' . ($isClient ? 'c.client_id' : 'c.freelancer_id') . '=? ORDER BY c.updated_at DESC');
        $stmt->execute([$user['id'], $user['id']]);
        $conversations = $stmt->fetchAll();
        $content = $conversations
            ? '<section class="panel"><div class="panel-head"><div><h2>Inbox</h2><p class="panel-lede">Private conversations with your ' . ($isClient ? 'freelancers' : 'clients') . '.</p></div><span class="badge">' . e(count($conversations)) . '</span></div><div class="list-stack">' . implode('', array_map(fn($c) => '<a class="list-row message-row" href="/messages/' . e($c['id']) . '"><div class="list-row-main"><strong>' . e($c['other_name']) . ((int) $c['unread'] > 0 ? ' <span class="badge unread-badge">' . e($c['unread']) . ' new</span>' : '') . '</strong><small>' . e($c['last_body'] !== null ? mb_strimwidth((string) $c['last_body'], 0, 90, '…') : 'No messages yet — say hello.') . '</small></div><div class="list-row-side"><small class="muted">' . e($c['last_at'] !== null ? date('j M Y H:i', strtotime((string) $c['last_at'])) : '') . '</small></div></a>', $conversations)) . '</div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('mail', 20) . '</span><h2>No conversations yet</h2><p>' . ($isClient ? 'Start a conversation from a freelancer profile, gig, proposal, assignment or order.' : 'Clients can message you from your gigs and proposals. New conversations appear here.') . '</p><a class="btn btn-ghost" href="' . ($isClient ? '/freelancers' : '/my/gigs') . '">' . ($isClient ? 'Find talent' : 'My gigs') . '</a></div>';
        layout('Messages', $content, ['lede' => 'Private, asynchronous messages between clients and freelancers.']);
        exit;
    }

    if (preg_match('#^/messages/start$#', $path) && $method === 'POST' && in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
        verify_csrf();
        if (!messaging_enabled()) { http_response_code(404); exit('Not found'); }
        $otherId = (int) ($_POST['user_id'] ?? 0);
        $db = app_db();
        $stmt = $db->prepare('SELECT id,role FROM users WHERE id=? AND status=\'ACTIVE\'');
        $stmt->execute([$otherId]);
        $other = $stmt->fetch();
        $expectedRole = $user['role'] === 'CLIENT' ? 'FREELANCER' : 'CLIENT';
        if (!$other || $other['role'] !== $expectedRole) { http_response_code(422); exit('You can only message ' . ($expectedRole === 'FREELANCER' ? 'freelancers' : 'clients') . '.'); }
        $clientId = $user['role'] === 'CLIENT' ? (int) $user['id'] : $otherId;
        $freelancerId = $user['role'] === 'FREELANCER' ? (int) $user['id'] : $otherId;
        $db->prepare('INSERT IGNORE INTO conversations(client_id,freelancer_id) VALUES(?,?)')->execute([$clientId, $freelancerId]);
        $find = $db->prepare('SELECT id FROM conversations WHERE client_id=? AND freelancer_id=?');
        $find->execute([$clientId, $freelancerId]);
        redirect('/messages/' . (int) $find->fetchColumn());
    }

    if (preg_match('#^/messages/([1-9][0-9]*)$#', $path, $match) && $method === 'GET' && in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
        if (!messaging_enabled()) { http_response_code(404); layout('Not found', alert_message('We could not find that page.')); exit; }
        $conversationId = (int) $match[1];
        $db = app_db();
        $stmt = $db->prepare('SELECT c.id,c.client_id,c.freelancer_id,uc.display_name client_name,uf.display_name freelancer_name FROM conversations c JOIN users uc ON uc.id=c.client_id JOIN users uf ON uf.id=c.freelancer_id WHERE c.id=?');
        $stmt->execute([$conversationId]);
        $conversation = $stmt->fetch();
        if (!$conversation || ((int) $conversation['client_id'] !== (int) $user['id'] && (int) $conversation['freelancer_id'] !== (int) $user['id'])) { http_response_code(404); layout('Conversation not found', alert_message('This conversation is not available.')); exit; }
        $db->prepare('UPDATE messages SET read_at=UTC_TIMESTAMP(6) WHERE conversation_id=? AND sender_id<>? AND read_at IS NULL')->execute([$conversationId, $user['id']]);
        $stmt = $db->prepare('SELECT m.id,m.sender_id,m.body,m.created_at,m.read_at,u.display_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? ORDER BY m.id ASC');
        $stmt->execute([$conversationId]);
        $messages = $stmt->fetchAll();
        $otherName = (int) $conversation['client_id'] === (int) $user['id'] ? $conversation['freelancer_name'] : $conversation['client_name'];
        $lastMineId = 0;
        foreach ($messages as $m) { if ((int) $m['sender_id'] === (int) $user['id']) { $lastMineId = (int) $m['id']; } }
        $bubbles = $messages
            ? '<div class="message-list">' . implode('', array_map(function ($m) use ($user, $lastMineId) {
                $mine = (int) $m['sender_id'] === (int) $user['id'];
                $receipt = $mine && (int) $m['id'] === $lastMineId ? '<small class="message-receipt">' . ($m['read_at'] !== null ? 'Read' : 'Delivered') . '</small>' : '';
                return '<article class="message' . ($mine ? ' mine' : '') . '"><p class="message-body">' . nl2br(e($m['body'])) . '</p><div class="message-meta"><small class="muted">' . e($mine ? 'You' : $m['display_name']) . ' &middot; ' . e(date('j M Y H:i', strtotime((string) $m['created_at']))) . '</small>' . $receipt . '</div></article>';
            }, $messages)) . '</div>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('mail', 20) . '</span><h2>No messages yet</h2><p>Send the first message below. Only you and ' . e($otherName) . ' can read this conversation.</p></div>';
        $form = '<form method="post" action="/messages/' . $conversationId . '" class="stack mt-4"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="message-body">Message<textarea id="message-body" name="body" rows="3" maxlength="2000" required placeholder="Write a message to ' . e($otherName) . '…"></textarea></label><div class="cluster"><button class="btn btn-primary" type="submit">Send message</button><span class="muted">Up to 2,000 characters. Messages are private to the two participants.</span></div></form>';
        layout('Conversation with ' . $otherName, '<section class="panel"><div class="panel-head"><div><h2>' . e($otherName) . '</h2><p class="panel-lede">Private conversation.</p></div><a class="btn btn-ghost btn-sm" href="/messages">Back to inbox</a></div>' . $bubbles . $form . '</section>', ['lede' => 'Only the two participants can read or send messages here.']);
        exit;
    }

    if (preg_match('#^/messages/([1-9][0-9]*)$#', $path, $match) && $method === 'POST' && in_array($user['role'], ['CLIENT', 'FREELANCER'], true)) {
        verify_csrf();
        if (!messaging_enabled()) { http_response_code(404); exit('Not found'); }
        $conversationId = (int) $match[1];
        $rawBody = (string) ($_POST['body'] ?? '');
        if (!mb_check_encoding($rawBody, 'UTF-8')) { http_response_code(422); exit('Messages must use valid UTF-8 text.'); }
        $body = trim($rawBody);
        if ($body === '' || mb_strlen($body) > 2000) { http_response_code(422); exit('Messages must be between 1 and 2,000 characters.'); }
        $db = app_db();
        $stmt = $db->prepare('SELECT client_id,freelancer_id FROM conversations WHERE id=?');
        $stmt->execute([$conversationId]);
        $conversation = $stmt->fetch();
        if (!$conversation || ((int) $conversation['client_id'] !== (int) $user['id'] && (int) $conversation['freelancer_id'] !== (int) $user['id'])) { http_response_code(403); exit('Forbidden'); }
        $db->beginTransaction();
        $db->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)')->execute([$conversationId, $user['id'], $body]);
        $db->prepare('UPDATE conversations SET updated_at=UTC_TIMESTAMP(6) WHERE id=?')->execute([$conversationId]);
        $db->commit();
        redirect('/messages/' . $conversationId);
    }

    if ($path === '/admin/activity' && $method === 'GET' && $user['role'] === 'ADMIN') {
        $db = app_db();
        $projects = $db->query("SELECT p.id,p.title,p.status,p.created_at,u.display_name client_name,s.name service_name,(SELECT COUNT(*) FROM proposals pr WHERE pr.project_id=p.id) proposal_count FROM projects p JOIN users u ON u.id=p.client_id JOIN ai_services s ON s.id=p.service_id ORDER BY p.updated_at DESC,p.id DESC LIMIT 50")->fetchAll();
        $proposals = $db->query("SELECT pr.id,pr.status,pr.bid_amount,pr.created_at,p.title,fu.display_name freelancer_name,cu.display_name client_name FROM proposals pr JOIN projects p ON p.id=pr.project_id JOIN users fu ON fu.id=pr.freelancer_id JOIN users cu ON cu.id=p.client_id ORDER BY pr.created_at DESC,pr.id DESC LIMIT 50")->fetchAll();
        $projectTable = $projects ? '<div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Client</th><th scope="col">Service</th><th scope="col">Status</th><th scope="col">Proposals</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td><a href="/projects/' . e($r['id']) . '">' . e($r['title']) . '</a></td><td>' . e($r['client_name']) . '</td><td>' . e($r['service_name']) . '</td><td><span class="badge">' . e($r['status']) . '</span></td><td class="num">' . e($r['proposal_count']) . '</td></tr>', $projects)) . '</tbody></table></div>' : '<p class="muted">No project activity.</p>';
        $proposalTable = $proposals ? '<div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Freelancer</th><th scope="col">Client</th><th scope="col">Offer</th><th scope="col">Status</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . e($r['title']) . '</td><td>' . e($r['freelancer_name']) . '</td><td>' . e($r['client_name']) . '</td><td class="num">$' . e($r['bid_amount']) . '</td><td><span class="badge">' . e($r['status']) . '</span></td></tr>', $proposals)) . '</tbody></table></div>' : '<p class="muted">No proposal activity.</p>';
        $projectCount = count($projects);
        $proposalCount = count($proposals);
        $acceptedCount = count(array_filter($proposals, fn($row) => $row['status'] === 'ACCEPTED'));
        $content = '<div class="metric-grid">'
            . '<div class="metric-tile metric-tile--info"><span class="metric-label">' . aifl_icon('folder', 14) . 'Projects tracked</span><strong class="metric-tile-value">' . e($projectCount) . '</strong><span class="metric-tile-note">Most recent records</span></div>'
            . '<div class="metric-tile metric-tile--accent"><span class="metric-label">' . aifl_icon('clipboard', 14) . 'Proposals received</span><strong class="metric-tile-value">' . e($proposalCount) . '</strong><span class="metric-tile-note">Latest across the platform</span></div>'
            . '<div class="metric-tile metric-tile--success"><span class="metric-label">' . aifl_icon('check', 14) . 'Accepted proposals</span><strong class="metric-tile-value">' . e($acceptedCount) . '</strong><span class="metric-tile-note">Selection outcomes</span></div>'
            . '</div>'
            . '<section class="panel mt-4"><div class="panel-head"><div><h2>Project activity</h2><p class="panel-lede">Recent projects across the marketplace.</p></div></div>' . $projectTable . '</section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Proposal activity</h2><p class="panel-lede">Latest offers and selection outcomes.</p></div></div>' . $proposalTable . '</section>';
        layout('Platform activity', $content, ['lede' => 'Monitor publishing, proposal volume and freelancer selection.']);
        exit;
    }

    if ($path === '/admin/disputes' && $method === 'GET' && $user['role'] === 'ADMIN') {
        $rows = app_db()->query("SELECT d.id,d.subject,d.status,d.created_at,p.title FROM disputes d JOIN projects p ON p.id=d.assignment_project_id ORDER BY FIELD(d.status,'OPEN','IN_REVIEW','RESOLVED','DISMISSED'),d.created_at")->fetchAll();
        $content = $rows
            ? '<section class="panel"><div class="panel-head"><div><h2>Dispute queue</h2><p class="panel-lede">Open, in review, resolved and dismissed cases.</p></div><span class="badge">' . e(count($rows)) . '</span></div><div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Subject</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(fn($d) => '<tr><td>' . e($d['title']) . '</td><td>' . e($d['subject']) . '</td><td><span class="badge">' . e($d['status']) . '</span></td><td><div class="cluster">' . (in_array($d['status'], ['OPEN'], true) ? '<form method="post" action="/admin/disputes/' . e($d['id']) . '/triage" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">Triage</button></form>' : '') . (in_array($d['status'], ['OPEN','IN_REVIEW'], true) ? '<form method="post" action="/admin/disputes/' . e($d['id']) . '/resolve" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="resolution" value="Reviewed and resolved by Admin"><button class="btn btn-ghost btn-sm" type="submit">Resolve</button></form><form method="post" action="/admin/disputes/' . e($d['id']) . '/dismiss" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="resolution" value="Dismissed by Admin"><button class="btn btn-ghost btn-sm" type="submit">Dismiss</button></form>' : '') . '</div></td></tr>', $rows)) . '</tbody></table></div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('shield', 20) . '</span><h2>No dispute cases</h2><p>Private cases opened on assignments appear here for review.</p></div>';
        layout('Dispute queue', $content, ['lede' => 'Private dispute cases requiring platform review.']);
        exit;
    }

    if (preg_match('#^/admin/disputes/([1-9][0-9]*)/(triage|resolve|dismiss)$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        $state = ['triage' => 'IN_REVIEW', 'resolve' => 'RESOLVED', 'dismiss' => 'DISMISSED'][$match[2]];
        $terminal = in_array($state, ['RESOLVED', 'DISMISSED'], true);
        app_db()->prepare('UPDATE disputes SET status=?,resolved_by_user_id=?,resolution=?,resolved_at=? WHERE id=? AND status IN ("OPEN","IN_REVIEW")')->execute([$state, $terminal ? $user['id'] : null, $terminal ? trim((string) ($_POST['resolution'] ?? '')) : null, $terminal ? date('Y-m-d H:i:s.u') : null, (int) $match[1]]);
        redirect('/admin/disputes');
    }

    if (preg_match('#^/assignments/([1-9][0-9]*)/payments$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $assignmentId = (int) $match[1];
        $amount = (float) ($_POST['amount'] ?? 0);
        $memo = trim((string) ($_POST['memo'] ?? '')) ?: null;
        $reference = trim((string) ($_POST['reference'] ?? ''));
        if (!preg_match('/^[0-9a-f-]{36}$/i', $reference)) { http_response_code(422); exit('Invalid payment reference'); }
        $db = app_db();
        $targetCols = 'assignment_project_id,gig_order_id,amount,memo';
        $db->beginTransaction();
        try {
            $owner = $db->prepare('SELECT p.client_id FROM assignments a JOIN projects p ON p.id=a.project_id WHERE a.project_id=? FOR UPDATE');
            $owner->execute([$assignmentId]);
            $clientId = $owner->fetchColumn();
            if ($clientId === false || (int) $clientId !== (int) $user['id'] || $amount <= 0) {
                $db->rollBack();
                http_response_code(403);
                exit('Payment is not allowed');
            }
            $existing = $db->prepare('SELECT ' . $targetCols . ' FROM payments WHERE reference=?');
            $existing->execute([$reference]);
            $replay = $existing->fetch();
            if ($replay) {
                $sameTarget = (int) $replay['assignment_project_id'] === $assignmentId && $replay['gig_order_id'] === null;
                if (!$sameTarget || (float) $replay['amount'] !== round($amount, 2) || (string) ($replay['memo'] ?? '') !== (string) ($memo ?? '')) {
                    $db->rollBack();
                    http_response_code(409);
                    exit('Payment reference payload conflict');
                }
                $db->commit();
                redirect('/assignments/' . $assignmentId);
            }
            $cap = $db->prepare('SELECT available_to_submit FROM v_assignment_payment_summary WHERE project_id=?');
            $cap->execute([$assignmentId]);
            if (round($amount, 2) > (float) $cap->fetchColumn()) {
                $db->rollBack();
                http_response_code(422);
                exit('Payment exceeds the outstanding balance');
            }
            try {
                $db->prepare('INSERT INTO payments(assignment_project_id,reference,amount,memo) VALUES(?,?,?,?)')->execute([$assignmentId, $reference, number_format($amount, 2, '.', ''), $memo]);
            } catch (PDOException $error) {
                if ((int) $error->errorInfo[1] !== 1062) { throw $error; }
                $db->rollBack();
                $winner = $db->prepare('SELECT ' . $targetCols . ' FROM payments WHERE reference=?');
                $winner->execute([$reference]);
                $row = $winner->fetch();
                if ($row && (int) $row['assignment_project_id'] === $assignmentId && $row['gig_order_id'] === null && (float) $row['amount'] === round($amount, 2) && (string) ($row['memo'] ?? '') === (string) ($memo ?? '')) {
                    redirect('/assignments/' . $assignmentId);
                }
                http_response_code(409);
                exit('Payment reference payload conflict');
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        redirect('/assignments/' . $assignmentId);
    }

    if (preg_match('#^/assignments/([1-9][0-9]*)/reviews$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $assignmentId = (int) $match[1];
        $rating = (int) ($_POST['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) { http_response_code(422); exit('Rating must be 1 to 5'); }
        $stmt = app_db()->prepare('SELECT p.client_id,pr.freelancer_id,p.status FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id WHERE a.project_id=?');
        $stmt->execute([$assignmentId]);
        $assignment = $stmt->fetch();
        if (!$assignment || $assignment['status'] !== 'COMPLETED') { http_response_code(409); exit('Reviews unlock after completion'); }
        $direction = (int) $user['id'] === (int) $assignment['client_id'] ? 'CLIENT_TO_FREELANCER' : ((int) $user['id'] === (int) $assignment['freelancer_id'] ? 'FREELANCER_TO_CLIENT' : '');
        if ($direction === '') { http_response_code(403); exit('Forbidden'); }
        $existing = app_db()->prepare('SELECT id FROM reviews WHERE assignment_project_id=? AND direction=?');
        $existing->execute([$assignmentId, $direction]);
        if ($existing->fetch()) { http_response_code(409); exit('You have already reviewed this assignment.'); }
        app_db()->prepare('INSERT INTO reviews(assignment_project_id,direction,rating,comment) VALUES(?,?,?,?)')->execute([$assignmentId, $direction, $rating, trim((string) ($_POST['comment'] ?? '')) ?: null]);
        redirect('/assignments/' . $assignmentId);
    }

    if (preg_match('#^/assignments/([1-9][0-9]*)/(start|submit|complete|request-revisions)$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $assignmentId = (int) $match[1];
        $action = $match[2];
        $db = app_db();
        $stmt = $db->prepare('SELECT p.status,p.client_id,pr.freelancer_id FROM assignments a JOIN projects p ON p.id=a.project_id JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id WHERE a.project_id=? FOR UPDATE');
        $stmt->execute([$assignmentId]);
        $a = $stmt->fetch();
        if (!$a) { http_response_code(404); exit('Not found'); }
        $next = ['start' => [['ASSIGNED'], 'IN_PROGRESS', $a['freelancer_id']], 'submit' => [['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW'], 'SUBMITTED_FOR_REVIEW', $a['freelancer_id']], 'complete' => [['SUBMITTED_FOR_REVIEW'], 'COMPLETED', $a['client_id']], 'request-revisions' => [['SUBMITTED_FOR_REVIEW'], 'IN_PROGRESS', $a['client_id']]][$action];
        $allowed = in_array($a['status'], $next[0], true);
        if (!$allowed || (int) $user['id'] !== (int) $next[2]) { http_response_code(409); exit('Action is not allowed in the current state'); }
        $note = $action === 'submit' ? trim((string) ($_POST['note'] ?? '')) : ($action === 'request-revisions' ? trim((string) ($_POST['reason'] ?? '')) : null);
        if (in_array($action, ['submit', 'request-revisions'], true) && $note === '') { http_response_code(422); exit('A note is required'); }
        $db->beginTransaction();
        $db->prepare('UPDATE projects SET status=? WHERE id=?')->execute([$next[1], $assignmentId]);
        $db->prepare('INSERT INTO project_status_history(project_id,from_status,to_status,actor_user_id,note) VALUES(?,?,?,?,?)')->execute([$assignmentId, $a['status'], $next[1], $user['id'], $note]);
        $db->commit();
        redirect('/assignments/' . $assignmentId);
    }

    if ($path === '/freelancers' && $method === 'GET') {
        $rows = app_db()->query('SELECT u.id user_id,u.display_name,fp.headline,fp.bio,v.proposals,v.assignments,v.completed,v.review_count,v.average_rating FROM freelancer_profiles fp JOIN users u ON u.id=fp.user_id AND u.status="ACTIVE" JOIN v_freelancer_project_summary v ON v.user_id=fp.user_id ORDER BY v.average_rating IS NULL, v.average_rating DESC, u.display_name LIMIT 30')->fetchAll();
        $cards = $rows ? '<div class="grid">' . implode('', array_map(fn($r) => '<article class="card talent-card"><div class="talent-head"><span class="avatar avatar--lg">' . e(aifl_initials((string) $r['display_name'])) . '</span><div><h2><a href="/freelancers/' . e($r['user_id']) . '">' . e($r['display_name']) . '</a></h2><p>' . e($r['headline'] ?: 'AI freelancer') . '</p></div></div><p class="talent-bio">' . e(mb_strimwidth((string) ($r['bio'] ?: 'Profile details coming soon.'), 0, 150, '…')) . '</p><div class="talent-stats"><div><strong>' . e($r['completed']) . '</strong><small>Projects</small></div><div><strong>' . e($r['review_count']) . '</strong><small>Reviews</small></div><div><strong>' . ($r['average_rating'] === null ? '—' : e(number_format((float) $r['average_rating'], 1))) . '</strong><small>Rating</small></div></div><a class="btn btn-ghost btn-sm" href="/freelancers/' . e($r['user_id']) . '">View profile</a></article>', $rows)) . '</div>' : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('users', 20) . '</span><h2>No active freelancers yet</h2><p>Freelancer profiles appear here once accounts are active.</p></div>';
        layout('Freelancer directory', $cards, ['lede' => 'AI specialists with their recorded delivery and review history.']);
        exit;
    }

    if (preg_match('#^/freelancers/([1-9][0-9]*)$#', $path, $match) && $method === 'GET') {
        $freelancerId = (int) $match[1];
        $stmt = app_db()->prepare("SELECT u.display_name,fp.*,v.completed,v.review_count,v.average_rating,(SELECT COUNT(*) FROM gigs g WHERE g.freelancer_id=u.id AND g.status='PUBLISHED') published_gigs FROM users u JOIN freelancer_profiles fp ON fp.user_id=u.id LEFT JOIN v_freelancer_project_summary v ON v.user_id=u.id WHERE u.id=? AND u.role='FREELANCER' AND u.status='ACTIVE'");
        $stmt->execute([$freelancerId]);
        $profile = $stmt->fetch();
        if (!$profile) { http_response_code(404); layout('Freelancer not found', alert_message('This freelancer profile is not available.')); exit; }
        $skills = app_db()->prepare('SELECT s.name,fs.proficiency FROM freelancer_skills fs JOIN ai_skills s ON s.id=fs.skill_id WHERE fs.freelancer_id=? AND s.is_active=1 ORDER BY s.name');
        $skills->execute([$freelancerId]);
        $services = app_db()->prepare('SELECT s.name FROM freelancer_services fs JOIN ai_services s ON s.id=fs.service_id WHERE fs.freelancer_id=? AND s.is_active=1 ORDER BY s.name');
        $services->execute([$freelancerId]);
        $portfolio = app_db()->prepare('SELECT p.*,s.name service_name FROM freelancer_portfolio_items p LEFT JOIN ai_services s ON s.id=p.service_id WHERE p.freelancer_id=? ORDER BY p.created_at DESC');
        $portfolio->execute([$freelancerId]);
        $gigs = app_db()->prepare("SELECT id,title,starting_price,delivery_days FROM gigs WHERE freelancer_id=? AND status='PUBLISHED' ORDER BY updated_at DESC LIMIT 6");
        $gigs->execute([$freelancerId]);
        $rating = $profile['average_rating'] === null ? 'Not rated' : e(number_format((float) $profile['average_rating'], 2) . ' / 5');
        $skillList = $skills->fetchAll();
        $serviceList = $services->fetchAll();
        $portfolioRows = $portfolio->fetchAll();
        $gigRows = $gigs->fetchAll();
        $skillHtml = $skillList ? '<div class="talent-skills">' . implode('', array_map(fn($s) => '<span class="tag">' . e($s['name']) . ' &middot; ' . e($s['proficiency']) . '</span>', $skillList)) . '</div>' : '<p class="muted">No skills listed yet.</p>';
        $serviceHtml = $serviceList ? '<div class="cluster mt-3">' . implode('', array_map(fn($s) => '<span class="tag">' . e($s['name']) . '</span>', $serviceList)) . '</div>' : '<p class="muted mt-3">No services listed yet.</p>';
        $portfolioHtml = $portfolioRows ? '<div class="grid">' . implode('', array_map(fn($p) => '<article class="card"><h3>' . e($p['title']) . '</h3><p>' . e($p['description']) . '</p>' . ($p['project_url'] ? '<a class="link-arrow" href="' . e($p['project_url']) . '" rel="noopener">View project ' . aifl_icon('arrow', 14) . '</a>' : '') . '</article>', $portfolioRows)) . '</div>' : '<p class="muted">No portfolio items added yet.</p>';
        $gigHtml = $gigRows ? '<div class="grid">' . implode('', array_map(fn($g) => '<article class="card"><h3><a href="/gigs/' . e($g['id']) . '">' . e($g['title']) . '</a></h3><p class="gig-meta"><strong>$' . e($g['starting_price']) . '</strong><span>from</span><span>' . e($g['delivery_days']) . ' days delivery</span></p></article>', $gigRows)) . '</div>' : '<p class="muted">No published gigs yet.</p>';
        $content = '<div class="profile-layout"><section class="stack">'
            . '<section class="panel"><div class="talent-head"><span class="avatar avatar--lg">' . e(aifl_initials((string) $profile['display_name'])) . '</span><div><h2>' . e($profile['display_name']) . '</h2><p>' . e($profile['headline'] ?: 'AI freelancer') . '</p></div><span class="badge" style="margin-left:auto">' . e($profile['availability']) . '</span></div>'
            . '<p class="talent-bio mt-3">' . nl2br(e($profile['bio'] ?: 'This freelancer has not added an overview yet.')) . '</p>'
            . '<div class="talent-stats"><div><strong>' . e($profile['timezone']) . '</strong><small>Timezone</small></div><div><strong>' . e($profile['experience_level']) . '</strong><small>Experience</small></div><div><strong>' . ($profile['hourly_rate'] ? '$' . e($profile['hourly_rate']) . '/hr' : '—') . '</strong><small>Hourly rate</small></div></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Skills and services</h2><p class="panel-lede">Declared expertise from the freelancer profile.</p></div></div>' . $skillHtml . $serviceHtml . '</section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Portfolio</h2><p class="panel-lede">Selected work samples.</p></div></div>' . $portfolioHtml . '</section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Published services</h2><p class="panel-lede">Packaged work available to order.</p></div></div>' . $gigHtml . '</section>'
            . '</section><aside class="profile-sidebar"><h2>At a glance</h2><div class="profile-stat-grid"><div><strong>' . $rating . '</strong><small>Client rating</small></div><div><strong>' . e($profile['review_count'] ?? 0) . '</strong><small>Reviews</small></div><div><strong>' . e(($profile['completed'] ?? 0)) . '</strong><small>Projects done</small></div></div><p class="muted">' . e($profile['published_gigs']) . ' published gigs</p>' . ($user['role'] === 'CLIENT' ? '<div class="mt-3">' . message_contact_button($freelancerId, 'Message freelancer') . '</div>' : '') . '<a class="btn btn-primary btn-block" href="/gigs">Explore services</a></aside></div>';
        layout($profile['display_name'] . ' · Freelancer profile', $content, ['lede' => 'Professional profile, recorded ratings and published services.']);
        exit;
    }

    if ($path === '/gigs' && $method === 'GET') {
        $keyword = trim((string) ($_GET['q'] ?? ''));
        $sql = "SELECT g.id,g.title,g.slug,g.description,g.delivery_days,g.starting_price,g.updated_at,s.name service_name,u.display_name freelancer_name,COALESCE(AVG(r.rating),0) rating FROM gigs g JOIN ai_services s ON s.id=g.service_id JOIN users u ON u.id=g.freelancer_id LEFT JOIN proposals p ON p.freelancer_id=g.freelancer_id LEFT JOIN assignments a ON a.accepted_proposal_id=p.id AND a.project_id=p.project_id LEFT JOIN reviews r ON r.assignment_project_id=a.project_id AND r.direction='CLIENT_TO_FREELANCER' WHERE g.status='PUBLISHED'";
        $params = [];
        if ($keyword !== '') {
            $sql .= ' AND (g.title LIKE ? OR g.description LIKE ? OR s.name LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' GROUP BY g.id,g.title,g.slug,g.description,g.delivery_days,g.starting_price,g.updated_at,s.name,u.display_name ORDER BY g.updated_at DESC,g.id DESC LIMIT 30';
        $stmt = app_db()->prepare($sql);
        $stmt->execute($params);
        $gigs = $stmt->fetchAll();
        $cards = $gigs ? '<div class="grid">' . implode('', array_map(function ($g) {
            $rating = (float) $g['rating'];
            return '<article class="card gig-card">' . aifl_gig_art((string) $g['service_name']) . '<div class="gig-body"><h2><a href="/gigs/' . e($g['id']) . '">' . e($g['title']) . '</a></h2><p>' . e(mb_strimwidth($g['description'], 0, 130, '…')) . '</p><div class="gig-meta"><strong>$' . e($g['starting_price']) . '</strong><span>from</span><span>&middot;</span><span>' . e($g['delivery_days']) . ' days</span></div><div class="gig-author"><span class="avatar">' . e(aifl_initials((string) $g['freelancer_name'])) . '</span><span>' . e($g['freelancer_name']) . '<br><small>' . ($rating > 0 ? e(number_format($rating, 1)) . ' rating' : 'No ratings yet') . '</small></span></div><a class="btn btn-ghost btn-sm" href="/gigs/' . e($g['id']) . '">View gig</a></div></article>';
        }, $gigs)) . '</div>' : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('search', 20) . '</span><h2>No published gigs match your search</h2><p>Try a different keyword or browse the full marketplace.</p><a class="btn btn-ghost" href="/gigs">Clear search</a></div>';
        $search = '<form class="filter-bar" method="get" action="/gigs"><div class="search-bar">' . aifl_icon('search', 16) . '<input name="q" value="' . e($keyword) . '" placeholder="Search services, outcomes or skills" aria-label="Search gigs"><button class="btn btn-ghost btn-sm" type="submit">Search</button></div>' . ($user['role'] === 'FREELANCER' ? '<a class="btn btn-primary btn-sm" href="/gigs/new">Create a gig</a><a class="btn btn-ghost btn-sm" href="/my/gigs">My gigs</a>' : '') . '</form>';
        layout('Explore AI gigs', $search . $cards, ['lede' => 'Packaged AI services with clear pricing and delivery.']);
        exit;
    }

    if ($path === '/my/gigs' && $method === 'GET' && $user['role'] === 'FREELANCER') {
        $stmt = app_db()->prepare('SELECT g.*,s.name service_name,(SELECT COUNT(*) FROM gig_orders o WHERE o.gig_id=g.id) order_count FROM gigs g JOIN ai_services s ON s.id=g.service_id WHERE g.freelancer_id=? ORDER BY g.updated_at DESC');
        $stmt->execute([$user['id']]);
        $rows = $stmt->fetchAll();
        $content = '<div class="filter-bar"><p class="muted">' . e(count($rows)) . ' gig' . (count($rows) === 1 ? '' : 's') . '</p><div class="cluster"><a class="btn btn-primary btn-sm" href="/gigs/new">Create new gig</a><a class="btn btn-ghost btn-sm" href="/gigs">View marketplace</a></div></div>'
            . ($rows ? '<section class="panel"><div class="panel-head"><div><h2>Your services</h2><p class="panel-lede">Edit, publish, pause or archive each gig. Gigs with orders are archived, never deleted.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Gig</th><th scope="col">Status</th><th scope="col">Price</th><th scope="col">Orders</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(function ($g) {
                $gigId = (int) $g['id'];
                $statusForm = fn(string $to, string $label, ?string $confirm = null) => '<form method="post" action="/gigs/' . $gigId . '/status" class="inline"' . ($confirm !== null ? ' data-confirm="' . e($confirm) . '"' : '') . '><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="status" value="' . $to . '"><button class="btn btn-ghost btn-sm">' . $label . '</button></form>';
                $actions = [];
                if ($g['status'] !== 'ARCHIVED') { $actions[] = '<a class="btn btn-ghost btn-sm" href="/gigs/' . $gigId . '/edit">Edit</a>'; }
                if ($g['status'] === 'PUBLISHED') { $actions[] = $statusForm('PAUSED', 'Unpublish'); }
                elseif ($g['status'] === 'PAUSED') { $actions[] = $statusForm('PUBLISHED', 'Republish'); }
                elseif ($g['status'] === 'DRAFT') { $actions[] = $statusForm('PUBLISHED', 'Publish'); }
                if ($g['status'] !== 'ARCHIVED') { $actions[] = $statusForm('ARCHIVED', 'Archive', 'Archive this gig? It leaves the marketplace permanently; existing orders are kept.'); }
                if ($g['status'] === 'DRAFT' && (int) $g['order_count'] === 0) {
                    $actions[] = '<form method="post" action="/gigs/' . $gigId . '/delete" class="inline" data-confirm="Delete this draft gig permanently? This cannot be undone."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Delete</button></form>';
                }
                $note = $g['status'] === 'ARCHIVED' ? '<small class="muted">Archived gigs are read-only.</small>' : '';
                return '<tr><td><a href="/gigs/' . $gigId . '">' . e($g['title']) . '</a><br><small class="muted">' . e($g['service_name']) . '</small></td><td><span class="badge">' . e($g['status']) . '</span></td><td class="num">$' . e($g['starting_price']) . '</td><td class="num">' . e($g['order_count']) . '</td><td><div class="cluster">' . implode('', $actions) . $note . '</div></td></tr>';
            }, $rows)) . '</tbody></table></div></section>' : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('sparkles', 20) . '</span><h2>No gigs yet</h2><p>Package a service with a price and delivery time to appear in the marketplace.</p><a class="btn btn-primary" href="/gigs/new">Create a gig</a></div>');
        layout('Manage my gigs', $content, ['lede' => 'Your packaged services and their order volume.']);
        exit;
    }

    if ($path === '/gigs/new' && $method === 'GET' && $user['role'] === 'FREELANCER') {
        $services = app_db()->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
        $serviceOptions = implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '">' . e($s['name']) . '</option>', $services));
        $form = '<form method="post" action="/gigs" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Overview</p><h2>Describe the service</h2><p class="panel-lede">Lead with the outcome the client receives.</p></div></div>'
            . '<label for="gig-title">Gig title<input id="gig-title" name="title" maxlength="120" placeholder="I will build…" required></label>'
            . '<label for="gig-service">Service<select id="gig-service" name="service_id" required>' . $serviceOptions . '</select></label>'
            . '<label for="gig-description">Description<textarea id="gig-description" name="description" rows="7" maxlength="4000" minlength="50" placeholder="Explain the outcome, process and what the client receives." required></textarea></label>'
            . '</section>'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Pricing</p><h2>Starting price and basic package</h2><p class="panel-lede">The basic package is created with the draft.</p></div></div><div class="grid">'
            . '<label for="gig-price">Starting price (USD)<input id="gig-price" type="number" step="0.01" min="1" name="starting_price" required></label>'
            . '<label for="gig-days">Delivery days<input id="gig-days" type="number" min="1" max="365" name="delivery_days" value="7" required></label>'
            . '<label for="gig-basic-price">Basic package price<input id="gig-basic-price" type="number" step="0.01" min="1" name="basic_price" required></label>'
            . '<label for="gig-basic-days">Basic package days<input id="gig-basic-days" type="number" min="1" max="365" name="basic_days" value="7" required></label></div>'
            . '<label for="gig-basic-description">Basic package description<textarea id="gig-basic-description" name="basic_description" rows="4" maxlength="1000" required></textarea></label>'
            . '</section>'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Review</p><h2>Save the draft</h2><p class="panel-lede">The gig is created as a draft. Publish it from your gig list when it is ready.</p></div></div><div class="cluster"><button class="btn btn-primary" type="submit">Create draft gig</button><a class="btn btn-ghost" href="/my/gigs">Cancel</a></div></section>'
            . '</form>';
        layout('Create a new gig', $form, ['lede' => 'Define the outcome, price and delivery for a packaged service.']);
        exit;
    }

    if ($path === '/gigs' && $method === 'POST' && $user['role'] === 'FREELANCER') {
        verify_csrf();
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['starting_price'] ?? 0);
        $days = (int) ($_POST['delivery_days'] ?? 0);
        if ($title === '' || mb_strlen($description) < 50 || $price <= 0 || $days < 1 || $days > 365) { http_response_code(422); exit('Complete the gig details with a valid description, price and delivery time.'); }
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) . '-' . bin2hex(random_bytes(3));
        $db = app_db();
        $db->beginTransaction();
        $db->prepare('INSERT INTO gigs(freelancer_id,service_id,title,slug,description,delivery_days,starting_price) VALUES(?,?,?,?,?,?,?)')->execute([$user['id'], (int) $_POST['service_id'], $title, $slug, $description, $days, number_format($price, 2, '.', '')]);
        $gigId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO gig_packages(gig_id,package_code,name,description,price,delivery_days,revisions,sort_order) VALUES(?,?,?,?,?,?,?,1)')->execute([$gigId, 'BASIC', 'Basic', trim((string) ($_POST['basic_description'] ?? '')), number_format((float) ($_POST['basic_price'] ?? 0), 2, '.', ''), max(1, (int) ($_POST['basic_days'] ?? $days)), 1]);
        $db->commit();
        redirect('/gigs/' . $gigId);
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)/edit$#', $path, $match) && $method === 'GET' && $user['role'] === 'FREELANCER') {
        $gigId = (int) $match[1];
        $stmt = app_db()->prepare('SELECT * FROM gigs WHERE id=? AND freelancer_id=?');
        $stmt->execute([$gigId, $user['id']]);
        $gig = $stmt->fetch();
        if (!$gig) { http_response_code(403); layout('Not allowed', alert_message('You can only edit your own gigs.')); exit; }
        if ($gig['status'] === 'ARCHIVED') { http_response_code(422); layout('Gig archived', alert_message('Archived gigs can no longer be edited.') . '<p><a href="/my/gigs">Back to my gigs</a></p>'); exit; }
        $services = app_db()->query('SELECT id,name FROM ai_services WHERE is_active=1 ORDER BY name')->fetchAll();
        $serviceOptions = implode('', array_map(fn($s) => '<option value="' . e($s['id']) . '"' . ((int) $s['id'] === (int) $gig['service_id'] ? ' selected' : '') . '>' . e($s['name']) . '</option>', $services));
        $packages = app_db()->prepare('SELECT * FROM gig_packages WHERE gig_id=? ORDER BY sort_order');
        $packages->execute([$gigId]);
        $packagePanels = implode('', array_map(fn($p) => '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Package</p><h2>' . e($p['package_code']) . ' package</h2><p class="panel-lede">Existing orders keep their originally agreed price and delivery terms.</p></div></div><div class="grid">'
            . '<label for="pkg-name-' . e($p['id']) . '">Package name<input id="pkg-name-' . e($p['id']) . '" name="pkg[' . e($p['id']) . '][name]" maxlength="80" value="' . e($p['name']) . '" required></label>'
            . '<label for="pkg-price-' . e($p['id']) . '">Price (USD)<input id="pkg-price-' . e($p['id']) . '" type="number" step="0.01" min="1" name="pkg[' . e($p['id']) . '][price]" value="' . e($p['price']) . '" required></label>'
            . '<label for="pkg-days-' . e($p['id']) . '">Delivery days<input id="pkg-days-' . e($p['id']) . '" type="number" min="1" max="365" name="pkg[' . e($p['id']) . '][delivery_days]" value="' . e($p['delivery_days']) . '" required></label>'
            . '<label for="pkg-revisions-' . e($p['id']) . '">Revisions<input id="pkg-revisions-' . e($p['id']) . '" type="number" min="0" max="99" name="pkg[' . e($p['id']) . '][revisions]" value="' . e($p['revisions']) . '" required></label></div>'
            . '<label for="pkg-description-' . e($p['id']) . '">Package description<textarea id="pkg-description-' . e($p['id']) . '" name="pkg[' . e($p['id']) . '][description]" rows="3" maxlength="1000" required>' . e($p['description']) . '</textarea></label></section>', $packages->fetchAll()));
        $form = '<form method="post" action="/gigs/' . $gigId . '/edit" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Overview</p><h2>Describe the service</h2><p class="panel-lede">Lead with the outcome the client receives.</p></div><span class="badge">' . e($gig['status']) . '</span></div>'
            . '<label for="gig-title">Gig title<input id="gig-title" name="title" maxlength="120" value="' . e($gig['title']) . '" required></label>'
            . '<label for="gig-service">Service<select id="gig-service" name="service_id" required>' . $serviceOptions . '</select></label>'
            . '<label for="gig-description">Description<textarea id="gig-description" name="description" rows="7" maxlength="4000" minlength="50" required>' . e($gig['description']) . '</textarea></label>'
            . '<div class="grid"><label for="gig-price">Starting price (USD)<input id="gig-price" type="number" step="0.01" min="1" name="starting_price" value="' . e($gig['starting_price']) . '" required></label>'
            . '<label for="gig-days">Delivery days<input id="gig-days" type="number" min="1" max="365" name="delivery_days" value="' . e($gig['delivery_days']) . '" required></label></div></section>'
            . $packagePanels
            . '<section class="panel"><div class="panel-head"><div><p class="eyebrow">Review</p><h2>Save changes</h2><p class="panel-lede">Published gigs stay visible with the updated details.</p></div></div><div class="cluster"><button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-ghost" href="/gigs/' . $gigId . '">Cancel</a></div></section>'
            . '</form>';
        layout('Edit gig', $form, ['lede' => 'Update the service details and package terms.']);
        exit;
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)/edit$#', $path, $match) && $method === 'POST' && $user['role'] === 'FREELANCER') {
        verify_csrf();
        $gigId = (int) $match[1];
        $db = app_db();
        $stmt = $db->prepare('SELECT status FROM gigs WHERE id=? AND freelancer_id=?');
        $stmt->execute([$gigId, $user['id']]);
        $status = $stmt->fetchColumn();
        if ($status === false) { http_response_code(403); exit('Forbidden'); }
        if ($status === 'ARCHIVED') { http_response_code(422); exit('Archived gigs can no longer be edited.'); }
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = (float) ($_POST['starting_price'] ?? 0);
        $days = (int) ($_POST['delivery_days'] ?? 0);
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        if ($title === '' || mb_strlen($title) > 120 || mb_strlen($description) < 50 || $price <= 0 || $days < 1 || $days > 365) { http_response_code(422); exit('Complete the gig details with a valid description, price and delivery time.'); }
        $svc = $db->prepare('SELECT id FROM ai_services WHERE id=? AND is_active=1');
        $svc->execute([$serviceId]);
        if (!$svc->fetch()) { http_response_code(422); exit('Choose an active service category.'); }
        $pkgStmt = $db->prepare('SELECT id FROM gig_packages WHERE gig_id=? ORDER BY sort_order');
        $pkgStmt->execute([$gigId]);
        $pkgInput = (array) ($_POST['pkg'] ?? []);
        $updates = [];
        foreach ($pkgStmt->fetchAll() as $p) {
            $in = (array) ($pkgInput[$p['id']] ?? []);
            $name = trim((string) ($in['name'] ?? ''));
            $desc = trim((string) ($in['description'] ?? ''));
            $pPrice = (float) ($in['price'] ?? 0);
            $pDays = (int) ($in['delivery_days'] ?? 0);
            $rev = (int) ($in['revisions'] ?? -1);
            if ($name === '' || mb_strlen($name) > 80 || $desc === '' || mb_strlen($desc) > 1000 || $pPrice <= 0 || $pDays < 1 || $pDays > 365 || $rev < 0 || $rev > 99) { http_response_code(422); exit('Complete every package with a valid name, description, price, delivery time and revisions.'); }
            $updates[] = [$name, $desc, number_format($pPrice, 2, '.', ''), $pDays, $rev, $p['id']];
        }
        $db->beginTransaction();
        $db->prepare('UPDATE gigs SET title=?,service_id=?,description=?,starting_price=?,delivery_days=? WHERE id=? AND freelancer_id=?')->execute([$title, $serviceId, $description, number_format($price, 2, '.', ''), $days, $gigId, $user['id']]);
        $pkgUpdate = $db->prepare('UPDATE gig_packages SET name=?,description=?,price=?,delivery_days=?,revisions=? WHERE id=? AND gig_id=' . $gigId);
        foreach ($updates as $u) { $pkgUpdate->execute($u); }
        $db->commit();
        redirect('/gigs/' . $gigId);
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)/delete$#', $path, $match) && $method === 'POST' && $user['role'] === 'FREELANCER') {
        verify_csrf();
        $gigId = (int) $match[1];
        $db = app_db();
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT status,(SELECT COUNT(*) FROM gig_orders o WHERE o.gig_id=gigs.id) order_count FROM gigs WHERE id=? AND freelancer_id=? FOR UPDATE');
        $stmt->execute([$gigId, $user['id']]);
        $gig = $stmt->fetch();
        if (!$gig) { $db->rollBack(); http_response_code(403); exit('Forbidden'); }
        if ($gig['status'] !== 'DRAFT' || (int) $gig['order_count'] > 0) { $db->rollBack(); http_response_code(422); exit('Only draft gigs without orders can be deleted. Pause or archive this gig instead.'); }
        $db->prepare('DELETE FROM gig_packages WHERE gig_id=?')->execute([$gigId]);
        $db->prepare('DELETE FROM gigs WHERE id=? AND freelancer_id=?')->execute([$gigId, $user['id']]);
        $db->commit();
        redirect('/my/gigs');
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)$#', $path, $match) && $method === 'GET') {
        $gigId = (int) $match[1];
        $stmt = app_db()->prepare('SELECT g.*,s.name service_name,u.display_name freelancer_name FROM gigs g JOIN ai_services s ON s.id=g.service_id JOIN users u ON u.id=g.freelancer_id WHERE g.id=?');
        $stmt->execute([$gigId]);
        $gig = $stmt->fetch();
        if (!$gig || ($gig['status'] !== 'PUBLISHED' && (int) $gig['freelancer_id'] !== (int) $user['id'])) { http_response_code(404); layout('Gig not found', alert_message('This gig is not available.')); exit; }
        $packages = app_db()->prepare('SELECT * FROM gig_packages WHERE gig_id=? ORDER BY sort_order');
        $packages->execute([$gigId]);
        $packageRows = $packages->fetchAll();
        $packageCards = implode('', array_map(fn($p) => '<article class="package-card"><div class="project-top"><span class="badge">' . e($p['package_code']) . '</span><span class="muted">' . e($p['delivery_days']) . ' days &middot; ' . e($p['revisions']) . ' revision' . ((int) $p['revisions'] === 1 ? '' : 's') . '</span></div><h3>' . e($p['name']) . '</h3><div class="metric">$' . e($p['price']) . '</div><p>' . e($p['description']) . '</p>' . ($user['role'] === 'CLIENT' && (int) $gig['freelancer_id'] !== (int) $user['id'] ? '<form method="post" action="/gigs/' . $gigId . '/order"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="package_id" value="' . e($p['id']) . '"><label for="requirements-' . e($p['id']) . '">Requirements<textarea id="requirements-' . e($p['id']) . '" name="requirements" minlength="20" maxlength="2000" required placeholder="Tell the freelancer what you need."></textarea></label><button class="btn btn-primary btn-block">Order package</button></form>' : '') . '</article>', $packageRows));
        $ownerActions = '';
        if ((int) $gig['freelancer_id'] === (int) $user['id']) {
            $orderCountStmt = app_db()->prepare('SELECT COUNT(*) FROM gig_orders WHERE gig_id=?');
            $orderCountStmt->execute([$gigId]);
            $orderCount = (int) $orderCountStmt->fetchColumn();
            $parts = ['<a class="btn btn-ghost btn-sm" href="/my/gigs">Back to my gigs</a>'];
            if ($gig['status'] !== 'ARCHIVED') {
                $parts[] = '<a class="btn btn-ghost btn-sm" href="/gigs/' . $gigId . '/edit">Edit gig</a>';
                $toggle = $gig['status'] === 'PUBLISHED' ? ['PAUSED', 'Unpublish gig'] : ($gig['status'] === 'PAUSED' ? ['PUBLISHED', 'Republish gig'] : ['PUBLISHED', 'Publish gig']);
                $parts[] = '<form method="post" action="/gigs/' . $gigId . '/status"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="status" value="' . $toggle[0] . '"><button class="btn btn-ghost btn-sm">' . $toggle[1] . '</button></form>';
                $parts[] = '<form method="post" action="/gigs/' . $gigId . '/status" data-confirm="Archive this gig? It leaves the marketplace permanently; existing orders are kept."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="status" value="ARCHIVED"><button class="btn btn-ghost btn-sm">Archive gig</button></form>';
                if ($gig['status'] === 'DRAFT' && $orderCount === 0) {
                    $parts[] = '<form method="post" action="/gigs/' . $gigId . '/delete" data-confirm="Delete this draft gig permanently? This cannot be undone."><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm">Delete draft</button></form>';
                }
            } else {
                $parts[] = '<span class="muted">Archived gigs are read-only. Existing orders are unaffected.</span>';
            }
            $ownerActions = '<div class="actions">' . implode('', $parts) . '</div>';
        }
        $contactAction = $user['role'] === 'CLIENT' && (int) $gig['freelancer_id'] !== (int) $user['id'] ? '<div class="actions">' . message_contact_button((int) $gig['freelancer_id'], 'Message freelancer') . '</div>' : '';
        $header = '<section class="panel gig-detail-head">' . aifl_gig_art((string) $gig['service_name']) . '<div class="gig-detail-body"><p class="talent-bio">' . nl2br(e($gig['description'])) . '</p><div class="talent-stats"><div><strong>' . e($gig['freelancer_name']) . '</strong><small>Freelancer</small></div><div><strong>' . e($gig['delivery_days']) . ' days</strong><small>Delivery</small></div><div><strong>$' . e($gig['starting_price']) . '</strong><small>Starting at</small></div></div>' . $ownerActions . $contactAction . '</div></section>';
        layout($gig['title'], $header . '<div class="section-heading mt-4"><h2>Choose a package</h2><p class="muted">Package price and delivery terms are recorded with the order.</p></div><div class="grid">' . $packageCards . '</div>', ['lede' => 'Packaged AI service by ' . $gig['freelancer_name'] . '.']);
        exit;
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)/status$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $gigId = (int) $match[1];
        $status = (string) ($_POST['status'] ?? '');
        $stmt = app_db()->prepare('SELECT status FROM gigs WHERE id=? AND freelancer_id=?');
        $stmt->execute([$gigId, $user['id']]);
        $current = $stmt->fetchColumn();
        if ($current === false) { http_response_code(403); exit('Forbidden'); }
        $allowed = ['DRAFT' => ['PUBLISHED', 'ARCHIVED'], 'PUBLISHED' => ['PAUSED', 'ARCHIVED'], 'PAUSED' => ['PUBLISHED', 'ARCHIVED'], 'ARCHIVED' => []];
        if (!in_array($status, $allowed[$current] ?? [], true)) { http_response_code(422); exit('A gig cannot move from ' . $current . ' to ' . ($status !== '' ? $status : 'that status') . '.'); }
        app_db()->prepare('UPDATE gigs SET status=? WHERE id=? AND freelancer_id=?')->execute([$status, $gigId, $user['id']]);
        redirect('/gigs/' . $gigId);
    }

    if (preg_match('#^/gigs/([1-9][0-9]*)/order$#', $path, $match) && $method === 'POST' && $user['role'] === 'CLIENT') {
        verify_csrf();
        $gigId = (int) $match[1];
        $stmt = app_db()->prepare("SELECT g.freelancer_id,g.status,p.id package_id,p.price,p.delivery_days FROM gigs g JOIN gig_packages p ON p.gig_id=g.id WHERE g.id=? AND p.id=? AND g.status='PUBLISHED'");
        $stmt->execute([$gigId, (int) $_POST['package_id']]);
        $package = $stmt->fetch();
        $requirements = trim((string) ($_POST['requirements'] ?? ''));
        if (!$package || mb_strlen($requirements) < 20) { http_response_code(422); exit('Select a valid package and provide clear requirements.'); }
        app_db()->prepare('INSERT INTO gig_orders(gig_id,package_id,client_id,freelancer_id,requirements,agreed_price,delivery_days) VALUES(?,?,?,?,?,?,?)')->execute([$gigId, $package['package_id'], $user['id'], $package['freelancer_id'], $requirements, $package['price'], $package['delivery_days']]);
        redirect('/my/orders');
    }

    if ($path === '/my/orders' && $method === 'GET') {
        $column = $user['role'] === 'FREELANCER' ? 'o.freelancer_id' : 'o.client_id';
        $q = trim((string) ($_GET['q'] ?? ''));
        $statusFilter = (string) ($_GET['status'] ?? '');
        $orderStatuses = ['PENDING', 'IN_PROGRESS', 'DELIVERED', 'REVISION_REQUESTED', 'COMPLETED', 'CANCELLED'];
        if (!in_array($statusFilter, $orderStatuses, true)) { $statusFilter = ''; }
        $where = $column . '=?';
        $params = [$user['id']];
        if ($q !== '') { $where .= ' AND g.title LIKE ?'; $params[] = '%' . $q . '%'; }
        if ($statusFilter !== '') { $where .= ' AND o.status=?'; $params[] = $statusFilter; }
        $stmt = app_db()->prepare("SELECT o.id,o.status,o.agreed_price,o.created_at,g.title,u.display_name other_party FROM gig_orders o JOIN gigs g ON g.id=o.gig_id JOIN users u ON u.id=" . ($user['role'] === 'FREELANCER' ? 'o.client_id' : 'o.freelancer_id') . " WHERE {$where} ORDER BY o.created_at DESC");
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        $statusOptions = '<option value="">All statuses</option>' . implode('', array_map(fn($s) => '<option value="' . $s . '"' . ($s === $statusFilter ? ' selected' : '') . '>' . ucwords(strtolower(str_replace('_', ' ', $s))) . '</option>', $orderStatuses));
        $filterBar = '<form method="get" action="/my/orders" class="filter-bar"><p class="muted">' . e(count($orders)) . ' order' . (count($orders) === 1 ? '' : 's') . '</p><div class="search-bar"><input name="q" value="' . e($q) . '" maxlength="120" placeholder="Search by gig title" aria-label="Search orders"><label class="sr-only" for="order-status-filter">Status</label><select id="order-status-filter" name="status">' . $statusOptions . '</select><button class="btn btn-ghost btn-sm" type="submit">Filter</button>' . ($q !== '' || $statusFilter !== '' ? '<a class="btn btn-ghost btn-sm" href="/my/orders">Reset</a>' : '') . '</div><a class="btn btn-primary btn-sm" href="' . ($user['role'] === 'FREELANCER' ? '/my/gigs' : '/gigs') . '">' . ($user['role'] === 'FREELANCER' ? 'My gigs' : 'Explore services') . '</a></form>';
        $content = $filterBar . ($orders
            ? '<section class="panel"><div class="panel-head"><div><h2>Order queue</h2><p class="panel-lede">' . ($user['role'] === 'FREELANCER' ? 'Client orders for your published gigs.' : 'Your purchases from freelancer gigs.') . '</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Gig</th><th scope="col">' . ($user['role'] === 'FREELANCER' ? 'Client' : 'Freelancer') . '</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(fn($o) => '<tr><td><a href="/orders/' . e($o['id']) . '">' . e($o['title']) . '</a><br><small class="muted">' . e(date('j M Y', strtotime((string) $o['created_at']))) . '</small></td><td>' . e($o['other_party']) . '</td><td class="num">$' . e($o['agreed_price']) . '</td><td><span class="badge">' . e($o['status']) . '</span></td><td><a class="btn btn-ghost btn-sm" href="/orders/' . e($o['id']) . '">Open</a></td></tr>', $orders)) . '</tbody></table></div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('briefcase', 20) . '</span><h2>' . ($q !== '' || $statusFilter !== '' ? 'No matching orders' : 'No orders yet') . '</h2><p>' . ($q !== '' || $statusFilter !== '' ? 'Adjust the search or status filter to see more orders.' : ($user['role'] === 'FREELANCER' ? 'Orders appear when a client purchases one of your gig packages.' : 'Explore the gig marketplace to purchase a packaged service.')) . '</p><a class="btn btn-primary" href="' . ($q !== '' || $statusFilter !== '' ? '/my/orders' : '/gigs') . '">' . ($q !== '' || $statusFilter !== '' ? 'Clear filters' : 'Explore services') . '</a></div>');
        layout('My orders', $content, ['lede' => 'Packaged service orders with their delivery status.']);
        exit;
    }

    if (preg_match('#^/orders/([1-9][0-9]*)$#', $path, $match) && $method === 'GET') {
        $orderStmt = app_db()->prepare('SELECT o.*,g.title,g.description,g.freelancer_id,cu.display_name client_name,fu.display_name freelancer_name,p.name package_name FROM gig_orders o JOIN gigs g ON g.id=o.gig_id JOIN users cu ON cu.id=o.client_id JOIN users fu ON fu.id=o.freelancer_id JOIN gig_packages p ON p.id=o.package_id WHERE o.id=?');
        $orderStmt->execute([(int) $match[1]]);
        $order = $orderStmt->fetch();
        if (!$order || !in_array((int) $user['id'], [(int) $order['client_id'], (int) $order['freelancer_id']], true)) { http_response_code(404); layout('Order not found', alert_message('This order is not available.')); exit; }
        $controls = '';
        if ((int) $user['id'] === (int) $order['freelancer_id']) {
            if ($order['status'] === 'PENDING') $controls .= '<form method="post" action="/orders/' . e($order['id']) . '/action"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="start"><button class="btn btn-primary" type="submit">Accept and start</button></form>';
            if (in_array($order['status'], ['IN_PROGRESS','REVISION_REQUESTED'], true)) $controls .= '<form method="post" action="/orders/' . e($order['id']) . '/action" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="deliver"><label for="order-delivery-note">Delivery note<textarea id="order-delivery-note" name="delivery_note" minlength="20" maxlength="4000" required></textarea></label><button class="btn btn-primary" type="submit">Submit delivery</button></form>';
        }
        if ((int) $user['id'] === (int) $order['client_id'] && $order['status'] === 'DELIVERED') $controls .= '<div class="actions"><form method="post" action="/orders/' . e($order['id']) . '/action"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="complete"><button class="btn btn-primary" type="submit">Accept delivery</button></form></div><form method="post" action="/orders/' . e($order['id']) . '/action" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="revision"><label for="order-revision-reason">Revision request<textarea id="order-revision-reason" name="revision_reason" minlength="20" maxlength="2000" required></textarea></label><button class="btn btn-ghost" type="submit">Request revision</button></form>';
        $meta = '<div class="stat-row"><div><span>Package</span><strong>' . e($order['package_name']) . '</strong></div><div><span>Agreed price</span><strong>$' . e($order['agreed_price']) . '</strong></div><div><span>Delivery</span><strong>' . e($order['delivery_days']) . ' days</strong></div></div>';
        $brief = '<section class="panel mt-4"><div class="panel-head"><div><h2>Client requirements</h2><p class="panel-lede">Submitted when the order was placed.</p></div><span class="badge">' . e($order['status']) . '</span></div><p class="talent-bio">' . nl2br(e($order['requirements'])) . '</p>';
        if ($order['delivery_note']) {
            $brief .= '<div class="profile-section"><h3>Latest delivery</h3><p class="talent-bio">' . nl2br(e($order['delivery_note'])) . '</p></div>';
        }
        if ($order['revision_reason']) {
            $brief .= '<div class="profile-section"><h3>Revision request</h3><p class="talent-bio">' . nl2br(e($order['revision_reason'])) . '</p></div>';
        }
        $brief .= '</section>';
        $controlsPanel = $controls !== '' ? '<section class="panel mt-4"><div class="panel-head"><div><h2>Next actions</h2><p class="panel-lede">Available to your role at this stage of the order.</p></div></div>' . $controls . '</section>' : '';
        $led = app_db()->prepare('SELECT agreed_total,confirmed_total,pending_total,outstanding,available_to_submit,payment_status FROM v_gig_order_payment_summary WHERE gig_order_id=?');
        $led->execute([(int) $order['id']]);
        $ledger = $led->fetch();
        $paymentPanel = '<section class="panel mt-4"><div class="panel-head"><div><h2>Simulated payment ledger</h2><p class="panel-lede">No money is transferred. Confirmed payments are analytical records only.</p></div><span class="badge">' . e($ledger['payment_status']) . '</span></div><div class="ledger"><div class="ledger-item"><span>Agreed</span><strong class="ledger-value">$' . e($ledger['agreed_total']) . '</strong></div><div class="ledger-item"><span>Confirmed</span><strong class="ledger-value">$' . e($ledger['confirmed_total']) . '</strong></div><div class="ledger-item"><span>Pending</span><strong class="ledger-value">$' . e($ledger['pending_total']) . '</strong></div><div class="ledger-item"><span>Available to submit</span><strong class="ledger-value">$' . e($ledger['available_to_submit']) . '</strong></div></div>';
        if ((int) $user['id'] === (int) $order['client_id'] && $order['status'] === 'COMPLETED' && (float) $ledger['available_to_submit'] > 0) {
            $paymentPanel .= '<form method="post" action="/orders/' . e($order['id']) . '/payments" class="stack mt-4"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="reference" value="' . e(sprintf('%08d-%04d-%04d-%04d-%012d', random_int(0, 99999999), random_int(0, 9999), random_int(0, 9999), random_int(0, 9999), random_int(0, 999999999999))) . '"><label for="order-payment-amount">Amount<input id="order-payment-amount" type="number" step="0.01" min="0.01" max="' . e($ledger['available_to_submit']) . '" name="amount" required></label><label for="order-payment-memo">Memo<input id="order-payment-memo" name="memo" maxlength="250"></label><div class="cluster"><button class="btn btn-primary" type="submit">Submit simulated payment</button><span class="muted">Recorded for analysis only.</span></div></form>';
        }
        $paymentPanel .= '</section>';
        $otherId = (int) $order['client_id'] === (int) $user['id'] ? (int) $order['freelancer_id'] : (int) $order['client_id'];
        $contactButton = message_contact_button($otherId, 'Message ' . ($user['role'] === 'CLIENT' ? 'freelancer' : 'client'));
        $contactPanel = $contactButton !== '' ? '<section class="panel mt-4"><div class="panel-head"><div><h2>Contact</h2><p class="panel-lede">Discuss the order privately.</p></div></div>' . $contactButton . '</section>' : '';
        layout('Order #' . $order['id'], $meta . $brief . $controlsPanel . $paymentPanel . $contactPanel, ['lede' => 'Client: ' . $order['client_name'] . ' · Freelancer: ' . $order['freelancer_name']]);
        exit;
    }

    if (preg_match('#^/orders/([1-9][0-9]*)/action$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $action = (string) ($_POST['action'] ?? '');
        $stmt = app_db()->prepare('SELECT * FROM gig_orders WHERE id=?');
        $stmt->execute([(int) $match[1]]);
        $order = $stmt->fetch();
        if (!$order || !in_array((int) $user['id'], [(int) $order['client_id'], (int) $order['freelancer_id']], true)) { http_response_code(403); exit('Forbidden'); }
        $rules = [
            'start' => ['PENDING', 'IN_PROGRESS', 'freelancer_id', ['started_at' => 'UTC_TIMESTAMP(6)']],
            'deliver' => [['IN_PROGRESS', 'REVISION_REQUESTED'], 'DELIVERED', 'freelancer_id', ['delivery_note' => trim((string) ($_POST['delivery_note'] ?? '')), 'delivered_at' => 'UTC_TIMESTAMP(6)']],
            'complete' => ['DELIVERED', 'COMPLETED', 'client_id', ['completed_at' => 'UTC_TIMESTAMP(6)']],
            'revision' => ['DELIVERED', 'REVISION_REQUESTED', 'client_id', ['revision_reason' => trim((string) ($_POST['revision_reason'] ?? ''))]],
        ];
        if (!isset($rules[$action])) { http_response_code(422); exit('Invalid order action'); }
        [$from, $to, $actor, $fields] = $rules[$action];
        $allowed = is_array($from) ? in_array($order['status'], $from, true) : $order['status'] === $from;
        if (!$allowed || (int) $user['id'] !== (int) $order[$actor]) { http_response_code(409); exit('Order action is not allowed'); }
        foreach (['delivery_note','revision_reason'] as $required) if (array_key_exists($required, $fields) && mb_strlen((string) $fields[$required]) < 20) { http_response_code(422); exit('Provide a meaningful note'); }
        $sets = ['status=?'];
        $values = [$to];
        foreach ($fields as $field => $value) { $sets[] = $field . (str_contains($value, 'UTC_TIMESTAMP') ? '=' . $value : '=?'); if (!str_contains($value, 'UTC_TIMESTAMP')) $values[] = $value; }
        $values[] = (int) $match[1];
        app_db()->prepare('UPDATE gig_orders SET ' . implode(',', $sets) . ' WHERE id=?')->execute($values);
        redirect('/orders/' . (int) $match[1]);
    }

    if (preg_match('#^/orders/([1-9][0-9]*)/payments$#', $path, $match) && $method === 'POST') {
        verify_csrf();
        $orderId = (int) $match[1];
        $amount = (float) ($_POST['amount'] ?? 0);
        $memo = trim((string) ($_POST['memo'] ?? '')) ?: null;
        $reference = trim((string) ($_POST['reference'] ?? ''));
        if (!preg_match('/^[0-9a-f-]{36}$/i', $reference)) { http_response_code(422); exit('Invalid payment reference'); }
        $db = app_db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT client_id,status FROM gig_orders WHERE id=? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order || (int) $order['client_id'] !== (int) $user['id'] || $order['status'] !== 'COMPLETED' || $amount <= 0) {
                $db->rollBack();
                http_response_code(403);
                exit('Payment is not allowed');
            }
            $existing = $db->prepare('SELECT assignment_project_id,gig_order_id,amount,memo FROM payments WHERE reference=?');
            $existing->execute([$reference]);
            $replay = $existing->fetch();
            if ($replay) {
                $sameTarget = (int) $replay['gig_order_id'] === $orderId && $replay['assignment_project_id'] === null;
                if (!$sameTarget || (float) $replay['amount'] !== round($amount, 2) || (string) ($replay['memo'] ?? '') !== (string) ($memo ?? '')) {
                    $db->rollBack();
                    http_response_code(409);
                    exit('Payment reference payload conflict');
                }
                $db->commit();
                redirect('/orders/' . $orderId);
            }
            $cap = $db->prepare('SELECT available_to_submit FROM v_gig_order_payment_summary WHERE gig_order_id=?');
            $cap->execute([$orderId]);
            if (round($amount, 2) > (float) $cap->fetchColumn()) {
                $db->rollBack();
                http_response_code(422);
                exit('Payment exceeds the outstanding balance');
            }
            try {
                $db->prepare('INSERT INTO payments(gig_order_id,reference,amount,memo) VALUES(?,?,?,?)')->execute([$orderId, $reference, number_format($amount, 2, '.', ''), $memo]);
            } catch (PDOException $error) {
                if ((int) $error->errorInfo[1] !== 1062) { throw $error; }
                $db->rollBack();
                $winner = $db->prepare('SELECT assignment_project_id,gig_order_id,amount,memo FROM payments WHERE reference=?');
                $winner->execute([$reference]);
                $row = $winner->fetch();
                if ($row && (int) $row['gig_order_id'] === $orderId && $row['assignment_project_id'] === null && (float) $row['amount'] === round($amount, 2) && (string) ($row['memo'] ?? '') === (string) ($memo ?? '')) {
                    redirect('/orders/' . $orderId);
                }
                http_response_code(409);
                exit('Payment reference payload conflict');
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        redirect('/orders/' . $orderId);
    }

    if ($path === '/admin/payments' && $method === 'GET' && $user['role'] === 'ADMIN') {
        $rows = app_db()->query("SELECT pay.id,pay.amount,pay.status,pay.created_at,COALESCE(p.title,g.title) title,u.display_name FROM payments pay LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id LEFT JOIN projects p ON p.id=a.project_id LEFT JOIN gig_orders o ON o.id=pay.gig_order_id LEFT JOIN gigs g ON g.id=o.gig_id JOIN users u ON u.id=COALESCE(p.client_id,o.client_id) ORDER BY pay.created_at DESC LIMIT 50")->fetchAll();
        $content = $rows
            ? '<section class="panel"><div class="panel-head"><div><h2>Payment records</h2><p class="panel-lede">Simulated payments awaiting confirmation or already decided.</p></div><span class="badge">' . e(count($rows)) . '</span></div><div class="table-wrap"><table><thead><tr><th scope="col">Project</th><th scope="col">Client</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . e($r['title']) . '</td><td>' . e($r['display_name']) . '</td><td class="num">$' . e($r['amount']) . '</td><td><span class="badge">' . e($r['status']) . '</span></td><td><div class="cluster">' . ($r['status'] === 'SUBMITTED' ? '<form method="post" action="/admin/payments/' . e($r['id']) . '/confirm" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">Confirm</button></form><form method="post" action="/admin/payments/' . e($r['id']) . '/reject" class="inline"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="reason" value="Rejected during Admin review"><button class="btn btn-ghost btn-sm" type="submit">Reject</button></form>' : '<span class="muted">No action</span>') . '</div></td></tr>', $rows)) . '</tbody></table></div></section>'
            : '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('cash', 20) . '</span><h2>No payment records yet</h2><p>Submitted simulated payments appear here for confirmation.</p></div>';
        layout('Payment operations', $content, ['lede' => 'Simulated payment records with confirmation controls.']);
        exit;
    }

    if (preg_match('#^/admin/payments/([1-9][0-9]*)/(confirm|reject)$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        $paymentId = (int) $match[1];
        $decision = $match[2] === 'confirm' ? 'CONFIRMED' : 'REJECTED';
        $reason = $decision === 'REJECTED' ? trim((string) ($_POST['reason'] ?? '')) : null;
        if ($decision === 'REJECTED' && $reason === '') { http_response_code(422); exit('A rejection reason is required'); }
        $stmt = app_db()->prepare('UPDATE payments SET status=?, decided_by_user_id=?, decided_at=UTC_TIMESTAMP(6), decision_reason=? WHERE id=? AND status=?');
        $stmt->execute([$decision, $user['id'], $reason, $paymentId, 'SUBMITTED']);
        redirect('/admin/payments');
    }

    if ($path === '/admin/accounts' && $method === 'GET' && $user['role'] === 'ADMIN') {
        $rows = app_db()->query("SELECT id,display_name,email,role,status FROM users WHERE role IN ('CLIENT','FREELANCER') ORDER BY id DESC LIMIT 50")->fetchAll();
        $content = '<section class="panel"><div class="panel-head"><div><h2>Accounts</h2><p class="panel-lede">Client and freelancer accounts, newest first.</p></div><span class="badge">' . e(count($rows)) . '</span></div><div class="table-wrap"><table><thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . e($r['display_name']) . '<br><small class="muted">' . e($r['email']) . '</small></td><td><span class="badge">' . e($r['role']) . '</span></td><td><span class="badge">' . e($r['status']) . '</span></td><td><form method="post" action="/admin/accounts/' . e($r['id']) . '/toggle"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">' . ($r['status'] === 'ACTIVE' ? 'Suspend' : 'Reactivate') . '</button></form></td></tr>', $rows)) . '</tbody></table></div></section>';
        layout('Account operations', $content, ['lede' => 'Suspend or reactivate marketplace accounts.']);
        exit;
    }

    if (preg_match('#^/admin/accounts/([1-9][0-9]*)/toggle$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        app_db()->prepare("UPDATE users SET status = CASE WHEN status='ACTIVE' THEN 'SUSPENDED' ELSE 'ACTIVE' END WHERE id=? AND role IN ('CLIENT','FREELANCER')")->execute([(int) $match[1]]);
        redirect('/admin/accounts');
    }

    if (preg_match('#^/admin/(services|skills)$#', $path, $match) && $method === 'GET' && $user['role'] === 'ADMIN') {
        $type = $match[1];
        $table = $type === 'services' ? 'ai_services' : 'ai_skills';
        $rows = app_db()->query("SELECT id,name,description,is_active FROM {$table} ORDER BY name")->fetchAll();
        $content = '<section class="panel"><div class="panel-head"><div><h2>Add ' . e(rtrim($type, 's')) . '</h2><p class="panel-lede">New entries become available to the marketplace immediately.</p></div></div><form method="post" action="/admin/' . $type . '" class="cluster"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label class="sr-only" for="catalog-name">' . e(ucfirst(rtrim($type, 's'))) . ' name</label><input id="catalog-name" name="name" maxlength="100" placeholder="New ' . e(rtrim($type, 's')) . ' name" required><label class="sr-only" for="catalog-description">Description</label><input id="catalog-description" name="description" maxlength="500" placeholder="Description"><button class="btn btn-primary btn-sm" type="submit">Add</button></form></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>' . e(ucfirst($type)) . ' catalog</h2><p class="panel-lede">Archive entries to hide them without deleting records.</p></div><span class="badge">' . e(count($rows)) . '</span></div><div class="table-wrap"><table><thead><tr><th scope="col">Name</th><th scope="col">Description</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . e($r['name']) . '</td><td>' . e($r['description']) . '</td><td><span class="badge badge--' . ($r['is_active'] ? 'success' : 'neutral') . '">' . ($r['is_active'] ? 'Active' : 'Archived') . '</span></td><td><form method="post" action="/admin/' . $type . '/' . e($r['id']) . '/toggle"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">' . ($r['is_active'] ? 'Archive' : 'Restore') . '</button></form></td></tr>', $rows)) . '</tbody></table></div></section>';
        layout('Manage ' . $type, $content, ['lede' => 'Catalog entries used across projects, profiles and gigs.']);
        exit;
    }

    if (preg_match('#^/admin/(services|skills)$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        $table = $match[1] === 'services' ? 'ai_services' : 'ai_skills';
        app_db()->prepare("INSERT INTO {$table}(name,description) VALUES(?,?)")->execute([trim((string) ($_POST['name'] ?? '')), trim((string) ($_POST['description'] ?? '')) ?: null]);
        redirect('/admin/' . $match[1]);
    }

    if (preg_match('#^/admin/(services|skills)/([1-9][0-9]*)/toggle$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        $table = $match[1] === 'services' ? 'ai_services' : 'ai_skills';
        app_db()->prepare("UPDATE {$table} SET is_active = NOT is_active WHERE id=?")->execute([(int) $match[2]]);
        redirect('/admin/' . $match[1]);
    }

    if ($path === '/admin/announcements' && $method === 'GET' && $user['role'] === 'ADMIN') {
        $rows = app_db()->query('SELECT id,title,body,status FROM announcements ORDER BY id DESC')->fetchAll();
        $content = '<section class="panel"><div class="panel-head"><div><h2>New announcement</h2><p class="panel-lede">Drafts are visible only to administrators until published.</p></div></div><form method="post" action="/admin/announcements" class="stack"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><label for="announcement-title">Title<input id="announcement-title" name="title" maxlength="120" required></label><label for="announcement-body">Body<textarea id="announcement-body" name="body" rows="5" maxlength="2000" required></textarea></label><div class="cluster"><button class="btn btn-primary" type="submit">Create draft</button></div></form></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>All announcements</h2><p class="panel-lede">Publish a draft to show it on every dashboard.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Title</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' . implode('', array_map(fn($r) => '<tr><td>' . e($r['title']) . '</td><td><span class="badge">' . e($r['status']) . '</span></td><td>' . ($r['status'] === 'DRAFT' ? '<form method="post" action="/admin/announcements/' . e($r['id']) . '/publish"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><button class="btn btn-ghost btn-sm" type="submit">Publish</button></form>' : '<span class="muted">Published</span>') . '</td></tr>', $rows)) . '</tbody></table></div></section>';
        layout('Announcements', $content, ['lede' => 'Platform updates shown on signed-in dashboards.']);
        exit;
    }

    if ($path === '/admin/announcements' && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        app_db()->prepare('INSERT INTO announcements(authored_by_user_id,title,body) VALUES(?,?,?)')->execute([$user['id'], trim((string) ($_POST['title'] ?? '')), trim((string) ($_POST['body'] ?? ''))]);
        redirect('/admin/announcements');
    }

    if (preg_match('#^/admin/announcements/([1-9][0-9]*)/publish$#', $path, $match) && $method === 'POST' && $user['role'] === 'ADMIN') {
        verify_csrf();
        app_db()->prepare("UPDATE announcements SET status='PUBLISHED',published_at=UTC_TIMESTAMP(6) WHERE id=? AND status='DRAFT'")->execute([(int) $match[1]]);
        redirect('/admin/announcements');
    }

    if ($path === '/reports' && $method === 'GET' && in_array($user['role'], ['ADMIN', 'MANAGER'], true)) {
        $db = app_db();
        $summary = $db->query("SELECT (SELECT COUNT(*) FROM projects) projects, (SELECT COUNT(*) FROM users WHERE role='FREELANCER' AND status='ACTIVE') freelancers, (SELECT COUNT(*) FROM users WHERE role='CLIENT' AND status='ACTIVE') clients, (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='CONFIRMED') volume, (SELECT COUNT(*) FROM proposals) proposals, (SELECT COUNT(*) FROM projects WHERE status='COMPLETED') completed")->fetch();
        $projectStatuses = $db->query('SELECT status,COUNT(*) total FROM projects GROUP BY status ORDER BY status')->fetchAll();
        $serviceRows = $db->query("SELECT s.name,COUNT(DISTINCT p.id) projects,COUNT(DISTINCT CASE WHEN p.status='COMPLETED' THEN p.id END) completed,COUNT(DISTINCT pr.id) proposals FROM ai_services s LEFT JOIN projects p ON p.service_id=s.id LEFT JOIN proposals pr ON pr.project_id=p.id GROUP BY s.id,s.name ORDER BY projects DESC,s.name")->fetchAll();
        $paymentRows = $db->query("SELECT status,COUNT(*) records,COALESCE(SUM(amount),0) volume FROM payments GROUP BY status ORDER BY status")->fetchAll();
        $projectMonthly = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') month_key, COUNT(*) projects_created FROM projects GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month_key DESC")->fetchAll();
        $stmt = $db->prepare('CALL sp_payment_revenue_report(?, ?, NULL)');
        $stmt->execute(['2000-01-01 00:00:00', gmdate('Y-m-d H:i:s', strtotime('+1 day'))]);
        $paymentMonthly = array_reverse($stmt->fetchAll());
        $stmt->closeCursor();
        $clientVolume = "SELECT t.client_id, SUM(CASE WHEN t.status='CONFIRMED' THEN t.amount ELSE 0 END) AS confirmed_volume FROM (SELECT COALESCE(pj.client_id,o.client_id) AS client_id, pay.status, pay.amount FROM payments pay LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id LEFT JOIN projects pj ON pj.id=a.project_id LEFT JOIN gig_orders o ON o.id=pay.gig_order_id) t GROUP BY t.client_id";
        $clientRows = $db->query("SELECT u.display_name, COUNT(DISTINCT p.id) projects, COALESCE(pay.confirmed_volume,0) confirmed_volume FROM users u JOIN client_profiles cp ON cp.user_id=u.id LEFT JOIN projects p ON p.client_id=u.id LEFT JOIN ({$clientVolume}) pay ON pay.client_id=u.id GROUP BY u.id,u.display_name,pay.confirmed_volume ORDER BY projects DESC,u.display_name")->fetchAll();
        $freelancerVolume = "SELECT t.freelancer_id, SUM(CASE WHEN t.status='CONFIRMED' THEN t.amount ELSE 0 END) AS confirmed_volume FROM (SELECT COALESCE(pr.freelancer_id,o.freelancer_id) AS freelancer_id, pay.status, pay.amount FROM payments pay LEFT JOIN assignments a ON a.project_id=pay.assignment_project_id LEFT JOIN proposals pr ON pr.project_id=a.project_id AND pr.id=a.accepted_proposal_id LEFT JOIN gig_orders o ON o.id=pay.gig_order_id) t GROUP BY t.freelancer_id";
        $freelancerRows = $db->query("SELECT u.display_name, COUNT(DISTINCT pr.id) proposals, COUNT(DISTINCT a.project_id) assignments, COALESCE(pay.confirmed_volume,0) confirmed_volume FROM users u JOIN freelancer_profiles fp ON fp.user_id=u.id LEFT JOIN proposals pr ON pr.freelancer_id=u.id LEFT JOIN assignments a ON a.accepted_proposal_id=pr.id AND a.project_id=pr.project_id LEFT JOIN ({$freelancerVolume}) pay ON pay.freelancer_id=u.id GROUP BY u.id,u.display_name,pay.confirmed_volume ORDER BY assignments DESC,proposals DESC,u.display_name")->fetchAll();
        $statusTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['status']) . '</td><td>' . e($r['total']) . '</td></tr>', $projectStatuses));
        $serviceTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['name']) . '</td><td>' . e($r['projects']) . '</td><td>' . e($r['proposals']) . '</td><td>' . e($r['completed']) . '</td></tr>', $serviceRows));
        $paymentTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['status']) . '</td><td>' . e($r['records']) . '</td><td>$' . e($r['volume']) . '</td></tr>', $paymentRows));
        $projectMonthlyTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['month_key']) . '</td><td>' . e($r['projects_created']) . '</td></tr>', $projectMonthly));
        $paymentMonthlyTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['month_key']) . '</td><td>' . e($r['confirmed_count']) . '</td><td>$' . e($r['payment_volume']) . '</td><td>$' . e($r['estimated_platform_revenue']) . '</td></tr>', $paymentMonthly));
        $clientTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['display_name']) . '</td><td>' . e($r['projects']) . '</td><td>$' . e($r['confirmed_volume']) . '</td></tr>', $clientRows));
        $freelancerTable = implode('', array_map(fn($r) => '<tr><td>' . e($r['display_name']) . '</td><td>' . e($r['proposals']) . '</td><td>' . e($r['assignments']) . '</td><td>$' . e($r['confirmed_volume']) . '</td></tr>', $freelancerRows));
        $statusMax = max(1, ...array_map(fn($r) => (int) $r['total'], $projectStatuses));
        $paymentMax = max(1.0, ...array_map(fn($r) => (float) $r['volume'], $paymentRows));
        $bar = fn(string $label, float $value, float $max, string $modifier, string $display): string =>
            '<div class="chart-row ' . $modifier . '"><span class="chart-label">' . e($label) . '</span><div class="chart-track"><i style="width:' . max(2, (int) round($value / $max * 100)) . '%"></i></div><span class="chart-value">' . e($display) . '</span></div>';
        $projectChart = $projectStatuses ? '<div class="chart">' . implode('', array_map(function ($r) use ($statusMax, $bar) {
            $tone = aifl_status_tone((string) $r['status']);
            $modifier = $tone === 'success' ? 'chart-row--green' : (in_array($tone, ['warn', 'danger'], true) ? 'chart-row--orange' : ($tone === 'neutral' ? 'chart-row--neutral' : ''));
            return $bar(str_replace('_', ' ', (string) $r['status']), (float) $r['total'], (float) $statusMax, $modifier, (string) $r['total']);
        }, $projectStatuses)) . '</div>' : '<p class="muted">No project records yet.</p>';
        $paymentChart = $paymentRows ? '<div class="chart">' . implode('', array_map(fn($r) => $bar((string) $r['status'], (float) $r['volume'], $paymentMax, 'chart-row--green', '$' . number_format((float) $r['volume'], 2)), $paymentRows)) . '</div>' : '<p class="muted">No payment records yet.</p>';
        $months = array_reverse(array_slice($projectMonthly, 0, 8));
        $monthMax = max(1, ...array_map(fn($r) => (int) $r['projects_created'], $months));
        $monthChart = $months ? '<div class="chart-columns">' . implode('', array_map(fn($r) => '<div class="chart-column"><i style="--v:' . min(86, max(4, (int) round((int) $r['projects_created'] / $monthMax * 100))) . '%"></i><b>' . e($r['projects_created']) . '</b><span>' . e(date('M y', strtotime($r['month_key'] . '-01'))) . '</span></div>', $months)) . '</div>' : '<p class="muted">No monthly data recorded.</p>';
        $tiles = '<div class="metric-grid">'
            . '<div class="metric-tile metric-tile--info"><span class="metric-label">' . aifl_icon('folder', 14) . 'Projects</span><strong class="metric-tile-value">' . e($summary['projects']) . '</strong><span class="metric-tile-note">Total created</span></div>'
            . '<div class="metric-tile metric-tile--success"><span class="metric-label">' . aifl_icon('check', 14) . 'Completed</span><strong class="metric-tile-value">' . e($summary['completed']) . '</strong><span class="metric-tile-note">Current status</span></div>'
            . '<div class="metric-tile metric-tile--accent"><span class="metric-label">' . aifl_icon('clipboard', 14) . 'Proposals</span><strong class="metric-tile-value">' . e($summary['proposals']) . '</strong><span class="metric-tile-note">All proposals</span></div>'
            . '<div class="metric-tile metric-tile--neutral"><span class="metric-label">' . aifl_icon('cash', 14) . 'Confirmed volume</span><strong class="metric-tile-value">$' . e(number_format((float) $summary['volume'], 2)) . '</strong><span class="metric-tile-note">Simulated principal</span></div>'
            . '</div>';
        $content = $tiles
            . '<div class="alert">Simulated payment data. Confirmed payment volume is simulated principal, not revenue. Estimated platform revenue is calculated separately at 5% of confirmed payments.</div>'
            . '<div class="split-grid"><section class="panel"><div class="panel-head"><div><h2>Project status</h2><p class="panel-lede">Current records by lifecycle state.</p></div></div>' . $projectChart . '<div class="table-wrap mt-3"><table><thead><tr><th scope="col">Status</th><th scope="col">Total</th></tr></thead><tbody>' . $statusTable . '</tbody></table></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Payment status</h2><p class="panel-lede">Simulated volume by record status.</p></div></div>' . $paymentChart . '<div class="table-wrap mt-3"><table><thead><tr><th scope="col">Status</th><th scope="col">Records</th><th scope="col">Volume</th></tr></thead><tbody>' . $paymentTable . '</tbody></table></div></section></div>'
            . '<section class="panel"><div class="panel-head"><div><h2>Projects created by month</h2><p class="panel-lede">Count of project records by creation month.</p></div></div>' . $monthChart . '<div class="table-wrap mt-3"><table><thead><tr><th scope="col">Month</th><th scope="col">Projects</th></tr></thead><tbody>' . $projectMonthlyTable . '</tbody></table></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Payment volume by month</h2><p class="panel-lede">Confirmed payment principal and separate 5% estimate.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Month</th><th scope="col">Payments</th><th scope="col">Principal</th><th scope="col">Estimated fee</th></tr></thead><tbody>' . $paymentMonthlyTable . '</tbody></table></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Service performance</h2><p class="panel-lede">Projects, proposals and completions by AI service.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Service</th><th scope="col">Projects</th><th scope="col">Proposals</th><th scope="col">Completed</th></tr></thead><tbody>' . $serviceTable . '</tbody></table></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Account mix</h2><p class="panel-lede">Active participation across the marketplace.</p></div></div><div class="stat-row"><div><span>Active freelancers</span><strong>' . e($summary['freelancers']) . '</strong></div><div><span>Active clients</span><strong>' . e($summary['clients']) . '</strong></div><div><span>Proposals</span><strong>' . e($summary['proposals']) . '</strong></div></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Client breakdown</h2><p class="panel-lede">Projects and confirmed simulated volume by client.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Client</th><th scope="col">Projects</th><th scope="col">Confirmed volume</th></tr></thead><tbody>' . $clientTable . '</tbody></table></div></section>'
            . '<section class="panel"><div class="panel-head"><div><h2>Freelancer breakdown</h2><p class="panel-lede">Proposals, assignments and confirmed simulated volume.</p></div></div><div class="table-wrap"><table><thead><tr><th scope="col">Freelancer</th><th scope="col">Proposals</th><th scope="col">Assignments</th><th scope="col">Confirmed volume</th></tr></thead><tbody>' . $freelancerTable . '</tbody></table></div></section>';
        layout('Reports', $content, ['lede' => 'Platform-wide activity from recorded data, through today.']);
        exit;
    }

    http_response_code(404);
    layout('Page not found', '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('search', 20) . '</span><h2>We could not find that page</h2><p>The address may be mistyped or the record may no longer be available.</p><a class="btn btn-primary" href="/dashboard">Return to dashboard</a></div>');
} catch (CsrfException $error) {
    http_response_code(403);
    layout('Request rejected', '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('shield', 20) . '</span><h2>Invalid form token</h2><p>Reload the page and submit the form again.</p><a class="btn btn-ghost" href="/dashboard">Return to dashboard</a></div>');
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    layout('Something went wrong', '<div class="empty-state"><span class="empty-glyph">' . aifl_icon('alert', 20) . '</span><h2>We could not complete that request</h2><p>Check the local application logs for details, then try again.</p><a class="btn btn-ghost" href="/dashboard">Return to dashboard</a></div>');
}
