<?php
require_once __DIR__ . '/helpers.php';
// Instructor-only. Players never see the leaderboard. Unlock with the instructor
// password (set INSTRUCTOR_PASSWORD on the console service; change it from the default).
if (!empty($_GET['lock'])) { unset($_SESSION['instructor']); header('Location: /rebonametlholofa.php'); exit; }
if (empty($_SESSION['instructor'])) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (hash_equals(INSTRUCTOR_PASSWORD, $_POST['instructor_pw'] ?? '')) {
            $_SESSION['instructor'] = true;
            audit('instructor_login', '', null, 'INSTRUCTOR');
            header('Location: /rebonametlholofa.php'); exit;
        }
        $err = 'Incorrect instructor password.';
    }
    require_once __DIR__ . '/includes/header.php'; ?>
    <div class="panel" style="max-width:420px">
      <h2 style="margin-top:0">Instructor access</h2>
      <p style="color:#8aa0b4;font-size:13px">This page is visible to the instructor only.</p>
      <?php if ($err): ?><div class="flash err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <form method="post">
        <label>Instructor password</label>
        <input name="instructor_pw" type="password" autofocus>
        <button class="btn" type="submit">Unlock</button>
      </form>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php'; exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_vis'])) {
    set_challenges_visible($_POST['set_vis'] === '1');
    audit('visibility', 'set=' . ($_POST['set_vis'] === '1' ? 'show' : 'hide'), null, 'INSTRUCTOR');
    header('Location: /rebonametlholofa.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['player_action'])) {
    $pid = (int)($_POST['pid'] ?? 0);
    $h = db()->prepare("SELECT handle FROM players WHERE id = ?"); $h->execute([$pid]); $ph = $h->fetchColumn();
    if ($pid && $ph !== false) {
        if ($_POST['player_action'] === 'delete') {
            db()->prepare("DELETE FROM progress WHERE player_id = ?")->execute([$pid]);
            db()->prepare("DELETE FROM players WHERE id = ?")->execute([$pid]);
            audit('instructor_delete_player', 'handle=' . $ph, null, 'INSTRUCTOR');
            $_SESSION['flash'] = ['ok', 'Deleted ' . $ph . ' and their progress.'];
        } elseif ($_POST['player_action'] === 'resetpw') {
            $np = (string)($_POST['newpass'] ?? '');
            if ($np !== '') {
                db()->prepare("UPDATE players SET pass_hash = ? WHERE id = ?")->execute([password_hash($np, PASSWORD_DEFAULT), $pid]);
                audit('instructor_reset_pw', 'handle=' . $ph, null, 'INSTRUCTOR');
                $_SESSION['flash'] = ['ok', 'Passphrase reset for ' . $ph . '. Give it to them to sign back in.'];
            } else {
                $_SESSION['flash'] = ['err', 'Enter a new passphrase first.'];
            }
        }
    }
    header('Location: /rebonametlholofa.php'); exit;
}
$lookup_q = ''; $lookup_res = null; $lookup_done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lookup_flag'])) {
    $lookup_q = trim((string)$_POST['lookup_flag']);
    $lookup_done = true;
    $lookup_res = flag_owner($lookup_q);
    audit('instructor_flag_lookup', 'q=' . substr($lookup_q, 0, 60) . ' -> ' . ($lookup_res['handle'] ?? 'no match'), null, 'INSTRUCTOR');
}
$challenges_shown = challenges_visible();
$rows = leaderboard();
$total = count(challenges()) * (PTS_FLAG + PTS_QUIZ);
$wrap_wide = true;
require_once __DIR__ . '/includes/header.php'; ?>
<div class="panel" style="<?= $challenges_shown ? '' : 'border-color:#f4a400' ?>">
  <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
    <div>
      <div style="color:#8aa0b4;font-size:12px;letter-spacing:2px;text-transform:uppercase">Challenge visibility</div>
      <h3 style="margin:4px 0">Challenges are <?= $challenges_shown ? 'SHOWN' : 'HIDDEN' ?> to players</h3>
    </div>
    <form method="post" style="margin-left:auto">
      <input type="hidden" name="set_vis" value="<?= $challenges_shown ? '0' : '1' ?>">
      <button class="btn" type="submit"><?= $challenges_shown ? 'Hide challenges' : 'Show challenges' ?></button>
    </form>
  </div>
  <p style="color:#8aa0b4;font-size:13px;margin:8px 0 0">Players' pages update within a few seconds, no refresh needed.</p>
