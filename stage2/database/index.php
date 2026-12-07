<?php
// Internal database admin. Opens with the reused password; stores more credentials.
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$pw = $_REQUEST['pw'] ?? '';
echo "Kestrel Internal DB Admin (internal)\n\n";
if ($pw === 'Summer2023!') {
    echo "Connected. Databases: hr, payroll, directory\n\n";
    echo "directory.domain_admins:\n";
    echo "  user=svc_admin   pass=Kestr3lDC!2024   role=Domain Admin (service account)\n\n";
    echo "Reachable next: domain controller http://dc/\n";
    echo "FLAG: ".pf('s2_database')."\n";
} else {
    echo "Login failed. Supply ?pw=...\n";
}
