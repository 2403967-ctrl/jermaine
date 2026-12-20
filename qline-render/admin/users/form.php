<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
$id = (int) ($_GET['id'] ?? 0); $editing = $id > 0;
$page_title = $editing ? 'Edit user' : 'Add user';
$data = ['student_no' => '', 'full_name' => '', 'email' => '', 'role' => 'staff'];
if ($editing) {
    $st = $conn->prepare('SELECT * FROM users WHERE user_id = ?'); $st->bind_param('i', $id); $st->execute();
    $data = $st->get_result()->fetch_assoc();
    if (!$data) { flash('error', 'User not found.'); redirect('admin/users/index.php'); }
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['student_no'] = trim($_POST['student_no'] ?? '');
    $data['full_name']  = trim($_POST['full_name'] ?? '');
    $data['email']      = strtolower(trim($_POST['email'] ?? ''));
    $data['role']       = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    if (strlen($data['full_name']) < 2 || strlen($data['full_name']) > 100) { $errors[] = 'Full name must be 2 to 100 characters.'; }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) { $errors[] = 'Enter a valid email address.'; }
    if (!in_array($data['role'], ['admin', 'staff', 'student'], true)) { $errors[] = 'Choose a role.'; }
    if ($data['student_no'] !== '' && !preg_match('/^[0-9A-Za-z-]{4,20}$/', $data['student_no'])) { $errors[] = 'Student number must be 4 to 20 letters, numbers or dashes.'; }
    if ($data['role'] === 'student' && $data['student_no'] === '') { $errors[] = 'Students need a student number.'; }
    if ((!$editing || $password !== '') && (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($editing && $id === (int) $_SESSION['user_id'] && $data['role'] !== 'admin') { $errors[] = 'You cannot remove your own admin role.'; }
    if (!$errors) {
        $st = $conn->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?'); $st->bind_param('si', $data['email'], $id); $st->execute();
        if ($st->get_result()->fetch_row()) { $errors[] = 'That email is already registered.'; }
    }
    if (!$errors) {
        $sn = $data['student_no'] === '' ? null : $data['student_no'];
        if ($editing) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $st = $conn->prepare('UPDATE users SET student_no = ?, full_name = ?, email = ?, role = ?, password_hash = ? WHERE user_id = ?');
                $st->bind_param('sssssi', $sn, $data['full_name'], $data['email'], $data['role'], $hash, $id);
            } else {
                $st = $conn->prepare('UPDATE users SET student_no = ?, full_name = ?, email = ?, role = ? WHERE user_id = ?');
                $st->bind_param('ssssi', $sn, $data['full_name'], $data['email'], $data['role'], $id);
            }
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $st = $conn->prepare('INSERT INTO users (student_no, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $st->bind_param('sssss', $sn, $data['full_name'], $data['email'], $hash, $data['role']);
        }
        $st->execute();
        flash('success', $editing ? 'User updated.' : 'User added.');
        redirect('admin/users/index.php');
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<h1 class="page-title h2"><?= e($page_title) ?></h1>
<div class="card" style="max-width:560px"><div class="card-body">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="full_name">Full name</label>
      <input class="form-control" id="full_name" name="full_name" required minlength="2" maxlength="100" value="<?= e($data['full_name']) ?>"><div class="invalid-feedback">Enter a full name.</div></div>
    <div class="mb-3"><label class="form-label" for="email">Email</label>
      <input class="form-control" type="email" id="email" name="email" required maxlength="100" value="<?= e($data['email']) ?>"><div class="invalid-feedback">Enter a valid email.</div></div>
    <div class="mb-3"><label class="form-label" for="student_no">Student number</label>
      <input class="form-control" id="student_no" name="student_no" maxlength="20" value="<?= e($data['student_no']) ?>"><div class="form-text">Required for students, optional for staff and admins.</div></div>
    <div class="mb-3"><label class="form-label" for="role">Role</label>
      <select class="form-select" id="role" name="role" required>
      <?php foreach (['admin', 'staff', 'student'] as $r): ?><option value="<?= $r ?>" <?= $data['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label" for="password"><?= $editing ? 'New password' : 'Password' ?></label>
      <input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
      <div class="form-text"><?= $editing ? 'Leave blank to keep the current password. ' : '' ?>At least 8 characters, with a letter and a number.</div></div>
    <button class="btn btn-maroon">Save user</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
  </form>
</div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
