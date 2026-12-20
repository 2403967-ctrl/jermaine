<?php $nav_user = current_user(); $page_title = $page_title ?? 'QLine'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> | QLine</title>
  <link href="<?= url('assets/css/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark qline-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= url($nav_user ? home_for_role($nav_user['role']) : 'index.php') ?>">Q<span>Line</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>">Queue board</a></li>
        <?php if ($nav_user && $nav_user['role'] === 'student'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('student/dashboard.php') ?>">My queue</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('student/my_tickets.php') ?>">My tickets</a></li>
        <?php elseif ($nav_user && $nav_user['role'] === 'staff'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('staff/queue.php') ?>">Service window</a></li>
        <?php elseif ($nav_user && $nav_user['role'] === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('staff/queue.php') ?>">Service window</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('admin/tickets/index.php') ?>">Tickets</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('admin/services/index.php') ?>">Services</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('admin/departments/index.php') ?>">Departments</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('admin/users/index.php') ?>">Users</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if ($nav_user): ?>
          <li class="nav-item"><span class="navbar-text me-3"><?= e($nav_user['name']) ?> (<?= e($nav_user['role']) ?>)</span></li>
          <li class="nav-item"><a class="btn btn-sm btn-gold" href="<?= url('logout.php') ?>">Log out</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Log in</a></li>
          <li class="nav-item"><a class="btn btn-sm btn-gold" href="<?= url('register.php') ?>">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4 flex-grow-1">
<?php render_flash(); ?>
