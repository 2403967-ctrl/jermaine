<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'User details';
$id = (int) ($_GET['id'] ?? 0);
$st = $conn->prepare('SELECT * FROM users WHERE user_id = ?'); $st->bind_param('i', $id); $st->execute(); $u = $st->get_result()->fetch_assoc();
if (!$u) { flash('error', 'User not found.'); redirect('admin/users/index.php'); }
$st = $conn->prepare('SELECT COUNT(*) n FROM queue_tickets WHERE user_id = ?'); $st->bind_param('i', $id); $st->execute(); $tickets = (int) $st->get_result()->fetch_assoc()['n'];
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($u['full_name']) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body"><dl class="row mb-0">
  <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= e($u['email']) ?></dd>
  <dt class="col-sm-4">Role</dt><dd class="col-sm-8"><?= e(ucfirst($u['role'])) ?></dd>
  <dt class="col-sm-4">Student no.</dt><dd class="col-sm-8"><?= e($u['student_no'] ?: '—') ?></dd>
  <dt class="col-sm-4">Joined</dt><dd class="col-sm-8"><?= e(fmt_dt($u['created_at'])) ?></dd>
  <dt class="col-sm-4">Tickets taken</dt><dd class="col-sm-8"><?= $tickets ?></dd></dl></div></div>
<a class="btn btn-outline-secondary mt-3" href="index.php">Back</a> <a class="btn btn-outline-primary mt-3" href="form.php?id=<?= $id ?>">Edit</a>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
