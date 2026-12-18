<?php
require_once __DIR__ . '/helpers.php';
// Instructor-only, same gate as the leaderboard.
if (empty($_SESSION['instructor'])) {
    $_SESSION['flash'] = ['err', 'Unlock instructor access first.'];
    header('Location: /rebonametlholofa.php'); exit;
}
$verify = audit_verify();
$rows = db()->query("SELECT * FROM audit ORDER BY id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
$wrap_wide = true;
require_once __DIR__ . '/includes/header.php'; ?>
<div class="panel">
  <div style="display:flex;align-items:center;gap:12px">
    <h2 style="margin:0">Tlareboneodirileng</h2>
    <a href="/rebonametlholofa.php" style="margin-left:auto;font-size:12px">leaderboard</a>
  </div>
  <p style="font-size:13px">
    <?php if ($verify['ok']): ?>
      <span class="pill done">chain intact</span> &nbsp;<?= (int)$verify['count'] ?> entries, HMAC hash chain verified end to end.
    <?php else: ?>
      <span class="pill" style="background:rgba(255,107,107,.2);color:#ff6b6b">TAMPERED</span>
      &nbsp;Chain breaks at entry #<?= htmlspecialchars((string)$verify['bad']) ?>. Everything from there on cannot be trusted.
    <?php endif; ?>
  </p>
  <p style="color:#8aa0b4;font-size:12px;margin-top:-4px">On a <code>flag_reject</code> row, <b>Operator</b> is who submitted the flag; the detail also shows who the flag <b>belongs to</b>, the two sides of a shared flag.</p>
  <div class="table-scroll">
  <table>
    <tr><th class="nowrap">#</th><th class="nowrap">Time</th><th>Operator</th><th>Action</th><th>Detail</th><th class="nowrap">IP</th><th class="nowrap">Hash</th></tr>
    <?php foreach ($rows as $r):
      $owner_note = '';
      if (in_array($r['action'], ['flag_reject', 'flag_blocked'], true)
          && preg_match('/FLAG\{[a-z0-9_]+_[0-9a-f]{12}\}/', (string)$r['detail'], $m)) {
          $own = flag_owner($m[0]);
          if ($own) { $owner_note = $own['handle']; }
      }
    ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td class="nowrap" style="color:#8aa0b4;font-size:12px"><?= htmlspecialchars($r['ts']) ?></td>
        <td><?= htmlspecialchars((string)$r['handle']) ?></td>
        <td><?= htmlspecialchars((string)$r['action']) ?></td>
        <td class="wrapany" style="color:#8aa0b4"><?= htmlspecialchars((string)$r['detail']) ?><?php if ($owner_note): ?> <span style="color:#f4a400">&rarr; belongs to <?= htmlspecialchars($owner_note) ?></span><?php endif; ?></td>
        <td class="nowrap" style="color:#8aa0b4;font-size:12px"><?= htmlspecialchars((string)$r['ip']) ?></td>
        <td class="mono nowrap" style="color:#55697c;font-size:11px" title="<?= htmlspecialchars((string)$r['row_hash']) ?>"><?= substr((string)$r['row_hash'], 0, 12) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" style="color:#8aa0b4">No audit entries yet. If this stays empty after activity, recreate the DB (docker compose down -v) so the audit table exists.</td></tr><?php endif; ?>
  </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
