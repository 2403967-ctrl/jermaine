<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) { redirect(home_for_role(current_user()['role'])); }
$page_title = 'Register';
$errors = []; $old = ['student_no' => '', 'full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['student_no'] = trim($_POST['student_no'] ?? '');
    $old['full_name']  = trim($_POST['full_name'] ?? '');
    $old['email']      = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[0-9A-Za-z-]{4,20}$/', $old['student_no'])) { $errors[] = 'Student number must be 4 to 20 letters, numbers or dashes.'; }
    if (strlen($old['full_name']) < 2 || strlen($old['full_name']) > 100) { $errors[] = 'Full name must be 2 to 100 characters.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) { $errors[] = 'Enter a valid email address.'; }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) { $errors[] = 'Passwords do not match.'; }

    if (!$errors) {
        $st = $conn->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->bind_param('s', $old['email']); $st->execute();
        if ($st->get_result()->fetch_row()) { $errors[] = 'That email is already registered.'; }
    }
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $st = $conn->prepare("INSERT INTO users (student_no, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'student')");
        $st->bind_param('ssss', $old['student_no'], $old['full_name'], $old['email'], $hash);
        $st->execute();
        flash('success', 'Account created. You can log in now.');
        redirect('login.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5">
  <div class="card"><div class="card-header">Create a student account</div><div class="card-body">
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="student_no">Student number</label>
        <input class="form-control" id="student_no" name="student_no" required maxlength="20" pattern="[0-9A-Za-z\-]{4,20}" value="<?= e($old['student_no']) ?>">
        <div class="invalid-feedback">Enter your student number (4 to 20 characters).</div></div>
      <div class="mb-3"><label class="form-label" for="full_name">Full name</label>
        <input class="form-control" id="full_name" name="full_name" required minlength="2" maxlength="100" value="<?= e($old['full_name']) ?>">
        <div class="invalid-feedback">Enter your full name.</div></div>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" required maxlength="100" value="<?= e($old['email']) ?>">
        <div class="invalid-feedback">Enter a valid email address.</div></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        <div class="form-text">At least 8 characters, with a letter and a number.</div></div>
      <div class="mb-3"><label class="form-label" for="confirm">Confirm password</label>
        <input class="form-control" type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
      <button class="btn btn-maroon w-100" type="submit">Create account</button>
    </form>
    <p class="mt-3 mb-0 small">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
