<?php
require_once __DIR__ . '/includes/init.php';
if (current_user()) { redirect(home_for_role(current_user()['role'])); }
$page_title = 'Log in';
$error = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $st = $conn->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ?');
        $st->bind_param('s', $email); $st->execute();
        $user = $st->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['name']    = $user['full_name'];
            $_SESSION['role']    = $user['role'];
            flash('success', 'Welcome, ' . $user['full_name'] . '.');
            redirect(home_for_role($user['role']));
        }
        $error = 'Incorrect email or password.';   // same message for both cases
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4">
  <div class="card"><div class="card-header">Log in to QLine</div><div class="card-body">
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" required value="<?= e($email) ?>" autocomplete="username">
        <div class="invalid-feedback">Enter your email.</div></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
        <div class="invalid-feedback">Enter your password.</div></div>
      <button class="btn btn-maroon w-100" type="submit">Log in</button>
    </form>
    <p class="mt-3 mb-0 small">No account yet? <a href="<?= url('register.php') ?>">Register as a student</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
