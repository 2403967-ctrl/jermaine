<?php
/** Login state + role checks. Call at the top of every protected page. */

function current_user(): ?array {
    return isset($_SESSION['user_id'])
        ? ['id' => $_SESSION['user_id'], 'name' => $_SESSION['name'], 'role' => $_SESSION['role']] : null;
}
function home_for_role(string $role): string {
    return ['admin' => 'admin/dashboard.php', 'staff' => 'staff/queue.php', 'student' => 'student/dashboard.php'][$role] ?? 'login.php';
}
function require_login(): void {
    if (!isset($_SESSION['user_id'])) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}
/** require_role(['admin']) - anyone else is sent away, even if they type the URL. */
function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        flash('error', 'Access denied. You do not have permission to open that page.');
        redirect(home_for_role($_SESSION['role']));
    }
}
