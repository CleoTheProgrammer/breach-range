<?php
require_once __DIR__ . '/helpers.php';
$P = require_player();
$stage = (int)($_GET['stage'] ?? 0);
$check = [1 => 'stage1_complete', 2 => 'stage2_complete', 3 => 'stage3_complete'];
if (!isset($check[$stage]) || !$check[$stage]($P['id'])) {
    $_SESSION['flash'] = ['err', 'That stage is not complete yet.'];
    header('Location: /challenges.php'); exit;
}
$meta = [
  1 => ['title' => 'Perimeter Breached', 'sub' => 'Stage 1 complete',
        'blurb' => "You broke into Kestrel's internet-facing portal and partner API, bypassed authentication, escalated from customer to administrator, and landed code execution on the host. The perimeter is yours.",
        'nextLabel' => 'Continue to Stage 2, Inside the Fence', 'nextUrl' => '/stage2.php'],
  2 => ['title' => 'Domain Compromised', 'sub' => 'Stage 2 complete',
        'blurb' => "You pivoted off the perimeter into Kestrel's corporate network, chained credentials through its internal services, and seized the domain controller. You own KESTREL.LOCAL, every account and joined host.",
        'nextLabel' => 'Continue to Stage 3, Cloud Cover', 'nextUrl' => '/stage3.php'],
  3 => ['title' => 'Cloud Owned', 'sub' => 'Stage 3 complete',
        'blurb' => "You turned the leaked keys into full cloud administrator, looting object storage, stealing an instance role, and escalating IAM. The entire cloud account is yours. The campaign is complete.",
        'nextLabel' => 'View your campaign report', 'nextUrl' => '/victory.php'],
];
$m = $meta[$stage];
$C = challenges_stage($stage);
$prog = progress_for($P['id']);
$f = count(array_filter(array_intersect_key($prog, $C), fn($r) => $r['flag']));
require_once __DIR__ . '/includes/header.php'; ?>
<div class="panel" style="text-align:center;border-color:#3ad29f;padding:56px 24px;margin-top:40px">
  <div style="font-size:13px;letter-spacing:3px;text-transform:uppercase;color:#3ad29f"><?= htmlspecialchars($m['sub']) ?></div>
  <h1 style="font-size:42px;margin:16px 0 8px"><?= htmlspecialchars($m['title']) ?></h1>
  <div style="color:#8aa0b4;margin-bottom:24px"><?= $f ?> / <?= count($C) ?> flags captured this stage, operator <b style="color:#e6eef6"><?= htmlspecialchars($P['handle']) ?></b></div>
  <p style="line-height:1.7;color:#cfdae4;max-width:620px;margin:0 auto 32px"><?= htmlspecialchars($m['blurb']) ?></p>
  <a class="btn" href="<?= htmlspecialchars($m['nextUrl']) ?>" style="font-size:16px;padding:14px 30px"><?= htmlspecialchars($m['nextLabel']) ?> &rarr;</a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
