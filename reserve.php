<?php
require 'db.php';
require_customer();
$car_id = (int)($_GET['car_id'] ?? $_POST['car_id'] ?? 0);
$st = $pdo->prepare('SELECT c.*, o.name AS office FROM Car c JOIN Office o ON o.office_id=c.office_id WHERE c.car_id=?');
$st->execute([$car_id]); $car = $st->fetch();
if (!$car) { flash('Car not found.', 'danger'); redirect('search.php'); }
$offices = $pdo->query('SELECT office_id, name, city FROM Office ORDER BY name')->fetchAll();

$err = '';
$start = $_POST['start_date'] ?? ($_GET['from'] ?? '');
$end   = $_POST['end_date']   ?? ($_GET['to'] ?? '');
$pick  = (int)($_POST['pickup_office_id'] ?? $car['office_id']);
$ret   = (int)($_POST['return_office_id'] ?? $car['office_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($start === '' || $end === '') $err = 'Please choose both dates.';
    elseif ($start < date('Y-m-d')) $err = 'The start date cannot be in the past.';
    elseif ($end < $start) $err = 'The end date must be on or after the start date.';
    elseif ($car['status'] === 'Out of service') $err = 'This car is out of service.';
    else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT car_id FROM Car WHERE car_id=? FOR UPDATE')->execute([$car_id]);
            $chk = $pdo->prepare("SELECT COUNT(*) FROM Reservation WHERE car_id=? AND status IN ('Reserved','Picked up') AND start_date<=? AND end_date>=?");
            $chk->execute([$car_id, $end, $start]);
            if ($chk->fetchColumn() > 0) { $pdo->rollBack(); $err = 'Sorry, this car is already reserved for these dates.'; }
            else {
                $days = (new DateTime($start))->diff(new DateTime($end))->days + 1;
                $cost = $days * $car['daily_rate'];
                $pdo->prepare('INSERT INTO Reservation (customer_id,car_id,pickup_office_id,return_office_id,start_date,end_date,status,total_cost)
                               VALUES (?,?,?,?,?,?,?,?)')->execute([customer_id(), $car_id, $pick, $ret, $start, $end, 'Reserved', $cost]);
                $pdo->commit();
                flash("Reservation confirmed: $days day(s), total " . number_format($cost, 2) . '. You can pay from the Payments page.');
                redirect('reservations.php');
            }
        } catch (PDOException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = 'Database error: ' . $ex->getMessage(); }
    }
}
require 'header.php';
?>
<h3>Reserve: <?= e($car['brand'] . ' ' . $car['model']) ?> (<?= e($car['plate_id']) ?>)</h3>
<p class="text-muted"><?= e($car['category']) ?> &middot; <?= e($car['year']) ?> &middot; <?= number_format($car['daily_rate'], 2) ?> per day</p>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="row g-3 bg-white p-3 border rounded">
  <input type="hidden" name="car_id" value="<?= e($car_id) ?>">
  <div class="col-md-6"><label class="form-label">Start date</label><input type="date" class="form-control" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= e($start) ?>" required></div>
  <div class="col-md-6"><label class="form-label">End date</label><input type="date" class="form-control" name="end_date" min="<?= date('Y-m-d') ?>" value="<?= e($end) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Pick-up office</label><select class="form-select" name="pickup_office_id">
    <?php foreach ($offices as $o): ?><option value="<?= e($o['office_id']) ?>" <?= $pick == $o['office_id'] ? 'selected' : '' ?>><?= e($o['name'] . ' - ' . $o['city']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Return office</label><select class="form-select" name="return_office_id">
    <?php foreach ($offices as $o): ?><option value="<?= e($o['office_id']) ?>" <?= $ret == $o['office_id'] ? 'selected' : '' ?>><?= e($o['name'] . ' - ' . $o['city']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><button class="btn btn-success">Confirm reservation</button> <a class="btn btn-outline-secondary" href="search.php">Back</a></div>
</form>
<?php require 'footer.php'; ?>
