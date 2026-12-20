<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Departments';
$q = trim($_GET['q'] ?? ''); $like = "%$q%";
$per = 10; $page = page_number(); $off = ($page - 1) * $per;
$sorts = ['department_id', 'department_name', 'location']; $sort = in_array($_GET['sort'] ?? '', $sorts, true) ? $_GET['sort'] : 'department_name';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$st = $conn->prepare('SELECT COUNT(*) n FROM departments WHERE department_name LIKE ? OR location LIKE ?');
$st->bind_param('ss', $like, $like); $st->execute(); $total = (int) $st->get_result()->fetch_assoc()['n'];
$st = $conn->prepare("SELECT * FROM departments WHERE department_name LIKE ? OR location LIKE ? ORDER BY $sort $dir LIMIT ? OFFSET ?");
$st->bind_param('ssii', $like, $like, $per, $off); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center"><h1 class="page-title h2">Departments</h1>
  <a class="btn btn-maroon" href="form.php">Add department</a></div>
<form class="row g-2 mb-3" method="get"><div class="col-md-5"><input class="form-control" name="q" placeholder="Search name or location" value="<?= e($q) ?>" aria-label="Search"></div>
  <div class="col-md-4"><button class="btn btn-maroon">Search</button> <a class="btn btn-outline-secondary" href="index.php">Clear</a></div></form>
<div class="table-responsive"><table class="table table-striped align-middle bg-white">
  <thead><tr><th><?= sort_link('department_id', 'ID', $sort, $dir) ?></th><th><?= sort_link('department_name', 'Name', $sort, $dir) ?></th><th><?= sort_link('location', 'Location', $sort, $dir) ?></th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int) $r['department_id'] ?></td><td><?= e($r['department_name']) ?></td><td><?= e($r['location']) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int) $r['department_id'] ?>">View</a>
      <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int) $r['department_id'] ?>">Edit</a>
      <form method="post" action="delete.php" class="d-inline" data-confirm="Delete department <?= e($r['department_name']) ?>?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['department_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">No departments found.</td></tr><?php endif; ?>
  </tbody></table></div>
<?= pager($total, $per, $page) ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
