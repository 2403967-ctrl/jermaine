<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('admin/departments/index.php'); }
csrf_check();
$id = (int) ($_POST['id'] ?? 0);
try {
    $st = $conn->prepare('DELETE FROM departments WHERE department_id = ?'); $st->bind_param('i', $id); $st->execute();
    flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'Department deleted.' : 'Department not found.');
} catch (mysqli_sql_exception $ex) {
    flash('error', $ex->getCode() === 1451 ? 'Cannot delete: this department still has services. Delete or move them first.' : 'Could not delete the department.');
}
redirect('admin/departments/index.php');
