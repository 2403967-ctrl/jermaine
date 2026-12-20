<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Tickets';
$q = trim($_GET['q'] ?? ''); $like = "%$q%"; $status = $_GET['status'] ?? '';
$valid = ['waiting', 'serving', 'done', 'cancelled', 'skipped'];
$statusFilter = in_array($status, $valid, true) ? $status : '';
$per = 10; $page = page_number(); $off = ($page - 1) * $per;
$sorts = ['ticket_id' => 't.ticket_id', 'ticket_number' => 't.ticket_number', 'full_name' => 'u.full_name', 'service_name' => 's.service_name', 'status' => 't.status', 'created_at' => 't.created_at'];
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'created_at';
$dir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
$from = "FROM queue_tickets t JOIN users u ON u.user_id = t.user_id JOIN services s ON s.service_id = t.service_id
         WHERE (t.ticket_number LIKE ? OR u.full_name LIKE ? OR s.service_name LIKE ?) AND (? = '' OR t.status = ?)";

$st = $conn->prepare("SELECT COUNT(*) n $from"); $st->bind_param('sssss', $like, $like, $like, $statusFilter, $statusFilter);
$st->execute(); $total = (int) $st->get_result()->fetch_assoc()['n'];
$st = $conn->prepare("SELECT t.*, u.full_name, s.service_name $from ORDER BY {$sorts[$sort]} $dir, t.ticket_id DESC LIMIT ? OFFSET ?");
$st->bind_param('sssssii', $like, $like, $like, $statusFilter, $statusFilter, $per, $off); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center"><h1 class="page-title h2">Tickets</h1><a class="btn btn-maroon" href="form.php">Add ticket</a></div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="Search ticket, student or service" value="<?= e($q) ?>" aria-label="Search"></div>
  <div class="col-md-3"><select class="form-select" name="status" aria-label="Status"><option value="">All statuses</option>
    <?php foreach ($valid as $v): ?><option value="<?= $v ?>" <?= $statusFilter === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><button class="btn btn-maroon">Search</button> <a class="btn btn-outline-secondary" href="index.php">Clear</a></div></form>
<div class="table-responsive"><table class="table table-striped align-middle bg-white">
  <thead><tr><th><?= sort_link('ticket_number', 'Ticket', $sort, $dir) ?></th><th><?= sort_link('full_name', 'Student', $sort, $dir) ?></th><th><?= sort_link('service_name', 'Service', $sort, $dir) ?></th><th><?= sort_link('status', 'Status', $sort, $dir) ?></th><th><?= sort_link('created_at', 'Taken', $sort, $dir) ?></th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="fw-bold"><?= e($r['ticket_number']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['service_name']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= e(fmt_dt($r['created_at'])) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int) $r['ticket_id'] ?>">View</a>
      <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int) $r['ticket_id'] ?>">Edit</a>
      <form method="post" action="delete.php" class="d-inline" data-confirm="Delete ticket <?= e($r['ticket_number']) ?>?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['ticket_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No tickets found.</td></tr><?php endif; ?>
  </tbody></table></div>
<?= pager($total, $per, $page) ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
