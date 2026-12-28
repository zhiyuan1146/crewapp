<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$stations = $pdo->query('SELECT id, code, name FROM stations ORDER BY code')->fetchAll();
$error = '';

$data = [
    'station_id'    => (int)($stations[0]['id'] ?? 0),
    'observed_at'   => date('Y-m-d\TH:i'),
    'wave_height_m' => '',
    'max_wave_m'    => '',
    'period_sec'    => '',
    'wind_speed_kt' => '',
    'alert_level'   => 'normal',
    'notes'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'CSRF 驗證失敗。';
    } else {
        $data['station_id']    = (int)($_POST['station_id'] ?? 0);
        $data['observed_at']   = trim((string)($_POST['observed_at'] ?? ''));
        $data['wave_height_m'] = trim((string)($_POST['wave_height_m'] ?? ''));
        $data['max_wave_m']    = trim((string)($_POST['max_wave_m'] ?? ''));
        $data['period_sec']    = trim((string)($_POST['period_sec'] ?? ''));
        $data['wind_speed_kt'] = trim((string)($_POST['wind_speed_kt'] ?? ''));
        $data['alert_level']   = (string)($_POST['alert_level'] ?? 'normal');
        $data['notes']         = trim((string)($_POST['notes'] ?? ''));

        $dbTime = str_replace('T', ' ', $data['observed_at']);
        if (strlen($dbTime) === 16) {
            $dbTime .= ':00';
        }

        if ($data['station_id'] <= 0 || !array_key_exists($data['alert_level'], ALERT_LABELS)) {
            $error = '請選擇有效的測站與預警等級。';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO wave_logs
                 (station_id, observed_at, wave_height_m, max_wave_m, period_sec, wind_speed_kt, alert_level, notes, created_by)
                 VALUES (:station_id, :observed_at, :hs, :hmax, :period, :wind, :lvl, :notes, :uid)'
            );
            $stmt->execute([
                'station_id'  => $data['station_id'],
                'observed_at' => $dbTime,
                'hs'          => $data['wave_height_m'],
                'hmax'        => $data['max_wave_m'],
                'period'      => $data['period_sec'],
                'wind'        => $data['wind_speed_kt'],
                'lvl'         => $data['alert_level'],
                'notes'       => $data['notes'] !== '' ? $data['notes'] : null,
                'uid'         => (int)$_SESSION['user_id'],
            ]);
            $_SESSION['flash'] = '已新增觀測紀錄。';
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <title>新增觀測紀錄</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="wrap" style="max-width:720px;">
    <div class="card">
      <h2 style="margin-top:0;">新增瘋狗浪／海浪時序紀錄</h2>
      <?php if ($error !== ''): ?><div class="msg-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="row">
          <div>
            <label for="station_id">測站</label>
            <select id="station_id" name="station_id" required>
              <?php foreach ($stations as $st): ?>
                <option value="<?= (int)$st['id'] ?>" <?= $data['station_id'] === (int)$st['id'] ? 'selected' : '' ?>>
                  <?= e($st['code'] . ' - ' . $st['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="observed_at">觀測時間</label>
            <input id="observed_at" type="datetime-local" name="observed_at" value="<?= e($data['observed_at']) ?>" required>
          </div>
        </div>
        <div class="row">
          <div>
            <label for="wave_height_m">有效波高 (m)</label>
            <input id="wave_height_m" type="number" step="0.01" name="wave_height_m" value="<?= e($data['wave_height_m']) ?>" required>
          </div>
          <div>
            <label for="max_wave_m">最大波高 (m)</label>
            <input id="max_wave_m" type="number" step="0.01" name="max_wave_m" value="<?= e($data['max_wave_m']) ?>" required>
          </div>
          <div>
            <label for="period_sec">週期 (s)</label>
            <input id="period_sec" type="number" step="0.1" name="period_sec" value="<?= e($data['period_sec']) ?>" required>
          </div>
          <div>
            <label for="wind_speed_kt">風速 (kt)</label>
            <input id="wind_speed_kt" type="number" step="0.1" name="wind_speed_kt" value="<?= e($data['wind_speed_kt']) ?>" required>
          </div>
        </div>
        <div class="row">
          <div>
            <label for="alert_level">預警等級</label>
            <select id="alert_level" name="alert_level">
              <?php foreach (ALERT_LABELS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $data['alert_level'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="notes">備註（如長浪湧入、突發變向）</label>
            <input id="notes" name="notes" value="<?= e($data['notes']) ?>">
          </div>
        </div>
        <div class="actions">
          <button type="submit">儲存</button>
          <a class="btn secondary" href="index.php">返回列表</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>