<?php
// Instance metadata service (IMDSv1 style). Router: every path handled here.
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (strpos($path, 'iam/security-credentials/') !== false && !preg_match('#security-credentials/?$#', $path)) {
    echo "{\n";
    echo "  \"Code\": \"Success\",\n";
    echo "  \"AccessKeyId\": \"ASIAKESTRELROLE0002\",\n";
    echo "  \"SecretAccessKey\": \"roleSecretKESTRELdemo+bPxRfiCY\",\n";
    echo "  \"Token\": \"FwoGZXIvYXdzEExampleKESTRELdemoToken==\",\n";
    echo "  \"Role\": \"kestrel-ec2-role\"\n";
    echo "}\n";
    echo "FLAG: ".pf('s3_metadata')."\n";
} elseif (strpos($path, 'iam/security-credentials') !== false) {
    echo "kestrel-ec2-role\n";   // list the role name, then fetch its creds
} else {
    echo "kestrel-cloud instance metadata service (IMDSv1, no session required)\n";
    echo "Try: /latest/meta-data/iam/security-credentials/kestrel-ec2-role\n";
}
