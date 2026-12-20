<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$id = (int) ($_GET['id'] ?? 0); $editing = $id > 0;
$page_title = $editing ? 'Edit department' : 'Add department';
$data = ['department_name' => '', 'location' => ''];

if ($editing) {
    $st = $conn->prepare('SELECT * FROM departments WHERE department_id = ?'); $st->bind_param('i', $id); $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) { flash('error', 'Department not found.'); redirect('admin/departments/index.php'); }
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['department_name'] = trim($_POST['department_name'] ?? ''); $data['location'] = trim($_POST['location'] ?? '');
    if ($data['department_name'] === '' || strlen($data['department_name']) > 80) { $errors[] = 'Department name is required (up to 80 characters).'; }
    if (strlen($data['location']) > 100) { $errors[] = 'Location can be up to 100 characters.'; }
    if (!$errors) {
        $st = $conn->prepare('SELECT department_id FROM departments WHERE department_name = ? AND department_id <> ?');
        $st->bind_param('si', $data['department_name'], $id); $st->execute();
        if ($st->get_result()->fetch_row()) { $errors[] = 'A department with that name already exists.'; }
    }
    if (!$errors) {
        if ($editing) {
            $st = $conn->prepare('UPDATE departments SET department_name = ?, location = ? WHERE department_id = ?');
            $st->bind_param('ssi', $data['department_name'], $data['location'], $id);
        } else {
            $st = $conn->prepare('INSERT INTO departments (department_name, location) VALUES (?, ?)');
            $st->bind_param('ss', $data['department_name'], $data['location']);
        }
        $st->execute();
        flash('success', $editing ? 'Department updated.' : 'Department added.');
        redirect('admin/departments/index.php');
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($page_title) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="department_name">Department name</label>
      <input class="form-control" id="department_name" name="department_name" required maxlength="80" value="<?= e($data['department_name']) ?>">
      <div class="invalid-feedback">Enter a department name.</div></div>
    <div class="mb-3"><label class="form-label" for="location">Location</label>
      <input class="form-control" id="location" name="location" maxlength="100" value="<?= e($data['location']) ?>"></div>
    <button class="btn btn-maroon">Save department</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
  </form>
</div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
