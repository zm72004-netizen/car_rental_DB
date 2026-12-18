<?php
require 'db.php';
require_login();
$admin = is_admin();
$METHODS = ['Cash', 'Credit card', 'Debit card', 'Online'];

// Reservations that still have a balance (own ones for customers, all for admin)
$sqlRes = "SELECT r.reservation_id, r.total_cost, c.brand, c.model, cu.first_name, cu.last_name,
                  r.total_cost - COALESCE((SELECT SUM(p.amount) FROM Payment p WHERE p.reservation_id=r.reservation_id AND p.status='Paid'),0) AS balance
           FROM Reservation r JOIN Car c ON c.car_id=r.car_id JOIN Customer cu ON cu.customer_id=r.customer_id
           WHERE r.status <> 'Cancelled'" . ($admin ? '' : ' AND r.customer_id = ?') . ' HAVING balance > 0 ORDER BY r.reservation_id';
$st = $pdo->prepare($sqlRes); $st->execute($admin ? [] : [customer_id()]); $open = $st->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid = (int)$_POST['reservation_id']; $amount = round((float)$_POST['amount'], 2);
    $method = in_array($_POST['method'], $METHODS) ? $_POST['method'] : 'Cash';
    $match = array_values(array_filter($open, fn($o) => $o['reservation_id'] == $rid));
    if (!$match) flash('This reservation is not payable.', 'danger');
    elseif ($amount <= 0) flash('Amount must be greater than zero.', 'danger');
    elseif ($amount > $match[0]['balance'] + 0.001) flash('Amount is more than the remaining balance (' . number_format($match[0]['balance'], 2) . ').', 'danger');
    else {
        $pdo->prepare("INSERT INTO Payment (reservation_id, amount, payment_date, method, status) VALUES (?,?,CURDATE(),?,'Paid')")->execute([$rid, $amount, $method]);
        flash('Payment recorded.');
    }
    redirect('payments.php');
}

$sql = "SELECT p.payment_id, p.reservation_id, CONCAT(cu.first_name,' ',cu.last_name) AS customer, CONCAT(c.brand,' ',c.model) AS car,
               p.amount, p.payment_date, p.method, p.status
        FROM Payment p JOIN Reservation r ON r.reservation_id=p.reservation_id
        JOIN Customer cu ON cu.customer_id=r.customer_id JOIN Car c ON c.car_id=r.car_id"
     . ($admin ? '' : ' WHERE r.customer_id = ?') . ' ORDER BY p.payment_date DESC, p.payment_id DESC';
$st = $pdo->prepare($sql); $st->execute($admin ? [] : [customer_id()]); $pays = $st->fetchAll();
$sel = (int)($_GET['reservation_id'] ?? 0);
require 'header.php';
?>
<h3>Make a payment</h3>
<?php if (!$open): ?><div class="alert alert-info">No reservations with an outstanding balance.</div><?php else: ?>
<form method="post" class="row g-2 bg-white p-3 border rounded mb-4">
  <div class="col-md-5"><label class="form-label">Reservation</label><select class="form-select" name="reservation_id">
    <?php foreach ($open as $o): ?><option value="<?= e($o['reservation_id']) ?>" <?= $sel == $o['reservation_id'] ? 'selected' : '' ?>>
      #<?= e($o['reservation_id']) ?> - <?= e($o['brand'] . ' ' . $o['model']) ?><?= $admin ? ' - ' . e($o['first_name'] . ' ' . $o['last_name']) : '' ?> (balance <?= number_format($o['balance'], 2) ?>)</option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" class="form-control" name="amount" required></div>
  <div class="col-md-3"><label class="form-label">Method</label><select class="form-select" name="method"><?php foreach ($METHODS as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary">Pay</button></div>
</form>
<?php endif; ?>
<h4>Payment history</h4>
<?php render_table($pays, ['amount']); ?>
<?php require 'footer.php'; ?>
