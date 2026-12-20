<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_role(['student']);
$page_title = 'My tickets';
$uid = (int) $_SESSION['user_id'];

// Update: cancel my own waiting ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tid = (int) ($_POST['ticket_id'] ?? 0);
    $st = $conn->prepare("UPDATE queue_tickets SET status = 'cancelled' WHERE ticket_id = ? AND user_id = ? AND status = 'waiting'");
    $st->bind_param('ii', $tid, $uid); $st->execute();
    flash($st->affected_rows > 0 ? 'success' : 'error', $st->affected_rows > 0 ? 'Ticket cancelled.' : 'Only waiting tickets can be cancelled.');
    redirect('student/my_tickets.php');
}

$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? '';
$valid = ['waiting', 'serving', 'done', 'cancelled', 'skipped'];
$where = 't.user_id = ?'; $types = 'i'; $params = [$uid];
if ($q !== '') { $where .= ' AND (t.ticket_number LIKE ? OR s.service_name LIKE ?)'; $types .= 'ss'; $like = "%$q%"; array_push($params, $like, $like); }
if (in_array($status, $valid, true)) { $where .= ' AND t.status = ?'; $types .= 's'; $params[] = $status; }

$per = 10; $page = page_number(); $off = ($page - 1) * $per;
$st = $conn->prepare("SELECT COUNT(*) n FROM queue_tickets t JOIN services s ON s.service_id = t.service_id WHERE $where");
$st->bind_param($types, ...$params); $st->execute();
$total = (int) $st->get_result()->fetch_assoc()['n'];

$st = $conn->prepare("SELECT t.*, s.service_name FROM queue_tickets t JOIN services s ON s.service_id = t.service_id
   WHERE $where ORDER BY t.created_at DESC LIMIT ? OFFSET ?");
$st->bind_param($types . 'ii', ...array_merge($params, [$per, $off])); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title h2">My tickets</h1>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-5"><input class="form-control" name="q" placeholder="Search ticket number or service" value="<?= e($q) ?>" aria-label="Search"></div>
  <div class="col-md-3"><select class="form-select" name="status" aria-label="Status">
    <option value="">All statuses</option>
    <?php foreach ($valid as $v): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-4"><button class="btn btn-maroon">Search</button> <a class="btn btn-outline-secondary" href="my_tickets.php">Clear</a></div>
</form>
<div class="table-responsive"><table class="table table-striped align-middle bg-white">
  <thead><tr><th>Ticket</th><th>Service</th><th>Status</th><th>Taken</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="fw-bold"><?= e($r['ticket_number']) ?></td>
      <td><?= e($r['service_name']) ?></td>
      <td><?= status_badge($r['status']) ?></td>
      <td><?= e(fmt_dt($r['created_at'])) ?></td>
      <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="ticket.php?id=<?= (int) $r['ticket_id'] ?>">View</a>
        <?php if ($r['status'] === 'waiting'): ?>
          <form method="post" class="d-inline" data-confirm="Cancel ticket <?= e($r['ticket_number']) ?>?">
            <?= csrf_field() ?><input type="hidden" name="ticket_id" value="<?= (int) $r['ticket_id'] ?>">
            <button class="btn btn-sm btn-outline-danger">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No tickets found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= pager($total, $per, $page) ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
