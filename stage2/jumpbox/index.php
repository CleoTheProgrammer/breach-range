<?php
// Internal ops jump box. Diagnostic feature passes input to a shell (command injection).
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$host = $_GET['host'] ?? '';
echo "Kestrel Ops Jump Box, connectivity check\n\n";
if ($host !== '') {
    $out = shell_exec('ping -c 1 ' . $host . ' 2>&1');   // unsanitised: command injection
    echo $out . "\n";
    if (preg_match('/[;|&`$\n]/', $host)) {
        echo "Command executed on the jump box.\n";
        echo "This host is trusted by the domain controller (http://dc/).\n";
        echo "FLAG: ".pf('s2_jumpbox')."\n";
    }
}
