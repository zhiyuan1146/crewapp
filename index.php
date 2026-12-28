<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (verify_csrf($_POST['csrf_token'] ?? null)) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare('DELETE FROM wave_logs WHERE id = :id');
            $del->execute(['id' => $id]);
            $_SESSION['flash'] = '已刪除觀測紀錄 #' . $id;
        }
    }
    header('Location: index.php');
    exit;
}

$stationId = (int)($_GET['station_id'] ?? 0);
$level = (string)($_GET['alert_level'] ?? '');

$stations = $pdo->query('SELECT id, code, name FROM stations ORDER BY code')->fetchAll();

$sql = 'SELECT w.*, s.code, s.name AS station_name
        FROM wave_logs w
        JOIN stations s ON s.id = w.station_id
        WHERE 1=1';
$params = [];

if ($stationId > 0) {
    $sql .= ' AND w.station_id = :station_id';
    $params['station_id'] = $stationId;
}
if (array_key_exists($level, ALERT_LABELS)) {
    $sql .= ' AND w.alert_level = :alert_level';
    $params['alert_level'] = $level;
}
$sql .= ' ORDER BY w.observed_at DESC, w.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8">
  <title>瘋狗浪與極端海浪時序預警</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="wrap">
    <div class="topbar">
      <div>
        <h2 style="margin:0;">瘋狗浪與極端海浪時序預警資料庫</h2>
        <small style="color:var(--muted);">登入者：<?= e($_SESSION['display_name'] ?? '') ?></small>
      </div>
      <div class="actions">
        <a class="btn" href="create.php">+ 新增觀測紀錄</a>
        <a class="btn secondary" href="logout.php">登出</a>
      </div>
    </div>

    <?php if ($flash !== ''): ?>
      <div class="msg-ok"><?= e($flash) ?></div>
    <?php endif; ?>

    <div class="card">
      <form method="get" class="row" style="margin-bottom:0;">
        <div>
          <label for="station_id">測站</label>
          <select id="station_id" name="station_id">
            <option value="0">全部測站</option>
            <?php foreach ($stations as $st): ?>
              <option value="<?= (int)$st['id'] ?>" <?= $stationId === (int)$st['id'] ? 'selected' : '' ?>>
                <?= e($st['code'] . ' - ' . $st['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="alert_level">預警等級</label>
          <select id="alert_level" name="alert_level">
            <option value="">全部等級</option>
            <?php foreach (ALERT_LABELS as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $level === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;align-items:flex-end;gap:8px;">
          <button type="submit">篩選</button>
          <a class="btn secondary" href="index.php">重設</a>
        </div>
      </form>
    </div>

    <div class="card" style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>觀測時間</th>
            <th>測站</th>
            <th>有效波高 (m)</th>
            <th>最大波高 (m)</th>
            <th>週期 (s)</th>
            <th>風速 (kt)</th>
            <th>預警等級</th>
            <th>備註</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--muted);">尚無符合條件的時序紀錄</td></tr>
          <?php endif; ?>
          <?php foreach ($rows as $r): ?>
            <?php $lvl = $r['alert_level']; ?>
            <tr>
              <td><?= e($r['observed_at']) ?></td>
              <td><?= e($r['code'] . ' ' . $r['station_name']) ?></td>
              <td><?= e((string)$r['wave_height_m']) ?></td>
              <td><?= e((string)$r['max_wave_m']) ?></td>
              <td><?= e((string)$r['period_sec']) ?></td>
              <td><?= e((string)$r['wind_speed_kt']) ?></td>
              <td><span class="badge lvl-<?= e($lvl) ?>"><?= e(ALERT_LABELS[$lvl] ?? $lvl) ?></span></td>
              <td><?= e($r['notes']) ?></td>
              <td class="actions">
                <a class="btn secondary" href="edit.php?id=<?= (int)$r['id'] ?>">編輯</a>
                <form method="post" onsubmit="return confirm('確定要刪除此筆紀錄？');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" class="danger">刪除</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>