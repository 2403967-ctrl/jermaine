<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Ticket details';
$id = (int) ($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT t.*, u.full_name, u.student_no, s.service_name, d.department_name, st.full_name AS staff_name
   FROM queue_tickets t JOIN users u ON u.user_id = t.user_id JOIN services s ON s.service_id = t.service_id
   JOIN departments d ON d.department_id = s.department_id LEFT JOIN users st ON st.user_id = t.served_by WHERE t.ticket_id = ?");
$st->bind_param('i', $id); $st->execute(); $t = $st->get_result()->fetch_assoc();
if (!$t) { flash('error', 'Ticket not found.'); redirect('admin/tickets/index.php'); }
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2">Ticket <?= e($t['ticket_number']) ?></h1>
<div class="card" style="max-width:640px"><div class="card-body"><dl class="row mb-0">
  <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge($t['status']) ?></dd>
  <dt class="col-sm-4">Student</dt><dd class="col-sm-8"><?= e($t['full_name']) ?> (<?= e($t['student_no']) ?>)</dd>
  <dt class="col-sm-4">Service</dt><dd class="col-sm-8"><?= e($t['service_name']) ?> &middot; <?= e($t['department_name']) ?></dd>
  <dt class="col-sm-4">Taken</dt><dd class="col-sm-8"><?= e(fmt_dt($t['created_at'])) ?></dd>
  <dt class="col-sm-4">Called</dt><dd class="col-sm-8"><?= e(fmt_dt($t['called_at'])) ?></dd>
  <dt class="col-sm-4">Completed</dt><dd class="col-sm-8"><?= e(fmt_dt($t['completed_at'])) ?></dd>
  <dt class="col-sm-4">Served by</dt><dd class="col-sm-8"><?= e($t['staff_name'] ?: '—') ?></dd></dl></div></div>
<a class="btn btn-outline-secondary mt-3" href="index.php">Back</a> <a class="btn btn-outline-primary mt-3" href="form.php?id=<?= $id ?>">Edit</a>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
