<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Services';
$q = trim($_GET['q'] ?? ''); $like = "%$q%"; $dept = (int) ($_GET['department'] ?? 0);
$per = 10; $page = page_number(); $off = ($page - 1) * $per;
$sorts = ['service_id' => 's.service_id', 'service_name' => 's.service_name', 'department_name' => 'd.department_name', 'prefix' => 's.prefix'];
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'department_name';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$depts = $conn->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetch_all(MYSQLI_ASSOC);

$st = $conn->prepare('SELECT COUNT(*) n FROM services s WHERE s.service_name LIKE ? AND (? = 0 OR s.department_id = ?)');
$st->bind_param('sii', $like, $dept, $dept); $st->execute(); $total = (int) $st->get_result()->fetch_assoc()['n'];
$st = $conn->prepare("SELECT s.*, d.department_name FROM services s JOIN departments d ON d.department_id = s.department_id
   WHERE s.service_name LIKE ? AND (? = 0 OR s.department_id = ?) ORDER BY {$sorts[$sort]} $dir LIMIT ? OFFSET ?");
$st->bind_param('siiii', $like, $dept, $dept, $per, $off); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center"><h1 class="page-title h2">Services</h1><a class="btn btn-maroon" href="form.php">Add service</a></div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="Search service name" value="<?= e($q) ?>" aria-label="Search"></div>
  <div class="col-md-3"><select class="form-select" name="department" aria-label="Department"><option value="0">All departments</option>
    <?php foreach ($depts as $d): ?><option value="<?= (int) $d['department_id'] ?>" <?= $dept === (int) $d['department_id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><button class="btn btn-maroon">Search</button> <a class="btn btn-outline-secondary" href="index.php">Clear</a></div></form>
<div class="table-responsive"><table class="table table-striped align-middle bg-white">
  <thead><tr><th><?= sort_link('service_id', 'ID', $sort, $dir) ?></th><th><?= sort_link('service_name', 'Service', $sort, $dir) ?></th><th><?= sort_link('department_name', 'Department', $sort, $dir) ?></th><th><?= sort_link('prefix', 'Prefix', $sort, $dir) ?></th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int) $r['service_id'] ?></td><td><?= e($r['service_name']) ?></td><td><?= e($r['department_name']) ?></td><td><?= e($r['prefix']) ?></td>
    <td><?= $r['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int) $r['service_id'] ?>">View</a>
      <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int) $r['service_id'] ?>">Edit</a>
      <form method="post" action="delete.php" class="d-inline" data-confirm="Delete service <?= e($r['service_name']) ?>?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['service_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No services found.</td></tr><?php endif; ?>
  </tbody></table></div>
<?= pager($total, $per, $page) ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
