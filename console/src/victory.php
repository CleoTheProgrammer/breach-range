<?php
require_once __DIR__ . '/helpers.php';
$P = require_player();
if (!campaign_complete($P['id'])) {
    $_SESSION['flash'] = ['err', 'The campaign is not complete yet. Clear all three stages first.'];
    header('Location: /challenges.php'); exit;
}
$all     = challenges();
$prog    = progress_for($P['id']);
$total   = count($all);
$flags   = count(array_filter($prog, fn($r) => $r['flag']));
$quizzes = count(array_filter($prog, fn($r) => $r['quiz']));
$pts     = points_for($P['id']);
$lt = db()->prepare("SELECT MAX(GREATEST(COALESCE(flag_at,'1970-01-01 00:00:00'), COALESCE(quiz_at,'1970-01-01 00:00:00'))) FROM progress WHERE player_id = ?");
$lt->execute([$P['id']]);
$last = $lt->fetchColumn();
$fullmarks = ($flags === $total && $quizzes === $total);
$cert = completion_key($P);
require_once __DIR__ . '/includes/header.php'; ?>
<div class="panel" style="text-align:center;border-color:#3ad29f">
  <div style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#3ad29f">Campaign complete</div>
  <h1 style="font-size:34px;margin:10px 0">KESTREL FULLY COMPROMISED</h1>
  <p style="line-height:1.6;color:#8aa0b4;max-width:640px;margin:0 auto">You breached the perimeter, pivoted through the
     corporate network to domain administrator, and escalated the cloud account to full administrator. Every layer of
     Kestrel Freight is yours. Operation complete, operator <b style="color:#e6eef6"><?= htmlspecialchars($P['handle']) ?></b>.</p>
  <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin:24px 0">
    <span class="pill done">Stage 1, perimeter</span>
    <span class="pill done">Stage 2, domain</span>
    <span class="pill done">Stage 3, cloud</span>
    <?php if ($fullmarks): ?><span class="pill done" style="background:rgba(244,164,0,.2);color:#f4a400">FULL MARKS</span><?php endif; ?>
  </div>
</div>

<div class="panel">
  <h3 style="margin-top:0">Final report</h3>
  <table>
    <tr><td>Flags captured</td><td><b style="color:#f4a400"><?= $flags ?> / <?= $total ?></b></td></tr>
    <tr><td>Quizzes passed</td><td><?= $quizzes ?> / <?= $total ?></td></tr>
    <tr><td>Points</td><td style="color:#f4a400"><?= $pts ?></td></tr>
    <tr><td>Completed at</td><td style="color:#8aa0b4"><?= htmlspecialchars((string)$last) ?></td></tr>
  </table>
  <div style="margin-top:18px;padding:16px;background:#0c131b;border:1px solid #223042;border-radius:8px;text-align:center">
    <div style="color:#8aa0b4;font-size:12px;letter-spacing:1px;text-transform:uppercase">Completion certificate</div>
    <code style="font-size:20px;color:#3ad29f"><?= $cert ?></code>
    <div style="color:#55697c;font-size:12px;margin-top:6px">Unique to you, proof you cleared the full campaign.</div>
  </div>
  <p style="font-size:12px;color:#8aa0b4;margin-top:14px"><a href="/stage3.php">&larr; Back to Stage 3</a></p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
