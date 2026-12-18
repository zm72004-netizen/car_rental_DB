<?php
require 'db.php';
require_admin();
$r = (int)($_GET['r'] ?? 1);
$first = date('Y-m-01'); $last = date('Y-m-t');
$from = $_GET['from'] ?? $first; $to = $_GET['to'] ?? $last;
$day  = $_GET['day'] ?? date('Y-m-d');
$cust = (int)($_GET['customer_id'] ?? 0);
$customers = $pdo->query("SELECT customer_id, CONCAT(first_name,' ',last_name,' (',email,')') AS label FROM Customer ORDER BY first_name")->fetchAll();
$titles = [1 => 'Reservations in a period', 2 => 'Status of all cars on a day', 3 => 'Reservations of a customer', 4 => 'Daily payments in a period'];
$rows = []; $money = []; $ran = isset($_GET['run']);

if ($ran) {
    if ($r === 1) {
        // All reservations overlapping the period, with full car + customer information
        $st = $pdo->prepare("SELECT r.reservation_id, r.start_date, r.end_date, r.status, r.total_cost,
                c.plate_id, c.brand, c.model, c.year, c.color, c.category, c.transmission, c.fuel_type, c.seats, c.daily_rate,
                cu.customer_id, cu.first_name, cu.last_name, cu.email, cu.phone, cu.license_no, cu.country
            FROM Reservation r JOIN Car c ON c.car_id=r.car_id JOIN Customer cu ON cu.customer_id=r.customer_id
            WHERE r.start_date <= ? AND r.end_date >= ? ORDER BY r.start_date, r.reservation_id");
        $st->execute([$to, $from]); $money = ['total_cost', 'daily_rate'];
    } elseif ($r === 2) {
        // Status of every car on the chosen day (latest history record starting on or before that day)
        $st = $pdo->prepare("SELECT c.car_id, c.plate_id, c.brand, c.model, c.year, o.name AS office, h.status AS status_on_day
            FROM Car c JOIN Office o ON o.office_id=c.office_id
            JOIN Car_Status_History h ON h.history_id = (SELECT h2.history_id FROM Car_Status_History h2
                 WHERE h2.car_id=c.car_id AND h2.start_date <= ? ORDER BY h2.start_date DESC, h2.history_id DESC LIMIT 1)
            ORDER BY c.car_id");
        $st->execute([$day]);
    } elseif ($r === 3) {
        $st = $pdo->prepare("SELECT cu.customer_id, cu.first_name, cu.last_name, cu.email, cu.phone, cu.license_no,
                r.reservation_id, c.brand, c.model, c.plate_id, r.start_date, r.end_date, r.status, r.total_cost
            FROM Customer cu JOIN Reservation r ON r.customer_id=cu.customer_id JOIN Car c ON c.car_id=r.car_id
            WHERE cu.customer_id=? ORDER BY r.start_date");
        $st->execute([$cust]); $money = ['total_cost'];
    } else {
        $st = $pdo->prepare("SELECT payment_date, COUNT(*) AS payments_count, SUM(amount) AS daily_total
            FROM Payment WHERE status='Paid' AND payment_date BETWEEN ? AND ? GROUP BY payment_date ORDER BY payment_date");
        $st->execute([$from, $to]); $money = ['daily_total'];
    }
    $rows = $st->fetchAll();
}
require 'header.php';
?>
<h3>Reports</h3>
<ul class="nav nav-tabs mb-3">
<?php foreach ($titles as $i => $t): ?><li class="nav-item"><a class="nav-link <?= $r === $i ? 'active' : '' ?>" href="reports.php?r=<?= $i ?>"><?= $i ?>. <?= e($t) ?></a></li><?php endforeach; ?>
</ul>
<form method="get" class="row g-2 bg-white p-3 border rounded mb-3">
  <input type="hidden" name="r" value="<?= $r ?>"><input type="hidden" name="run" value="1">
  <?php if ($r === 1 || $r === 4): ?>
    <div class="col-md-3"><label class="form-label">From</label><input type="date" class="form-control" name="from" value="<?= e($from) ?>" required></div>
    <div class="col-md-3"><label class="form-label">To</label><input type="date" class="form-control" name="to" value="<?= e($to) ?>" required></div>
  <?php elseif ($r === 2): ?>
    <div class="col-md-3"><label class="form-label">Day</label><input type="date" class="form-control" name="day" value="<?= e($day) ?>" required></div>
  <?php else: ?>
    <div class="col-md-6"><label class="form-label">Customer</label><select class="form-select" name="customer_id" required>
      <?php foreach ($customers as $c): ?><option value="<?= e($c['customer_id']) ?>" <?= $cust == $c['customer_id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary">Show report</button></div>
</form>
<?php if ($ran): ?>
  <h5><?= e($titles[$r]) ?></h5>
  <?php render_table($rows, $money); ?>
  <?php if ($r === 4 && $rows): ?><p class="fw-bold">Grand total: <?= number_format(array_sum(array_column($rows, 'daily_total')), 2) ?></p><?php endif; ?>
<?php endif; ?>
<?php require 'footer.php'; ?>
