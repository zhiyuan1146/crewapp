<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM wave_logs WHERE id = :id');
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();
if (!$row) {
    header('Location: index.php');
    exit;
}

$stations = $pdo->query('SELECT id, code, name FROM stations ORDER BY code')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'CSRF 驗證失敗。';
    } else {
        $stationId = (int)($_POST['station_id'] ?? 0);
        $observed  = trim((string)($_POST['observed_at'] ?? ''));
        $hs        = trim((string)($_POST['wave_height_m'] ?? ''));
        $hmax      = trim((string)($_POST['max_wave_m'] ?? ''));
        $period    = trim((string)($_POST['period_sec'] ?? ''));
        $wind      = trim((string)($_POST['wind_speed_kt'] ?? ''));
        $level     = (string)($_POST['alert_level'] ?? 'normal');
        $notes     = trim((string)($_POST['notes'] ?? ''));

        $dbTime = str_replace('T', ' ', $observed);
        if (strlen($dbTime) === 16) {
            $dbTime .= ':00';
        }

        if ($stationId <= 0 || !array_key_exists($level, ALERT_LABELS)) {
            $error = '請選擇有效的測站與預警等級。';
        } else {
            $upd = $pdo->prepare(
                'UPDATE wave_logs
                 SET station_id = :station_id, observed_at = :observed_at,
                     wave_height_m = :hs, max_wave_m = :hmax, period_sec = :period,
                     wind_speed_kt = :wind, alert_level = :lvl, notes = :notes
                 WHERE id = :id'
            );
            $upd->execute([
                'station_id'  => $stationId,
                'observed_at' => $dbTime,
                'hs'          => $hs,
                'hmax'        => $hmax,
                'period'      => $period,
                'wind'        => $wind,
                'lvl'         => $level,
                'notes'       => $notes !== '' ? $notes : null,
                'id'          => $id,
            ]);
            $_SESSION['flash'] = '已更新觀測紀錄 #' . $id;
            header('Location: index.php');
            exit;
        }
    }
}

$dtInput = substr(str_replace(' ', 'T', (string)$row['observed_at']), 0, 16);
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <title>編輯觀測紀錄 #<?= (int)$id ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="wrap" style="max-width:720px;">
    <div class="card">
      <h2 style="margin-top:0;">編輯觀測紀錄 #<?= (int)$id ?></h2>
      <?php if ($error !== ''): ?><div class="msg-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <div class="row">
          <div>
            <label for="station_id">測站</label>
            <select id="station_id" name="station_id" required>
              <?php foreach ($stations as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= (int)$row['station_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                  <?= e($st['code'] . ' - ' . $st['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="observed_at">觀測時間</label>
            <input id="observed_at" type="datetime-local" name="observed_at" value="<?= e($dtInput) ?>" required>
          </div>
        </div>
        <div class="row">
          <div>
            <label for="wave_height_m">有效波高 (m)</label>
            <input id="wave_height_m" type="number" step="0.01" name="wave_height_m" value="<?= e((string)$row['wave_height_m']) ?>" required>
          </div>
          <div>
            <label for="max_wave_m">最大波高 (m)</label>
            <input id="max_wave_m" type="number" step="0.01" name="max_wave_m" value="<?= e((string)$row['max_wave_m']) ?>" required>
          </div>
          <div>
            <label for="period_sec">週期 (s)</label>
            <input id="period_sec" type="number" step="0.1" name="period_sec" value="<?= e((string)$row['period_sec']) ?>" required>
          </div>
          <div>
            <label for="wind_speed_kt">風速 (kt)</label>
            <input id="wind_speed_kt" type="number" step="0.1" name="wind_speed_kt" value="<?= e((string)$row['wind_speed_kt']) ?>" required>
          </div>
        </div>
        <div class="row">
          <div>
            <label for="alert_level">預警等級</label>
            <select id="alert_level" name="alert_level">
              <?php foreach (ALERT_LABELS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $row['alert_level'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="notes">備註</label>
            <input id="notes" name="notes" value="<?= e($row['notes']) ?>">
          </div>
        </div>
        <div class="actions">
          <button type="submit">更新</button>
          <a class="btn secondary" href="index.php">返回列表</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>