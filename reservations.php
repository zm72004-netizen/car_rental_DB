<?php
require 'db.php';
require_login();
$admin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['reservation_id'] ?? 0);
    $a  = $_POST['action'] ?? '';
    $st = $pdo->prepare('SELECT * FROM Reservation WHERE reservation_id=?'); $st->execute([$id]); $r = $st->fetch();
    if (!$r || (!$admin && $r['customer_id'] != customer_id())) { flash('Reservation not found.', 'danger'); redirect('reservations.php'); }
    try {
        $pdo->beginTransaction();
        if ($a === 'cancel' && $r['status'] === 'Reserved') {
            $pdo->prepare("UPDATE Reservation SET status='Cancelled' WHERE reservation_id=?")->execute([$id]);
            flash('Reservation cancelled.');
        } elseif ($a === 'pickup' && $admin && $r['status'] === 'Reserved') {
            $car = $pdo->prepare('SELECT status FROM Car WHERE car_id=? FOR UPDATE'); $car->execute([$r['car_id']]);
            if ($car->fetchColumn() !== 'Active') { throw new RuntimeException('The car is not available (it must be Active) for pick-up.'); }
            $pdo->prepare("UPDATE Reservation SET status='Picked up', picked_up_at=NOW() WHERE reservation_id=?")->execute([$id]);
            $pdo->prepare("UPDATE Car SET status='Rented' WHERE car_id=?")->execute([$r['car_id']]);
            flash('Car picked up. Car status is now Rented.');
        } elseif ($a === 'return' && $admin && $r['status'] === 'Picked up') {
            $pdo->prepare("UPDATE Reservation SET status='Returned', returned_at=NOW() WHERE reservation_id=?")->execute([$id]);
            $pdo->prepare("UPDATE Car SET status='Active', office_id=? WHERE car_id=?")->execute([$r['return_office_id'], $r['car_id']]);
            flash('Car returned. Car status is now Active and it belongs to the return office.');
        } else {
            throw new RuntimeException('This action is not allowed for the current reservation status.');
        }
        $pdo->commit();
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getMessage(), 'danger');
    }
    redirect('reservations.php');
}

$sql = "SELECT r.*, c.brand, c.model, c.plate_id, cu.first_name, cu.last_name,
               po.name AS pickup_office, ro.name AS return_office,
               COALESCE((SELECT SUM(p.amount) FROM Payment p WHERE p.reservation_id=r.reservation_id AND p.status='Paid'),0) AS paid
        FROM Reservation r
        JOIN Car c ON c.car_id=r.car_id
        JOIN Customer cu ON cu.customer_id=r.customer_id
        JOIN Office po ON po.office_id=r.pickup_office_id
        JOIN Office ro ON ro.office_id=r.return_office_id";
$p = [];
if (!$admin) { $sql .= ' WHERE r.customer_id=?'; $p[] = customer_id(); }
$sql .= ' ORDER BY r.start_date DESC, r.reservation_id DESC';
$st = $pdo->prepare($sql); $st->execute($p); $rows = $st->fetchAll();
$badge = ['Reserved'=>'primary','Picked up'=>'warning','Returned'=>'success','Cancelled'=>'secondary'];
require 'header.php';
?>
<h3><?= $admin ? 'All reservations' : 'My reservations' ?></h3>
<?php if (!$rows): ?><div class="alert alert-info">No reservations yet.</div><?php else: ?>
<div class="table-responsive"><table class="table table-bordered table-sm bg-white align-middle">
<thead class="table-dark"><tr><th>#</th><?php if ($admin): ?><th>Customer</th><?php endif; ?><th>Car</th><th>Dates</th><th>Pick-up</th><th>Return</th><th>Total</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e($r['reservation_id']) ?></td>
  <?php if ($admin): ?><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><?php endif; ?>
  <td><?= e($r['brand'] . ' ' . $r['model']) ?><br><small class="text-muted"><?= e($r['plate_id']) ?></small></td>
  <td><?= e($r['start_date']) ?> &rarr; <?= e($r['end_date']) ?></td>
  <td><?= e($r['pickup_office']) ?></td><td><?= e($r['return_office']) ?></td>
  <td><?= number_format($r['total_cost'], 2) ?></td><td><?= number_format($r['paid'], 2) ?></td>
  <td><span class="badge bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
  <td class="text-nowrap">
    <?php foreach ([['pickup','Reserved','Pick up','warning',true],['return','Picked up','Return','success',true],['cancel','Reserved','Cancel','outline-danger',false]] as [$act,$need,$label,$cls,$adminOnly]):
        if ($r['status'] !== $need || ($adminOnly && !$admin)) continue; ?>
      <form method="post" class="d-inline" <?= $act === 'cancel' ? 'onsubmit="return confirm(\'Cancel this reservation?\')"' : '' ?>>
        <input type="hidden" name="reservation_id" value="<?= e($r['reservation_id']) ?>"><input type="hidden" name="action" value="<?= $act ?>">
        <button class="btn btn-sm btn-<?= $cls ?>"><?= $label ?></button></form>
    <?php endforeach; ?>
    <?php if ($r['status'] !== 'Cancelled' && $r['paid'] < $r['total_cost']): ?><a class="btn btn-sm btn-primary" href="payments.php?reservation_id=<?= e($r['reservation_id']) ?>">Pay</a><?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require 'footer.php'; ?>
