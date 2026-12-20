<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Department details';
$id = (int) ($_GET['id'] ?? 0);
$st = $conn->prepare('SELECT * FROM departments WHERE department_id = ?'); $st->bind_param('i', $id); $st->execute();
$d = $st->get_result()->fetch_assoc();
if (!$d) { flash('error', 'Department not found.'); redirect('admin/departments/index.php'); }
$st = $conn->prepare('SELECT * FROM services WHERE department_id = ? ORDER BY service_name'); $st->bind_param('i', $id); $st->execute();
$svc = $st->get_result()->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($d['department_name']) ?></h1>
<p class="text-muted">Location: <?= e($d['location'] ?: 'Not set') ?></p>
<div class="card" style="max-width:640px"><div class="card-header">Services in this department</div>
  <ul class="list-group list-group-flush">
  <?php foreach ($svc as $s): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($s['prefix']) ?> &ndash; <?= e($s['service_name']) ?></span><span><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></li>
  <?php endforeach; if (!$svc): ?><li class="list-group-item text-muted">No services yet.</li><?php endif; ?></ul></div>
<a class="btn btn-outline-secondary mt-3" href="index.php">Back</a> <a class="btn btn-outline-primary mt-3" href="form.php?id=<?= $id ?>">Edit</a>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
