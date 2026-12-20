<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Dashboard';

$one = fn(string $sql) => $conn->query($sql)->fetch_assoc();
$counts = $one("SELECT (SELECT COUNT(*) FROM users) users, (SELECT COUNT(*) FROM departments) departments,
                       (SELECT COUNT(*) FROM services) services, (SELECT COUNT(*) FROM queue_tickets) tickets");
$today = $one("SELECT COUNT(*) total, SUM(status='waiting') waiting, SUM(status='serving') serving, SUM(status='done') done,
                      SUM(status IN ('cancelled','skipped')) dropped,
                      ROUND(AVG(CASE WHEN called_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, created_at, called_at) END)) avg_wait
               FROM queue_tickets WHERE DATE(created_at) = CURDATE()");
$perDept = $conn->query("SELECT d.department_name, COUNT(t.ticket_id) n FROM departments d
   LEFT JOIN services s ON s.department_id = d.department_id
   LEFT JOIN queue_tickets t ON t.service_id = s.service_id AND DATE(t.created_at) = CURDATE()
   GROUP BY d.department_id, d.department_name ORDER BY d.department_name")->fetch_all(MYSQLI_ASSOC);
$perSvc = $conn->query("SELECT s.service_name, COUNT(t.ticket_id) n FROM services s
   LEFT JOIN queue_tickets t ON t.service_id = s.service_id AND DATE(t.created_at) = CURDATE()
   GROUP BY s.service_id, s.service_name ORDER BY n DESC")->fetch_all(MYSQLI_ASSOC);
$recent = $conn->query("SELECT t.ticket_id, t.ticket_number, t.status, t.created_at, u.full_name, s.service_name
   FROM queue_tickets t JOIN users u ON u.user_id = t.user_id JOIN services s ON s.service_id = t.service_id
   ORDER BY t.created_at DESC, t.ticket_id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$maxD = max(1, ...array_column($perDept, 'n') ?: [1]); $maxS = max(1, ...array_column($perSvc, 'n') ?: [1]);

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title h2">Dashboard</h1>
<div class="row g-3 mb-4">
  <?php foreach ([['Tickets today', $today['total']], ['Waiting', $today['waiting']], ['Being served', $today['serving']],
                  ['Done', $today['done']], ['Cancelled or skipped', $today['dropped']],
                  ['Average wait (min)', $today['avg_wait'] ?? '-']] as [$label, $val]): ?>
    <div class="col-6 col-md-4 col-lg-2"><div class="card"><div class="card-body">
      <div class="stat"><?= e($val ?? 0) ?></div><div class="small text-muted"><?= e($label) ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-6"><div class="card"><div class="card-header">Tickets today by department</div><div class="card-body">
    <?php foreach ($perDept as $r): ?>
      <div class="mb-2"><div class="d-flex justify-content-between small"><span><?= e($r['department_name']) ?></span><span><?= (int) $r['n'] ?></span></div>
      <div class="bar-track"><div class="bar-fill" style="width:<?= round($r['n'] / $maxD * 100) ?>%"></div></div></div>
    <?php endforeach; ?>
    <hr><div class="small text-muted mb-2">By service</div>
    <?php foreach ($perSvc as $r): ?>
      <div class="mb-2"><div class="d-flex justify-content-between small"><span><?= e($r['service_name']) ?></span><span><?= (int) $r['n'] ?></span></div>
      <div class="bar-track"><div class="bar-fill" style="width:<?= round($r['n'] / $maxS * 100) ?>%"></div></div></div>
    <?php endforeach; ?>
  </div></div></div>
  <div class="col-lg-6">
    <div class="card mb-4"><div class="card-header">Recent tickets</div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Ticket</th><th>Student</th><th>Service</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($recent as $r): ?>
        <tr><td><a href="tickets/view.php?id=<?= (int) $r['ticket_id'] ?>"><?= e($r['ticket_number']) ?></a></td><td><?= e($r['full_name']) ?></td><td><?= e($r['service_name']) ?></td><td><?= status_badge($r['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
    <div class="card"><div class="card-header">System totals</div><div class="card-body small">
      <?= (int) $counts['users'] ?> users &middot; <?= (int) $counts['departments'] ?> departments &middot;
      <?= (int) $counts['services'] ?> services &middot; <?= (int) $counts['tickets'] ?> tickets all time
    </div></div>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
