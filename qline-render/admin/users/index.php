<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$page_title = 'Users';
$q = trim($_GET['q'] ?? ''); $like = "%$q%"; $role = $_GET['role'] ?? '';
$roleFilter = in_array($role, ['admin', 'staff', 'student'], true) ? $role : '';
$per = 10; $page = page_number(); $off = ($page - 1) * $per;
$sorts = ['user_id', 'full_name', 'email', 'role', 'created_at'];
$sort = in_array($_GET['sort'] ?? '', $sorts, true) ? $_GET['sort'] : 'user_id';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$st = $conn->prepare("SELECT COUNT(*) n FROM users WHERE (full_name LIKE ? OR email LIKE ? OR student_no LIKE ?) AND (? = '' OR role = ?)");
$st->bind_param('sssss', $like, $like, $like, $roleFilter, $roleFilter); $st->execute(); $total = (int) $st->get_result()->fetch_assoc()['n'];
$st = $conn->prepare("SELECT * FROM users WHERE (full_name LIKE ? OR email LIKE ? OR student_no LIKE ?) AND (? = '' OR role = ?) ORDER BY $sort $dir LIMIT ? OFFSET ?");
$st->bind_param('sssssii', $like, $like, $like, $roleFilter, $roleFilter, $per, $off); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center"><h1 class="page-title h2">Users</h1><a class="btn btn-maroon" href="form.php">Add user</a></div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="Search name, email or student number" value="<?= e($q) ?>" aria-label="Search"></div>
  <div class="col-md-3"><select class="form-select" name="role" aria-label="Role"><option value="">All roles</option>
    <?php foreach (['admin', 'staff', 'student'] as $r): ?><option value="<?= $r ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><button class="btn btn-maroon">Search</button> <a class="btn btn-outline-secondary" href="index.php">Clear</a></div></form>
<div class="table-responsive"><table class="table table-striped align-middle bg-white">
  <thead><tr><th><?= sort_link('user_id', 'ID', $sort, $dir) ?></th><th><?= sort_link('full_name', 'Name', $sort, $dir) ?></th><th>Student no.</th><th><?= sort_link('email', 'Email', $sort, $dir) ?></th><th><?= sort_link('role', 'Role', $sort, $dir) ?></th><th><?= sort_link('created_at', 'Joined', $sort, $dir) ?></th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int) $r['user_id'] ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['student_no'] ?: '—') ?></td><td><?= e($r['email']) ?></td><td><?= e(ucfirst($r['role'])) ?></td><td><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int) $r['user_id'] ?>">View</a>
      <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= (int) $r['user_id'] ?>">Edit</a>
      <?php if ((int) $r['user_id'] !== (int) $_SESSION['user_id']): ?>
      <form method="post" action="delete.php" class="d-inline" data-confirm="Delete user <?= e($r['full_name']) ?>?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $r['user_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
  </tbody></table></div>
<?= pager($total, $per, $page) ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
