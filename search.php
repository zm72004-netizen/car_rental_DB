<?php
require 'db.php';
$offices = $pdo->query('SELECT office_id, name, city FROM Office ORDER BY name')->fetchAll();
$cats = $pdo->query('SELECT DISTINCT category FROM Car WHERE category IS NOT NULL AND category<>"" ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$g = fn($k) => trim($_GET[$k] ?? '');

$where = []; $p = [];
if ($g('brand') !== '')        { $where[] = 'c.brand LIKE :brand';       $p[':brand'] = '%' . $g('brand') . '%'; }
if ($g('model') !== '')        { $where[] = 'c.model LIKE :model';       $p[':model'] = '%' . $g('model') . '%'; }
if ($g('category') !== '')     { $where[] = 'c.category = :category';    $p[':category'] = $g('category'); }
if ($g('transmission') !== '') { $where[] = 'c.transmission = :trans';   $p[':trans'] = $g('transmission'); }
if ($g('fuel_type') !== '')    { $where[] = 'c.fuel_type = :fuel';       $p[':fuel'] = $g('fuel_type'); }
if ($g('color') !== '')        { $where[] = 'c.color LIKE :color';       $p[':color'] = '%' . $g('color') . '%'; }
if ($g('min_seats') !== '')    { $where[] = 'c.seats >= :seats';         $p[':seats'] = (int)$g('min_seats'); }
if ($g('min_year') !== '')     { $where[] = 'c.year >= :year';           $p[':year'] = (int)$g('min_year'); }
if ($g('max_rate') !== '')     { $where[] = 'c.daily_rate <= :rate';     $p[':rate'] = (float)$g('max_rate'); }
if ($g('office_id') !== '')    { $where[] = 'c.office_id = :office';     $p[':office'] = (int)$g('office_id'); }

$from = $g('from'); $to = $g('to'); $dateErr = '';
if ($from !== '' && $to !== '') {
    if ($to < $from) $dateErr = 'The end date must be after the start date.';
    else {
        // car must not be out of service and must have no overlapping active reservation
        $where[] = "c.status <> 'Out of service'";
        $where[] = "NOT EXISTS (SELECT 1 FROM Reservation r WHERE r.car_id = c.car_id AND r.status IN ('Reserved','Picked up')
                    AND r.start_date <= :to AND r.end_date >= :from)";
        $p[':from'] = $from; $p[':to'] = $to;
    }
} else {
    $where[] = "c.status = 'Active'";
}
$sql = 'SELECT c.*, o.name AS office, o.city FROM Car c JOIN Office o ON o.office_id = c.office_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.daily_rate';
$cars = [];
if (!$dateErr) { $st = $pdo->prepare($sql); $st->execute($p); $cars = $st->fetchAll(); }
require 'header.php';
?>
<h3>Search cars</h3>
<form method="get" class="row g-2 bg-white p-3 border rounded mb-4">
  <div class="col-md-3"><label class="form-label">Brand</label><input class="form-control" name="brand" value="<?= e($g('brand')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Model</label><input class="form-control" name="model" value="<?= e($g('model')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Category</label><select class="form-select" name="category"><option value="">Any</option>
    <?php foreach ($cats as $c): ?><option <?= $g('category') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Color</label><input class="form-control" name="color" value="<?= e($g('color')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Transmission</label><select class="form-select" name="transmission"><option value="">Any</option>
    <?php foreach (['Automatic','Manual'] as $t): ?><option <?= $g('transmission') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Fuel</label><select class="form-select" name="fuel_type"><option value="">Any</option>
    <?php foreach (['Petrol','Diesel','Electric','Hybrid'] as $t): ?><option <?= $g('fuel_type') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label">Min seats</label><input type="number" min="1" class="form-control" name="min_seats" value="<?= e($g('min_seats')) ?>"></div>
  <div class="col-md-2"><label class="form-label">Min year</label><input type="number" class="form-control" name="min_year" value="<?= e($g('min_year')) ?>"></div>
  <div class="col-md-2"><label class="form-label">Max rate/day</label><input type="number" step="0.01" class="form-control" name="max_rate" value="<?= e($g('max_rate')) ?>"></div>
  <div class="col-md-4"><label class="form-label">Office</label><select class="form-select" name="office_id"><option value="">Any</option>
    <?php foreach ($offices as $o): ?><option value="<?= e($o['office_id']) ?>" <?= $g('office_id') == $o['office_id'] ? 'selected' : '' ?>><?= e($o['name'] . ' - ' . $o['city']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Available from</label><input type="date" class="form-control" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-4"><label class="form-label">Available to</label><input type="date" class="form-control" name="to" value="<?= e($to) ?>"></div>
  <div class="col-12"><button class="btn btn-primary">Search</button> <a class="btn btn-outline-secondary" href="search.php">Reset</a></div>
</form>
<?php if ($dateErr): ?><div class="alert alert-danger"><?= e($dateErr) ?></div><?php endif; ?>
<div class="row g-3">
<?php foreach ($cars as $c): ?>
  <div class="col-md-4"><div class="card h-100"><div class="card-body">
    <h5 class="card-title"><?= e($c['brand'] . ' ' . $c['model']) ?> <small class="text-muted"><?= e($c['year']) ?></small></h5>
    <p class="mb-1"><?= e($c['category']) ?> &middot; <?= e($c['color']) ?> &middot; <?= e($c['transmission']) ?> &middot; <?= e($c['fuel_type']) ?> &middot; <?= e($c['seats']) ?> seats</p>
    <p class="mb-1 text-muted">Plate <?= e($c['plate_id']) ?> &middot; <?= e($c['office']) ?>, <?= e($c['city']) ?></p>
    <p class="fs-5 mb-2"><strong><?= number_format($c['daily_rate'], 2) ?></strong> / day</p>
    <a class="btn btn-success" href="reserve.php?car_id=<?= e($c['car_id']) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>">Reserve</a>
  </div></div></div>
<?php endforeach; ?>
</div>
<?php if (!$cars && !$dateErr): ?><div class="alert alert-info">No cars match your search.</div><?php endif; ?>
<?php require 'footer.php'; ?>
