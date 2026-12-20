<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('admin/users/index.php'); }
csrf_check();
$id = (int) ($_POST['id'] ?? 0);
if ($id === (int) $_SESSION['user_id']) { flash('error', 'You cannot delete your own account.'); redirect('admin/users/index.php'); }
try {
    $st = $conn->prepare('DELETE FROM users WHERE user_id = ?'); $st->bind_param('i', $id); $st->execute();
    flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'User deleted.' : 'User not found.');
} catch (mysqli_sql_exception $ex) {
    flash('error', $ex->getCode() === 1451 ? 'Cannot delete: this user has tickets in the system.' : 'Could not delete the user.');
}
redirect('admin/users/index.php');
