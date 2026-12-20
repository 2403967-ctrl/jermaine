<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Service details';
$id = (int) ($_GET['id'] ?? 0);
$st = $conn->prepare('SELECT s.*, d.department_name FROM services s JOIN departments d ON d.department_id = s.department_id WHERE s.service_id = ?');
$st->bind_param('i', $id); $st->execute(); $s = $st->get_result()->fetch_assoc();
if (!$s) { flash('error', 'Service not found.'); redirect('admin/services/index.php'); }
$st = $conn->prepare('SELECT COUNT(*) n, SUM(DATE(created_at) = CURDATE()) today FROM queue_tickets WHERE service_id = ?');
$st->bind_param('i', $id); $st->execute(); $c = $st->get_result()->fetch_assoc();
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($s['service_name']) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body"><dl class="row mb-0">
  <dt class="col-sm-4">Department</dt><dd class="col-sm-8"><?= e($s['department_name']) ?></dd>
  <dt class="col-sm-4">Prefix</dt><dd class="col-sm-8"><?= e($s['prefix']) ?></dd>
  <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= $s['is_active'] ? 'Open for new tickets' : 'Closed' ?></dd>
  <dt class="col-sm-4">Tickets</dt><dd class="col-sm-8"><?= (int) $c['n'] ?> total, <?= (int) $c['today'] ?> today</dd></dl></div></div>
<a class="btn btn-outline-secondary mt-3" href="index.php">Back</a> <a class="btn btn-outline-primary mt-3" href="form.php?id=<?= $id ?>">Edit</a>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
