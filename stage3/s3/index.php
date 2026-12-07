<?php
// Cloud object storage. Authenticates with the leaked AWS access key.
function pf($v){ $pk=$_SERVER['HTTP_X_PLAYER_KEY']??($_GET['pk']??''); if(!preg_match('/^[a-f0-9]{16,64}$/',$pk)) return 'FLAG{send_your_player_key_as_header_X-Player-Key_or_?pk=}'; return 'FLAG{'.$v.'_'.substr(hash_hmac('sha256',$v.'|'.$pk,getenv('FLAG_PEPPER')?:'dev-pepper'),0,12).'}'; }
header('Content-Type: text/plain');
$key = $_SERVER['HTTP_X_AWS_KEY'] ?? ($_GET['awskey'] ?? '');
echo "kestrel-cloud object storage (s3)\n\n";
if ($key === 'AKIAKESTRELDEMO0001') {
    echo "Authenticated. Buckets: kestrel-backups, kestrel-public\n\n";
    echo "kestrel-backups/db-dump.sql     (restricted) 412 MB\n";
    echo "kestrel-backups/id_rsa          (restricted) 2.6 KB\n";
    echo "kestrel-public/                 world-readable (misconfiguration)\n\n";
    echo "FLAG: ".pf('s3_storage')."\n";
} else {
    echo "AccessDenied. Supply the AWS access key: header X-AWS-Key or ?awskey=...\n";
}
