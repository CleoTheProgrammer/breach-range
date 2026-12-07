<?php
// Cloud IAM. A dangerous permission (attach-user-policy) allows self-escalation to admin.
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$key = $_SERVER['HTTP_X_AWS_KEY'] ?? ($_GET['awskey'] ?? '');
$action = $_GET['action'] ?? '';
$policy = $_GET['policy'] ?? '';
echo "kestrel-cloud IAM\n\n";
if ($key !== 'AKIAKESTRELDEMO0001' && $key !== 'ASIAKESTRELROLE0002') {
    echo "AccessDenied. Supply an AWS key: header X-AWS-Key or ?awskey=...\n";
} elseif ($action === 'AttachUserPolicy' && $policy === 'AdministratorAccess') {
    echo "AttachUserPolicy: AdministratorAccess attached to your principal.\n";
    echo "You are now cloud administrator. Full account takeover of KESTREL-CLOUD.\n\n";
    echo "FLAG: ".pf('s3_iam')."\n";
} else {
    echo "Authenticated. Your principal has broad, misconfigured IAM permissions.\n";
    echo "Find an IAM action that lets you grant yourself more access.\n";
}
