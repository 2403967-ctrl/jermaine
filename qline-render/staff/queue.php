<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_role(['staff', 'admin']);
$page_title = 'Service window';
$uid = (int) $_SESSION['user_id'];

$services = $conn->query("SELECT s.service_id, s.service_name, d.department_name FROM services s
   JOIN departments d ON d.department_id = s.department_id WHERE s.is_active = 1 ORDER BY d.department_name, s.service_name")->fetch_all(MYSQLI_ASSOC);
$sid = (int) ($_REQUEST['service_id'] ?? ($services[0]['service_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'call') {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT ticket_id, ticket_number FROM queue_tickets WHERE service_id = ? AND status = 'waiting'
                                  AND DATE(created_at) = CURDATE() ORDER BY ticket_id LIMIT 1 FOR UPDATE");
            $st->bind_param('i', $sid); $st->execute();
            $next = $st->get_result()->fetch_assoc();
            if ($next) {
                $st = $conn->prepare("UPDATE queue_tickets SET status = 'serving', called_at = NOW(), served_by = ? WHERE ticket_id = ?");
                $st->bind_param('ii', $uid, $next['ticket_id']); $st->execute();
                flash('success', 'Now serving ' . $next['ticket_number'] . '.');
            } else { flash('info', 'No one is waiting for this service.'); }
            $conn->commit();
        } elseif (in_array($action, ['done', 'skip'], true)) {
            $new = $action === 'done' ? 'done' : 'skipped';
            $tid = (int) ($_POST['ticket_id'] ?? 0);
            $st = $conn->prepare("UPDATE queue_tickets SET status = ?, completed_at = NOW() WHERE ticket_id = ? AND status = 'serving'");
            $st->bind_param('si', $new, $tid); $st->execute();
            flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'Ticket marked ' . $new . '.' : 'That ticket is not being served.');
        }
    } catch (Throwable $ex) {
        $conn->rollback(); error_log($ex->getMessage());
        flash('error', 'Something went wrong. Please try again.');
    }
    redirect('staff/queue.php?service_id=' . $sid);
}

$serving = $waiting = [];
if ($sid) {
    $st = $conn->prepare("SELECT t.*, u.full_name FROM queue_tickets t JOIN users u ON u.user_id = t.user_id
       WHERE t.service_id = ? AND t.status = 'serving' AND DATE(t.created_at) = CURDATE() ORDER BY t.called_at");
    $st->bind_param('i', $sid); $st->execute(); $serving = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st = $conn->prepare("SELECT t.*, u.full_name FROM queue_tickets t JOIN users u ON u.user_id = t.user_id
       WHERE t.service_id = ? AND t.status = 'waiting' AND DATE(t.created_at) = CURDATE() ORDER BY t.ticket_id");
    $st->bind_param('i', $sid); $st->execute(); $waiting = $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title h2">Service window</h1>
<form method="get" class="row g-2 mb-4">
  <div class="col-md-6"><label class="visually-hidden" for="service_id">Service</label>
    <select class="form-select" id="service_id" name="service_id" onchange="this.form.submit()">
      <?php foreach ($services as $s): ?>
        <option value="<?= (int) $s['service_id'] ?>" <?= $sid === (int) $s['service_id'] ? 'selected' : '' ?>><?= e($s['department_name']) ?> - <?= e($s['service_name']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="col-auto"><button class="btn btn-outline-secondary">Refresh</button></div>
</form>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card mb-3"><div class="card-header">Now serving</div><div class="card-body">
      <?php foreach ($serving as $t): ?>
        <div class="mb-3">
          <div class="ticket-big"><?= e($t['ticket_number']) ?></div>
          <div><?= e($t['full_name']) ?></div>
          <form method="post" class="d-inline"><?= csrf_field() ?>
            <input type="hidden" name="service_id" value="<?= $sid ?>"><input type="hidden" name="ticket_id" value="<?= (int) $t['ticket_id'] ?>">
            <button class="btn btn-success btn-sm" name="action" value="done">Mark done</button>
            <button class="btn btn-outline-dark btn-sm" name="action" value="skip">Skip (no show)</button>
          </form>
        </div>
      <?php endforeach; if (!$serving): ?><p class="text-muted mb-0">No ticket is being served.</p><?php endif; ?>
    </div></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="service_id" value="<?= $sid ?>">
      <button class="btn btn-gold btn-lg w-100" name="action" value="call" <?= $waiting ? '' : 'disabled' ?>>Call next ticket</button></form>
  </div>
  <div class="col-lg-7">
    <div class="card"><div class="card-header">Waiting (<?= count($waiting) ?>)</div>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Ticket</th><th>Student</th><th>Taken</th></tr></thead><tbody>
        <?php foreach ($waiting as $t): ?>
          <tr><td class="fw-bold"><?= e($t['ticket_number']) ?></td><td><?= e($t['full_name']) ?></td><td><?= e(date('g:i A', strtotime($t['created_at']))) ?></td></tr>
        <?php endforeach; if (!$waiting): ?><tr><td colspan="3" class="text-center text-muted py-3">Nobody is waiting.</td></tr><?php endif; ?>
        </tbody></table></div></div>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
