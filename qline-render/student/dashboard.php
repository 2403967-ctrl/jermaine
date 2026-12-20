<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_role(['student']);
$page_title = 'My queue';
$uid = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid = (int) ($_POST['service_id'] ?? 0);
    if ($sid < 1) {
        flash('error', 'Choose a service first.');
    } else {
        try {
            $num = create_ticket($conn, $uid, $sid);
            flash('success', "Your ticket number is $num.");
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            flash('error', 'Could not create your ticket. Please try again.');
        }
    }
    redirect('student/dashboard.php');
}

$services = $conn->query("SELECT s.service_id, s.service_name, d.department_name FROM services s
   JOIN departments d ON d.department_id = s.department_id WHERE s.is_active = 1 ORDER BY d.department_name, s.service_name")->fetch_all(MYSQLI_ASSOC);

$st = $conn->prepare("SELECT t.*, s.service_name, d.department_name FROM queue_tickets t
   JOIN services s ON s.service_id = t.service_id JOIN departments d ON d.department_id = s.department_id
   WHERE t.user_id = ? AND t.status IN ('waiting','serving') ORDER BY t.created_at DESC");
$st->bind_param('i', $uid); $st->execute();
$active = $st->get_result()->fetch_all(MYSQLI_ASSOC);

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title h2">My queue</h1>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card"><div class="card-header">Get a ticket</div><div class="card-body">
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <label class="form-label" for="service_id">Service</label>
        <select class="form-select mb-3" id="service_id" name="service_id" required>
          <option value="">Choose a service</option>
          <?php $grp = ''; foreach ($services as $s):
            if ($grp !== $s['department_name']) { if ($grp !== '') echo '</optgroup>'; $grp = $s['department_name']; echo '<optgroup label="' . e($grp) . '">'; } ?>
            <option value="<?= (int) $s['service_id'] ?>"><?= e($s['service_name']) ?></option>
          <?php endforeach; if ($grp !== '') echo '</optgroup>'; ?>
        </select>
        <div class="invalid-feedback">Choose a service.</div>
        <button class="btn btn-maroon" type="submit">Get ticket</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-7">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h2 class="h5 mb-0">Active tickets</h2>
      <a class="btn btn-sm btn-outline-secondary" href="dashboard.php">Refresh</a>
    </div>
    <?php if (!$active): ?>
      <div class="alert alert-info">You have no active tickets. Choose a service to join the queue.</div>
    <?php endif; ?>
    <?php foreach ($active as $t): $ahead = $t['status'] === 'waiting' ? queue_position($conn, $t) : 0; ?>
      <div class="card mb-3"><div class="card-body d-flex flex-wrap justify-content-between align-items-center">
        <div>
          <div class="ticket-big"><?= e($t['ticket_number']) ?></div>
          <div class="fw-semibold"><?= e($t['service_name']) ?></div>
          <div class="small text-muted"><?= e($t['department_name']) ?> &middot; taken <?= e(fmt_dt($t['created_at'])) ?></div>
        </div>
        <div class="text-end">
          <?= status_badge($t['status']) ?>
          <div class="mt-2"><?= $t['status'] === 'serving' ? 'Please proceed to the window now.' : ($ahead === 0 ? 'You are next.' : $ahead . ' ahead of you') ?></div>
          <a class="btn btn-sm btn-outline-secondary mt-2" href="ticket.php?id=<?= (int) $t['ticket_id'] ?>">Details</a>
        </div>
      </div></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
