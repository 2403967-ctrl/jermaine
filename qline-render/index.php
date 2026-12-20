<?php
require_once __DIR__ . '/includes/init.php';
$page_title = 'Queue board';

$board = $conn->query("
  SELECT s.service_id, s.service_name, d.department_name,
    (SELECT t.ticket_number FROM queue_tickets t WHERE t.service_id = s.service_id AND t.status = 'serving'
       AND DATE(t.created_at) = CURDATE() ORDER BY t.called_at DESC LIMIT 1) AS now_serving,
    (SELECT COUNT(*) FROM queue_tickets t WHERE t.service_id = s.service_id AND t.status = 'waiting'
       AND DATE(t.created_at) = CURDATE()) AS waiting
  FROM services s JOIN departments d ON d.department_id = s.department_id
  WHERE s.is_active = 1 ORDER BY d.department_name, s.service_name")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/header.php';
?>
<meta http-equiv="refresh" content="30">
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
  <div>
    <h1 class="page-title h2 mb-1">Now serving</h1>
    <p class="text-muted mb-0">Live queue for the Registrar and Cashier windows. This page refreshes every 30 seconds.</p>
  </div>
  <?php if (!current_user()): ?>
    <a class="btn btn-maroon mt-2" href="<?= url('register.php') ?>">Create an account to get a ticket</a>
  <?php elseif (current_user()['role'] === 'student'): ?>
    <a class="btn btn-maroon mt-2" href="<?= url('student/dashboard.php') ?>">Get a ticket</a>
  <?php endif; ?>
</div>

<?php if (!$board): ?>
  <div class="alert alert-info">No services are open right now.</div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($board as $b): ?>
  <div class="col-12 col-md-6 col-lg-3">
    <div class="board-tile">
      <div class="svc"><?= e($b['service_name']) ?></div>
      <div class="dept"><?= e($b['department_name']) ?></div>
      <div class="board-number<?= $b['now_serving'] ? '' : ' idle' ?>"><?= e($b['now_serving'] ?: '---') ?></div>
      <div class="small text-muted"><?= (int) $b['waiting'] ?> waiting</div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
