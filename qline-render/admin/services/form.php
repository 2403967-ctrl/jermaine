<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$id = (int) ($_GET['id'] ?? 0); $editing = $id > 0;
$page_title = $editing ? 'Edit service' : 'Add service';
$data = ['department_id' => 0, 'service_name' => '', 'prefix' => '', 'is_active' => 1];
$depts = $conn->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetch_all(MYSQLI_ASSOC);

if ($editing) {
    $st = $conn->prepare('SELECT * FROM services WHERE service_id = ?'); $st->bind_param('i', $id); $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) { flash('error', 'Service not found.'); redirect('admin/services/index.php'); }
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['department_id'] = (int) ($_POST['department_id'] ?? 0);
    $data['service_name']  = trim($_POST['service_name'] ?? '');
    $data['prefix']        = strtoupper(trim($_POST['prefix'] ?? ''));
    $data['is_active']     = isset($_POST['is_active']) ? 1 : 0;
    if (!in_array($data['department_id'], array_map('intval', array_column($depts, 'department_id')), true)) { $errors[] = 'Choose a department.'; }
    if ($data['service_name'] === '' || strlen($data['service_name']) > 100) { $errors[] = 'Service name is required (up to 100 characters).'; }
    if (!preg_match('/^[A-Z]$/', $data['prefix'])) { $errors[] = 'Prefix must be a single letter (A to Z).'; }
    if (!$errors) {
        if ($editing) {
            $st = $conn->prepare('UPDATE services SET department_id = ?, service_name = ?, prefix = ?, is_active = ? WHERE service_id = ?');
            $st->bind_param('issii', $data['department_id'], $data['service_name'], $data['prefix'], $data['is_active'], $id);
        } else {
            $st = $conn->prepare('INSERT INTO services (department_id, service_name, prefix, is_active) VALUES (?, ?, ?, ?)');
            $st->bind_param('issi', $data['department_id'], $data['service_name'], $data['prefix'], $data['is_active']);
        }
        $st->execute();
        flash('success', $editing ? 'Service updated.' : 'Service added.');
        redirect('admin/services/index.php');
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($page_title) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="department_id">Department</label>
      <select class="form-select" id="department_id" name="department_id" required><option value="">Choose a department</option>
      <?php foreach ($depts as $d): ?><option value="<?= (int) $d['department_id'] ?>" <?= (int) $data['department_id'] === (int) $d['department_id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select>
      <div class="invalid-feedback">Choose a department.</div></div>
    <div class="mb-3"><label class="form-label" for="service_name">Service name</label>
      <input class="form-control" id="service_name" name="service_name" required maxlength="100" value="<?= e($data['service_name']) ?>">
      <div class="invalid-feedback">Enter a service name.</div></div>
    <div class="mb-3"><label class="form-label" for="prefix">Ticket prefix</label>
      <input class="form-control" id="prefix" name="prefix" required maxlength="1" pattern="[A-Za-z]" style="max-width:100px" value="<?= e($data['prefix']) ?>">
      <div class="form-text">One letter. Tickets look like R001 or C014.</div><div class="invalid-feedback">Enter one letter.</div></div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $data['is_active'] ? 'checked' : '' ?>>
      <label class="form-check-label" for="is_active">Open for new tickets</label></div>
    <button class="btn btn-maroon">Save service</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
  </form>
</div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
