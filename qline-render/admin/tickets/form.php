<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$id = (int) ($_GET['id'] ?? 0); $editing = $id > 0;
$page_title = $editing ? 'Edit ticket' : 'Add ticket';
$valid = ['waiting', 'serving', 'done', 'cancelled', 'skipped'];
$students = $conn->query("SELECT user_id, full_name, student_no FROM users WHERE role = 'student' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);
$services = $conn->query('SELECT s.service_id, s.service_name, d.department_name FROM services s JOIN departments d ON d.department_id = s.department_id ORDER BY d.department_name, s.service_name')->fetch_all(MYSQLI_ASSOC);
$data = ['ticket_number' => '', 'user_id' => 0, 'service_id' => 0, 'status' => 'waiting'];
if ($editing) {
    $st = $conn->prepare('SELECT * FROM queue_tickets WHERE ticket_id = ?'); $st->bind_param('i', $id); $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) { flash('error', 'Ticket not found.'); redirect('admin/tickets/index.php'); }
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['user_id']    = (int) ($_POST['user_id'] ?? 0);
    $data['service_id'] = (int) ($_POST['service_id'] ?? 0);
    $data['status']     = $_POST['status'] ?? 'waiting';
    if (!in_array($data['user_id'], array_map('intval', array_column($students, 'user_id')), true)) { $errors[] = 'Choose a student.'; }
    if (!in_array($data['service_id'], array_map('intval', array_column($services, 'service_id')), true)) { $errors[] = 'Choose a service.'; }
    if (!in_array($data['status'], $valid, true)) { $errors[] = 'Choose a valid status.'; }
    if (!$errors) {
        try {
            if ($editing) {
                $st = $conn->prepare('UPDATE queue_tickets SET user_id = ?, service_id = ?, status = ? WHERE ticket_id = ?');
                $st->bind_param('iisi', $data['user_id'], $data['service_id'], $data['status'], $id); $st->execute();
                flash('success', 'Ticket updated.');
            } else {
                $num = create_ticket($conn, $data['user_id'], $data['service_id']);
                flash('success', "Ticket $num added.");
            }
            redirect('admin/tickets/index.php');
        } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($page_title) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
    <?php if ($editing): ?><p class="mb-3">Ticket number: <strong><?= e($data['ticket_number']) ?></strong></p><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="user_id">Student</label>
      <select class="form-select" id="user_id" name="user_id" required><option value="">Choose a student</option>
      <?php foreach ($students as $s): ?><option value="<?= (int) $s['user_id'] ?>" <?= (int) $data['user_id'] === (int) $s['user_id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?> (<?= e($s['student_no']) ?>)</option><?php endforeach; ?></select>
      <div class="invalid-feedback">Choose a student.</div></div>
    <div class="mb-3"><label class="form-label" for="service_id">Service</label>
      <select class="form-select" id="service_id" name="service_id" required><option value="">Choose a service</option>
      <?php foreach ($services as $s): ?><option value="<?= (int) $s['service_id'] ?>" <?= (int) $data['service_id'] === (int) $s['service_id'] ? 'selected' : '' ?>><?= e($s['department_name']) ?> - <?= e($s['service_name']) ?></option><?php endforeach; ?></select>
      <div class="invalid-feedback">Choose a service.</div></div>
    <?php if ($editing): ?>
    <div class="mb-3"><label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status"><?php foreach ($valid as $v): ?><option value="<?= $v ?>" <?= $data['status'] === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
    <?php else: ?><input type="hidden" name="status" value="waiting"><div class="form-text mb-3">The ticket number is generated automatically.</div><?php endif; ?>
    <button class="btn btn-maroon">Save ticket</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
  </form>
</div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
