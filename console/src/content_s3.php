<?php
// Stage 3, "Cloud Cover": the cloud account, reached with the AWS keys leaked by the Stage 2
// secrets service. Keys must match the pf()/cflag() ids the cloud services use.
// Chain: leaked keys -> object storage loot -> instance metadata role creds -> IAM privesc to admin.

function challenges_s3() {
  return [
  's3_storage' => [
    'title'=>'Object storage loot with leaked keys','owasp'=>'Stage 3, Cloud / Storage exposure','surface'=>'cloud','stage'=>3,
    'what'=>"The AWS keys leaked by the internal deploy service authenticate to the cloud object store. With them you list the backup bucket and read restricted objects (a database dump, an SSH key), and a second bucket is world-readable by misconfiguration.",
    'impact'=>"Leaked cloud keys plus over-permissive buckets expose the company's backups and secrets wholesale. Public-bucket misconfigurations are one of the most common and most damaging cloud breaches, entire datasets lifted with a single request.",
    'fix'=>"Never leak keys; scope them tightly and rotate them. Make buckets private by default, block public access at the account level, enforce encryption, and log and alert on access.",
    'quiz'=>[
      ['q'=>'Why are leaked long-lived cloud keys so damaging?','opts'=>['They are long','They grant the attacker whatever the key is allowed, often a lot, from anywhere','They expire fast','They only read logs'],'a'=>1],
      ['q'=>'A world-readable storage bucket is:','opts'=>['A performance feature','A misconfiguration that can expose entire datasets','Required for backups','Encrypted by default'],'a'=>1],
      ['q'=>'A core control for storage exposure is:','opts'=>['Longer bucket names','Private-by-default buckets with account-level public-access blocks','Public ACLs','Disabling logging'],'a'=>1],
    ],
  ],
  's3_metadata' => [
    'title'=>'Instance metadata credential theft (IMDS)','owasp'=>'Stage 3, Cloud / SSRF to metadata','surface'=>'cloud','stage'=>3,
    'what'=>"The cloud workload runs an old instance metadata service (IMDSv1) with no session protection. Reaching its credentials path returns the instance role's temporary keys, a classic SSRF-to-metadata theft.",
    'impact'=>"Metadata credential theft is the signature cloud escalation: an SSRF or a foothold on a workload yields the instance role's keys, and with them the attacker acts as that role across the account. It is behind many headline cloud breaches.",
    'fix'=>"Require IMDSv2 (session tokens) and hop-limit the metadata service, scope instance roles to least privilege, and block SSRF so workloads cannot be tricked into reaching 169.254.169.254.",
    'quiz'=>[
      ['q'=>'IMDSv1 is risky because:','opts'=>['It is slow','Any request that reaches it (e.g. via SSRF) gets the role credentials','It needs a password','It encrypts nothing useful'],'a'=>1],
      ['q'=>'The main mitigation is:','opts'=>['Hiding the IP','Enforcing IMDSv2 session tokens plus least-privilege instance roles','A longer role name','Disabling the role'],'a'=>1],
      ['q'=>'Stolen instance-role credentials let an attacker:','opts'=>['Only read metadata','Act as that role across the cloud account','Nothing, they are local','Reboot the host only'],'a'=>1],
    ],
  ],
  's3_iam' => [
    'title'=>'IAM privilege escalation to admin (finale)','owasp'=>'Stage 3, Cloud / IAM privilege escalation','surface'=>'cloud','stage'=>3,
    'what'=>"The credentials you hold carry a dangerous IAM permission (attach-user-policy). Using it you attach the AdministratorAccess policy to yourself and become cloud administrator, full account takeover.",
    'impact'=>"One over-granted IAM permission is enough to go from limited access to owning the whole cloud account: every service, every bucket, every secret, plus durable persistence. IAM misconfiguration is the top cause of serious cloud compromise.",
    'fix'=>"Least-privilege IAM, no dangerous permissions (policy attach, PassRole, create-access-key) on low-trust principals, permission boundaries, and continuous IAM analysis. Alert on privilege-granting actions.",
    'quiz'=>[
      ['q'=>'Why is an IAM permission like AttachUserPolicy dangerous on a low-trust principal?','opts'=>['It is verbose','It lets that principal grant itself admin, escalating to full account control','It only lists policies','It expires'],'a'=>1],
      ['q'=>'A key defence against IAM privilege escalation is:','opts'=>['One shared admin role','Least privilege plus permission boundaries and IAM analysis','Public buckets','Disabling CloudTrail'],'a'=>1],
      ['q'=>'Cloud account admin means the attacker has:','opts'=>['Read-only access','Control of every service, data store and secret in the account','Only billing access','One EC2 instance'],'a'=>1],
    ],
  ],
  ];
}

function hints_s3() {
  return [
    's3_storage'  => "Use the AWS access key the secrets service leaked. The object store (http://s3/) takes it as header X-AWS-Key or ?awskey=AKIAKESTRELDEMO0001.",
    's3_metadata' => "The metadata service mimics IMDS. Fetch the role credentials path: http://metadata/latest/meta-data/iam/security-credentials/kestrel-ec2-role",
    's3_iam'      => "Your key can attach IAM policies. Escalate at http://iam/ with ?awskey=AKIAKESTRELDEMO0001&action=AttachUserPolicy&policy=AdministratorAccess",
  ];
}
