<?php
// Domain controller. Accepts the domain admin credential chained from the database.
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$u = $_GET['user'] ?? ''; $p = $_GET['pass'] ?? '';
echo "KESTREL-DC01   Active Directory Domain Services  (KESTREL.LOCAL)\n\n";
if ($u === 'svc_admin' && $p === 'Kestr3lDC!2024') {
    echo "Authentication successful. Privilege: Domain Admin.\n";
    echo "DOMAIN COMPROMISED. You own KESTREL.LOCAL, every account and joined host.\n\n";
    echo "FLAG: ".pf('s2_dc')."\n";
} else {
    echo "Access denied. Domain admin credentials required: ?user=...&pass=...\n";
}
