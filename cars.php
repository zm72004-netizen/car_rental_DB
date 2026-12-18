<?php
require 'db.php';
require_admin();
$STATUSES = ['Active', 'Rented', 'Out of service'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'add_car') {
            $pdo->prepare('INSERT INTO Car (plate_id,brand,model,year,color,category,transmission,fuel_type,seats,daily_rate,status,office_id)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([trim($_POST['plate_id']), trim($_POST['brand']), trim($_POST['model']), (int)$_POST['year'], trim($_POST['color']),
                           trim($_POST['category']), $_POST['transmission'], $_POST['fuel_type'], (int)$_POST['seats'],
                           (float)$_POST['daily_rate'], in_array($_POST['status'], $STATUSES) ? $_POST['status'] : 'Active', (int)$_POST['office_id']]);
            flash('Car registered.');
        } elseif ($a === 'set_status' && in_array($_POST['status'], $STATUSES)) {
            $pdo->prepare('UPDATE Car SET status=? WHERE car_id=?')->execute([$_POST['status'], (int)$_POST['car_id']]);
            flash('Car status updated.');
        } elseif ($a === 'add_office') {
            $pdo->prepare('INSERT INTO Office (name,city,country,address,phone) VALUES (?,?,?,?,?)')
                ->execute([trim($_POST['name']), trim($_POST['city']), trim($_POST['country']), trim($_POST['address']), trim($_POST['phone'])]);
            flash('Office added.');
        }
    } catch (PDOException $ex) {
        flash($ex->getCode() == 23000 ? 'Could not save: duplicate plate id or invalid data.' : 'Database error: ' . $ex->getMessage(), 'danger');
    }
    redirect('cars.php');
}

$offices = $pdo->query('SELECT * FROM Office ORDER BY name')->fetchAll();
$cars = $pdo->query('SELECT c.*, o.name AS office FROM Car c JOIN Office o ON o.office_id=c.office_id ORDER BY c.car_id')->fetchAll();
$badge = ['Active' => 'success', 'Rented' => 'warning', 'Out of service' => 'danger'];
require 'header.php';
?>
<h3>Cars</h3>
<div class="table-responsive"><table class="table table-bordered table-sm bg-white align-middle">
<thead class="table-dark"><tr><th>ID</th><th>Plate</th><th>Car</th><th>Year</th><th>Category</th><th>Trans.</th><th>Fuel</th><th>Seats</th><th>Rate/day</th><th>Office</th><th>Status</th><th>Change status</th></tr></thead>
<tbody>
<?php foreach ($cars as $c): ?>
<tr>
  <td><?= e($c['car_id']) ?></td><td><?= e($c['plate_id']) ?></td><td><?= e($c['brand'] . ' ' . $c['model']) ?> (<?= e($c['color']) ?>)</td>
  <td><?= e($c['year']) ?></td><td><?= e($c['category']) ?></td><td><?= e($c['transmission']) ?></td><td><?= e($c['fuel_type']) ?></td>
  <td><?= e($c['seats']) ?></td><td><?= number_format($c['daily_rate'], 2) ?></td><td><?= e($c['office']) ?></td>
  <td><span class="badge bg-<?= $badge[$c['status']] ?>"><?= e($c['status']) ?></span></td>
  <td><form method="post" class="d-flex gap-1">
    <input type="hidden" name="action" value="set_status"><input type="hidden" name="car_id" value="<?= e($c['car_id']) ?>">
    <select name="status" class="form-select form-select-sm"><?php foreach ($STATUSES as $s): ?><option <?= $s === $c['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="btn btn-sm btn-outline-primary">Save</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<h4 class="mt-4">Register a new car</h4>
<form method="post" class="row g-2 bg-white p-3 border rounded">
  <input type="hidden" name="action" value="add_car">
  <div class="col-md-3"><input class="form-control" name="plate_id" placeholder="Plate id *" required></div>
  <div class="col-md-3"><input class="form-control" name="brand" placeholder="Brand *" required></div>
  <div class="col-md-3"><input class="form-control" name="model" placeholder="Model *" required></div>
  <div class="col-md-3"><input type="number" class="form-control" name="year" placeholder="Year *" min="1990" max="2100" required></div>
  <div class="col-md-3"><input class="form-control" name="color" placeholder="Color"></div>
  <div class="col-md-3"><input class="form-control" name="category" placeholder="Category (Economy, SUV, Luxury...)"></div>
  <div class="col-md-3"><select class="form-select" name="transmission"><option>Automatic</option><option>Manual</option></select></div>
  <div class="col-md-3"><select class="form-select" name="fuel_type"><option>Petrol</option><option>Diesel</option><option>Electric</option><option>Hybrid</option></select></div>
  <div class="col-md-3"><input type="number" class="form-control" name="seats" placeholder="Seats *" min="1" required></div>
  <div class="col-md-3"><input type="number" step="0.01" min="0.01" class="form-control" name="daily_rate" placeholder="Daily rate *" required></div>
  <div class="col-md-3"><select class="form-select" name="office_id"><?php foreach ($offices as $o): ?><option value="<?= e($o['office_id']) ?>"><?= e($o['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="status"><?php foreach ($STATUSES as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><button class="btn btn-primary">Register car</button></div>
</form>

<h4 class="mt-4">Offices</h4>
<?php render_table(array_map(fn($o) => ['ID'=>$o['office_id'],'Name'=>$o['name'],'City'=>$o['city'],'Country'=>$o['country'],'Address'=>$o['address'],'Phone'=>$o['phone']], $offices)); ?>
<form method="post" class="row g-2 bg-white p-3 border rounded">
  <input type="hidden" name="action" value="add_office">
  <div class="col-md-3"><input class="form-control" name="name" placeholder="Office name *" required></div>
  <div class="col-md-2"><input class="form-control" name="city" placeholder="City *" required></div>
  <div class="col-md-2"><input class="form-control" name="country" placeholder="Country *" required></div>
  <div class="col-md-3"><input class="form-control" name="address" placeholder="Address"></div>
  <div class="col-md-2"><input class="form-control" name="phone" placeholder="Phone"></div>
  <div class="col-12"><button class="btn btn-secondary">Add office</button></div>
</form>
<?php require 'footer.php'; ?>
