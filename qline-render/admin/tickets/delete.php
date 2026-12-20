<?php
require_once dirname(__DIR__, 2) . '/includes/init.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('admin/tickets/index.php'); }
csrf_check();
$id = (int) ($_POST['id'] ?? 0);
$st = $conn->prepare('DELETE FROM queue_tickets WHERE ticket_id = ?'); $st->bind_param('i', $id); $st->execute();
flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'Ticket deleted.' : 'Ticket not found.');
redirect('admin/tickets/index.php');