</div>

<div class="panel">
  <h3 style="margin-top:0">Flag owner lookup</h3>
  <p style="color:#8aa0b4;font-size:13px">Paste a flag to see which player it was generated for, useful for spotting a shared flag (someone submitting a flag that is not theirs).</p>
  <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input name="lookup_flag" placeholder="FLAG{...}" value="<?= htmlspecialchars($lookup_q) ?>" style="flex:1;min-width:260px;margin:0" required>
    <button class="btn" type="submit">Look up</button>
  </form>
  <?php if ($lookup_done): ?>
    <?php if ($lookup_res): ?>
      <div class="flash ok" style="margin-top:12px">That flag belongs to <b><?= htmlspecialchars($lookup_res['handle']) ?></b> (challenge <code><?= htmlspecialchars($lookup_res['vuln']) ?></code>). If a different player submitted it, they got it from <b><?= htmlspecialchars($lookup_res['handle']) ?></b>.</div>
    <?php else: ?>
      <div class="flash err" style="margin-top:12px">No match, that is not any current player's flag (wrong/garbled flag, or that player was deleted).</div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<div class="panel">
  <div style="display:flex;align-items:center;gap:12px">
    <h2 style="margin:0">Rebonametlholofa</h2>
    <a href="/rebonametlholofa.php?lock=1" style="margin-left:auto;font-size:12px">lock</a>
  </div>
  <p style="color:#8aa0b4;font-size:13px">Instructor view. Ranked by flags captured; ties go to whoever got there first (time). Top 3 are the podium. <?= count(challenges()) ?> flags in total.</p>
  <div class="table-scroll">
  <table>
    <tr><th>#</th><th>Operator</th><th>Flags</th><th>Points</th><th class="nowrap">Last solve</th><th>Stage 1</th><th>Manage</th></tr>
    <?php foreach ($rows as $i => $r): ?>
      <tr style="<?= $i < 3 ? 'background:rgba(244,164,0,.08)' : '' ?>">
        <td><?php if ($i < 3): ?><b style="color:#f4a400"><?= $i+1 ?></b><?php else: ?><?= $i+1 ?><?php endif; ?></td>
        <td><b><?= htmlspecialchars($r['handle']) ?></b></td>
        <td style="color:#f4a400"><?= $r['flags'] ?></td>
        <td><?= $r['points'] ?></td>
        <td style="color:#8aa0b4;font-size:13px"><?= $r['last'] !== '' ? htmlspecialchars($r['last']) : '-' ?></td>
        <td><?php if ($r['cleared']): ?><span class="pill done">cleared</span><?php else: ?><span class="pill todo">in progress</span><?php endif; ?></td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline;margin:0">
            <input type="hidden" name="player_action" value="resetpw">
            <input type="hidden" name="pid" value="<?= $r['id'] ?>">
            <input name="newpass" placeholder="new pass" style="width:86px;margin:0;padding:4px;font-size:12px">
            <button class="btn ghost" style="padding:4px 8px;font-size:12px" type="submit">reset</button>
          </form>
          <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Delete <?= htmlspecialchars($r['handle'], ENT_QUOTES) ?> and all their progress? This cannot be undone.')">
            <input type="hidden" name="player_action" value="delete">
            <input type="hidden" name="pid" value="<?= $r['id'] ?>">
            <button class="btn ghost" style="padding:4px 8px;font-size:12px;color:#ff6b6b;border-color:#ff6b6b" type="submit">delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" style="color:#8aa0b4">No operators enlisted yet.</td></tr><?php endif; ?>
  </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php';
