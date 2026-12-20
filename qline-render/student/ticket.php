<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_role(['student']);
$page_title = 'Ticket details';
$id = (int) ($_GET['id'] ?? 0); $uid = (int) $_SESSION['user_id'];

$st = $conn->prepare("SELECT t.*, s.service_name, d.department_name, d.location FROM queue_tickets t
   JOIN services s ON s.service_id = t.service_id JOIN departments d ON d.department_id = s.department_id
   WHERE t.ticket_id = ? AND t.user_id = ?");
$st->bind_param('ii', $id, $uid); $st->execute();
$t = $st->get_result()->fetch_assoc();
if (!$t) { flash('error', 'Ticket not found.'); redirect('student/my_tickets.php'); }
$ahead = $t['status'] === 'waiting' ? queue_position($conn, $t) : null;

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title h2">Ticket <?= e($t['ticket_number']) ?></h1>
<div class="card" style="max-width:640px"><div class="card-body">
  <dl class="row mb-0">
    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge($t['status']) ?></dd>
    <dt class="col-sm-4">Service</dt><dd class="col-sm-8"><?= e($t['service_name']) ?></dd>
    <dt class="col-sm-4">Department</dt><dd class="col-sm-8"><?= e($t['department_name']) ?> (<?= e($t['location']) ?>)</dd>
    <dt class="col-sm-4">Taken</dt><dd class="col-sm-8"><?= e(fmt_dt($t['created_at'])) ?></dd>
    <dt class="col-sm-4">Called</dt><dd class="col-sm-8"><?= e(fmt_dt($t['called_at'])) ?></dd>
    <dt class="col-sm-4">Completed</dt><dd class="col-sm-8"><?= e(fmt_dt($t['completed_at'])) ?></dd>
    <?php if ($ahead !== null): ?><dt class="col-sm-4">In front of you</dt><dd class="col-sm-8"><?= $ahead ?></dd><?php endif; ?>
  </dl>
</div></div>
<a class="btn btn-outline-secondary mt-3" href="my_tickets.php">Back to my tickets</a>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
