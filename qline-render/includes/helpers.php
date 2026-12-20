<?php
/** Small reusable functions. */

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }   // escape output
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

/* ---- flash messages (success / error / validation) ---- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['t' => $type, 'm' => $msg]; }
function render_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = ['success' => 'success', 'error' => 'danger', 'info' => 'info'][$f['t']] ?? 'info';
        echo '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">' . e($f['m'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
}

/* ---- CSRF protection for every POST form ---- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

/* ---- pagination ---- */
function page_number(): int { return max(1, (int) ($_GET['page'] ?? 1)); }
function pager(int $total, int $per, int $page): string {
    $pages = max(1, (int) ceil($total / $per));
    if ($pages <= 1) { return ''; }
    $q = $_GET; $html = '<nav aria-label="Pages"><ul class="pagination pagination-sm justify-content-center">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['page'] = $i;
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?'
               . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}
/** Link for a sortable column header. */
function sort_link(string $col, string $label, string $cur, string $dir): string {
    $q = $_GET; $q['sort'] = $col; $q['dir'] = ($cur === $col && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $cur === $col ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="text-decoration-none text-reset" href="?' . e(http_build_query($q)) . '">' . e($label) . $arrow . '</a>';
}

function status_badge(string $s): string {
    $map = ['waiting' => 'warning text-dark', 'serving' => 'success', 'done' => 'secondary',
            'cancelled' => 'danger', 'skipped' => 'dark'];
    return '<span class="badge bg-' . ($map[$s] ?? 'secondary') . '">' . e(ucfirst($s)) . '</span>';
}
function fmt_dt(?string $d): string { return $d ? date('M j, Y g:i A', strtotime($d)) : '—'; }

/* ---- queue logic ---- */
/** Create a ticket like R001, C014. Numbers restart every day, per service. Returns the ticket number. */
function create_ticket(mysqli $conn, int $user_id, int $service_id): string {
    $conn->begin_transaction();
    try {
        $st = $conn->prepare('SELECT prefix FROM services WHERE service_id = ? AND is_active = 1 FOR UPDATE');
        $st->bind_param('i', $service_id); $st->execute();
        $svc = $st->get_result()->fetch_assoc();
        if (!$svc) { throw new RuntimeException('That service is not available.'); }

        $st = $conn->prepare("SELECT 1 FROM queue_tickets WHERE user_id = ? AND service_id = ? AND status IN ('waiting','serving') LIMIT 1");
        $st->bind_param('ii', $user_id, $service_id); $st->execute();
        if ($st->get_result()->fetch_row()) { throw new RuntimeException('You already have an active ticket for this service.'); }

        $st = $conn->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_number, 2) AS UNSIGNED)), 0) AS n
                              FROM queue_tickets WHERE service_id = ? AND DATE(created_at) = CURDATE()");
        $st->bind_param('i', $service_id); $st->execute();
        $next = (int) $st->get_result()->fetch_assoc()['n'] + 1;
        $number = $svc['prefix'] . str_pad((string) $next, 3, '0', STR_PAD_LEFT);

        $st = $conn->prepare('INSERT INTO queue_tickets (ticket_number, user_id, service_id) VALUES (?, ?, ?)');
        $st->bind_param('sii', $number, $user_id, $service_id); $st->execute();
        $conn->commit();
        return $number;
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
}

/** How many waiting tickets are ahead of this one (same service, same day). */
function queue_position(mysqli $conn, array $t): int {
    $st = $conn->prepare("SELECT COUNT(*) AS n FROM queue_tickets WHERE service_id = ? AND status = 'waiting'
                          AND DATE(created_at) = DATE(?) AND ticket_id < ?");
    $st->bind_param('isi', $t['service_id'], $t['created_at'], $t['ticket_id']); $st->execute();
    return (int) $st->get_result()->fetch_assoc()['n'];
}
