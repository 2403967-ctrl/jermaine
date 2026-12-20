<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('admin/services/index.php'); }
csrf_check();
$id = (int) ($_POST['id'] ?? 0);
try {
    $st = $conn->prepare('DELETE FROM services WHERE service_id = ?'); $st->bind_param('i', $id); $st->execute();
    flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'Service deleted.' : 'Service not found.');
} catch (mysqli_sql_exception $ex) {
    flash('error', $ex->getCode() === 1451 ? 'Cannot delete: tickets exist for this service. Close it instead (edit and untick "Open for new tickets").' : 'Could not delete the service.');
}
redirect('admin/services/index.php');
