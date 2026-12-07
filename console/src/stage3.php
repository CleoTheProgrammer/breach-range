<?php
require_once __DIR__ . '/helpers.php';
$P = require_player();
if (!stage2_complete($P['id'])) {
    $_SESSION['flash'] = ['err', 'Stage 3 is locked. Clear Stage 2 (take the domain controller) first.'];
    header('Location: /stage2.php'); exit;
}
$C3 = challenges_stage(3);
$prog = progress_for($P['id']);
$s3done = stage3_complete($P['id']);
$s3flags = count(array_filter(array_intersect_key($prog, $C3), fn($r) => $r['flag']));
require_once __DIR__ . '/includes/header.php'; ?>
<div class="panel">
  <span class="pill done">Stage 2 cleared</span>
  <?php if ($s3done): ?><span class="pill done" style="margin-left:6px">Stage 3 cleared</span><?php endif; ?>
  <div style="color:#8aa0b4;font-size:12px;letter-spacing:2px;text-transform:uppercase;margin-top:12px">Operation brief, Stage 3</div>
  <h1 style="margin:6px 0 16px">Cloud Cover</h1>
  <p style="line-height:1.6">The internal deploy service leaked cloud credentials. From the compromised network you now
     reach Kestrel's cloud account and turn those keys into full control: loot object storage, steal an instance
     role from the metadata service, and escalate IAM to cloud administrator.</p>
  <h3 style="color:#f4a400;margin-bottom:6px">Objectives</h3>
  <ul style="line-height:1.7">
    <li>Loot the object store with the leaked access key</li>
    <li>Steal the instance role's credentials via the metadata service</li>
    <li>Escalate IAM to full cloud administrator</li>
  </ul>
  <?php if ($s3done): ?>
    <p style="color:#3ad29f;margin-top:14px;line-height:1.6"><b>Stage 3 cleared, cloud owned.</b> Every layer of Kestrel Freight is yours.</p>
    <p><a class="btn" href="/complete.php?stage=3">Stage 3 complete &rarr;</a></p>
  <?php endif; ?>
</div>

<div class="panel">
  <h3 style="margin-top:0">Reaching the cloud</h3>
  <p style="line-height:1.6;color:#8aa0b4">Use the AWS access key the Stage 2 <b>secrets</b> service leaked
     (<code>AKIAKESTRELDEMO0001</code>). Reach the cloud services from your foothold and pass your player key.</p>
  <pre style="background:#0c131b;color:#d6e6f2;padding:14px;border-radius:6px;overflow:auto"># reach the cloud services from your shell, authenticating with the leaked AWS key:
curl -H "X-Player-Key: <?= htmlspecialchars($P['player_key']) ?>" -H "X-AWS-Key: AKIAKESTRELDEMO0001" http://s3/</pre>
  <p style="line-height:1.6;color:#8aa0b4;margin-top:12px">Three cloud services: <b>s3</b> (object storage), <b>metadata</b> (instance metadata), <b>iam</b>. Loot storage, steal the instance role from the metadata service, then escalate IAM to administrator. Work out the exact metadata path and the privesc action yourself, or buy a hint.</p>
</div>

<div class="panel">
  <h3 style="margin-top:0">Submit a flag</h3>
  <form method="post" action="/submit.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input name="flag" placeholder="FLAG{...}" style="flex:1;min-width:260px;margin:0" required>
    <button class="btn" type="submit">Submit</button>
  </form>
  <p style="font-size:13px;color:#f4a400;margin:12px 0 0"><b>Rule:</b> take a screenshot for every flag you capture.</p>
  <p style="font-size:12px;color:#8aa0b4;margin:4px 0 0">Tip: keep an empty Google Doc open and paste each screenshot into it as you go, that is your supporting evidence for the challenge.</p>
</div>

<div class="panel">
  <h3 style="margin-top:0">Cloud targets (<?= $s3flags ?> / <?= count($C3) ?>)</h3>
  <table>
    <tr><th>Target</th><th>Classification</th><th>Surface</th><th>Status</th><th>Pts</th><th></th></tr>
    <?php foreach ($C3 as $id => $c):
      $pr = $prog[$id] ?? ['flag'=>false,'quiz'=>false,'hint'=>false];
      $pts = ($pr['flag']?PTS_FLAG:0) + ($pr['quiz']?PTS_QUIZ:0) - ($pr['hint']?HINT_COST:0);
      if ($pr['quiz']) { $pill='done'; $label='Complete'; }
      elseif ($pr['flag']) { $pill='flag'; $label='Flag captured'; }
      else { $pill='todo'; $label='Not started'; }
    ?>
    <tr>
      <td><b><?= htmlspecialchars($c['title']) ?></b></td>
      <td style="color:#8aa0b4"><?= htmlspecialchars($c['owasp']) ?></td>
      <td><?= strtoupper($c['surface']) ?></td>
      <td><span class="pill <?= $pill ?>"><?= $label ?></span></td>
      <td><?= $pts ?></td>
      <td>
        <?php if ($pr['flag']): ?>
          <a href="/lesson.php?v=<?= $id ?>"><?= $pr['quiz']?'review':'learn + quiz' ?> &rarr;</a>
        <?php elseif (!$pr['hint']): ?>
          <form method="post" action="/hint.php" style="display:inline;margin:0">
            <input type="hidden" name="v" value="<?= $id ?>">
            <button class="btn ghost" style="padding:4px 12px;font-size:12px" type="submit">hint (-<?= HINT_COST ?>)</button>
          </form>
        <?php else: ?><span style="color:#8aa0b4;font-size:12px">hint used</span><?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <p style="font-size:12px;color:#8aa0b4"><a href="/stage2.php">&larr; Back to Stage 2</a></p>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
