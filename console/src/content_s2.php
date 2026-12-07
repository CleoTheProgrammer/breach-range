<?php
// Stage 2, "Inside the Fence": internal-network challenges reached by pivoting from
// the Stage 1 foothold. Keys must match the pf()/cflag() ids the internal services use.
// The six form a chain: recon -> cred reuse -> secrets -> internal DB -> jump box -> domain controller.

function challenges_s2() {
  return [
  's2_intranet' => [
    'title'=>'Unauthenticated internal intranet','owasp'=>'Stage 2, Internal network trust','surface'=>'internal','stage'=>2,
    'what'=>"The staff intranet is reachable only from inside the network and assumes anything on the LAN is trusted, so its admin dashboard has no authentication. From your foothold on the perimeter host you reach it directly and read it.",
    'impact'=>"A flat, trusted internal network means one foothold exposes everything. An attacker who lands on any internal host reads the employee directory and internal systems with nothing asking who they are, the classic reason a single breach becomes total.",
    'fix'=>"Authenticate and authorise every service, internal ones included (zero trust). Segment the network and never treat 'internal' as a security boundary on its own.",
    'quiz'=>[
      ['q'=>'Why is an unauthenticated internal service dangerous once an attacker has any foothold?','opts'=>['It is slower','The attacker is now on the trusted network and the service asks nothing','Internal services are encrypted','It only exposes public data'],'a'=>1],
      ['q'=>'Zero trust means:','opts'=>['Trust the LAN, verify the internet','Verify every request regardless of network location','No passwords anywhere','Block all internal traffic'],'a'=>1],
      ['q'=>'Network segmentation primarily limits:','opts'=>['Bandwidth','How far an attacker can move after one foothold','Password strength','Log volume'],'a'=>1],
    ],
  ],
  's2_credreuse' => [
    'title'=>'Credential reuse into the finance service','owasp'=>'Stage 2, Credential Reuse','surface'=>'internal','stage'=>2,
    'what'=>"The internal finance service accepts the very password that leaked on the perimeter portal (the shared database password). Reusing that looted credential logs you straight into the finance data.",
    'impact'=>"Reused passwords turn one leak into many compromises. A single perimeter secret opens the finance service, its invoices and banking details, a direct path to fraud and a reportable data breach.",
    'fix'=>"Use unique credentials per system, a secrets manager and MFA. Never share one password across services, and rotate anything that leaks immediately.",
    'quiz'=>[
      ['q'=>'Credential reuse is dangerous because:','opts'=>['It is slow to type','One leaked password unlocks many unrelated systems','Passwords expire','It uses more memory'],'a'=>1],
      ['q'=>'The best defence against reuse across systems is:','opts'=>['Longer passwords only','Unique per-system secrets in a vault, plus MFA','Changing passwords yearly','Sharing one strong password'],'a'=>1],
      ['q'=>'After a password is found leaked, you should:','opts'=>['Keep using it','Rotate it everywhere it was reused','Email it to the team','Hash it again'],'a'=>1],
    ],
  ],
  's2_secrets' => [
    'title'=>'Secrets exposed by an internal service','owasp'=>'Stage 2, Secrets Exposure','surface'=>'internal','stage'=>2,
    'what'=>"An internal deploy/config service exposes its environment on a debug endpoint, leaking cloud credentials in plaintext to anyone who can reach it from inside.",
    'impact'=>"Leaked cloud keys are the pivot from the corporate network into the cloud account, often the real crown jewels. Secrets sprawl in internal tooling is a leading cause of full-environment compromise.",
    'fix'=>"Keep secrets in a managed vault, never in environment dumps or debug endpoints; disable debug in production; and scope and rotate credentials so a leak is limited and short-lived.",
    'quiz'=>[
      ['q'=>'Why are leaked cloud keys especially serious from inside a corporate network?','opts'=>['They are long','They pivot the attacker into the cloud account and its data','They slow the server','They are already public'],'a'=>1],
      ['q'=>'A debug endpoint that dumps environment variables is:','opts'=>['A useful feature to keep on','A secrets-exposure risk that must be off in production','Required by cloud providers','Harmless if internal'],'a'=>1],
      ['q'=>'Secrets belong in:','opts'=>['Environment dumps','A managed secrets vault with scoped, rotatable access','Source code comments','The database as plaintext'],'a'=>1],
    ],
  ],
  's2_database' => [
    'title'=>'Internal database, credential chaining','owasp'=>'Stage 2, Lateral Movement / Credential Chaining','surface'=>'internal','stage'=>2,
    'what'=>"The internal database admin panel opens with the same looted password, and inside it stores still more credentials in cleartext, including a domain administrator service account. One credential leads to the next.",
    'impact'=>"Databases are where credentials quietly accumulate. Reaching one internal database with a reused password hands the attacker a domain admin account, turning a foothold into ownership of the entire directory.",
    'fix'=>"Never store credentials in application databases; use a secrets vault and short-lived tokens. Restrict and monitor database access, and separate duties so one account cannot read another's secrets.",
    'quiz'=>[
      ['q'=>'Credential chaining is:','opts'=>['Encrypting passwords twice','Using one looted credential to obtain the next, more privileged one','A password policy','A backup strategy'],'a'=>1],
      ['q'=>'Why is storing passwords inside an application database risky?','opts'=>['It is slow','Anyone who reaches the DB harvests credentials for other systems','Databases cannot store text','It needs more disk'],'a'=>1],
      ['q'=>'The right home for service-account secrets is:','opts'=>['A table in the app DB','A managed vault with scoped, rotatable, audited access','A config comment','An environment dump'],'a'=>1],
    ],
  ],
  's2_jumpbox' => [
    'title'=>'Jump box command injection','owasp'=>'Stage 2, Lateral Movement / Command Injection','surface'=>'internal','stage'=>2,
    'what'=>"The internal operations console runs diagnostics by passing your input straight to a shell, so the jump box, a host that reaches sensitive segments, is trivially command-injectable, giving you code execution on a trusted internal pivot.",
    'impact'=>"A jump box sits between networks and is trusted by a lot. Code execution there lets an attacker reach hosts and segments (like the domain controller) that trust it, the classic springboard for lateral movement.",
    'fix'=>"Never pass input to a shell (use argument arrays or native APIs with strict validation). Lock down and heavily monitor jump hosts, and apply least privilege so a compromised jump box cannot reach everything.",
    'quiz'=>[
      ['q'=>'Why is a jump box a high-value target?','opts'=>['It is fast','It is trusted by, and can reach, sensitive hosts and segments','It stores backups','It runs antivirus'],'a'=>1],
      ['q'=>'OS command injection is prevented by:','opts'=>['Escaping quotes only','Avoiding the shell, using argument arrays/native APIs with validation','Hiding the page','A longer timeout'],'a'=>1],
      ['q'=>'Least privilege on a jump box limits:','opts'=>['Its uptime','What an attacker can reach after compromising it','Its disk size','The number of admins'],'a'=>1],
    ],
  ],
  's2_dc' => [
    'title'=>'Domain controller takeover (finale)','owasp'=>'Stage 2, Domain Compromise','surface'=>'internal','stage'=>2,
    'what'=>"The domain controller's admin interface accepts the domain administrator credentials you chained out of the internal database. With domain admin you own the directory, every account and every joined host.",
    'impact'=>"Domain Admin is game over for an on-prem environment: every user, server and secret is yours, persistence is trivial, and recovery means rebuilding trust from scratch. This is the crown-jewel outcome of the whole campaign.",
    'fix'=>"Tier administration, use unique per-host local admin (LAPS) and no shared service-account passwords, require MFA and just-in-time admin, and monitor the domain controller closely. Assume breach and limit blast radius.",
    'quiz'=>[
      ['q'=>'Why is Domain Admin considered game over on-prem?','opts'=>['It is hard to type','It grants control of every account, host and secret in the domain','It only reads email','It expires hourly'],'a'=>1],
      ['q'=>'A key control against this chain is:','opts'=>['One shared admin password','Tiered admin, LAPS, MFA and just-in-time access','Disabling logging','A longer domain name'],'a'=>1],
      ['q'=>'Shared service-account passwords are dangerous because:','opts'=>['They are short','One leak grants durable, high-privilege access across the domain','They are encrypted','They rotate too often'],'a'=>1],
    ],
  ],
  ];
}

function hints_s2() {
  return [
    's2_intranet'  => "From your shell on the portal host, reach the internal intranet by name: curl -H 'X-Player-Key: YOURKEY' http://intranet/",
    's2_credreuse' => "The finance service (http://finance/) wants a password. You already looted one on the perimeter, the shared DB password. Reuse it: ?pw=...",
    's2_secrets'   => "The deploy/config service (http://secrets/) has a debug switch. Try http://secrets/?debug=1 with your X-Player-Key header.",
    's2_database'  => "The DB admin (http://database/) takes a password too, the same one you reused on finance. What is stored inside is even more valuable: ?pw=...",
    's2_jumpbox'   => "The ops console (http://jumpbox/) runs a diagnostic against a host you supply. What if you append  ; id  to it?  ?host=127.0.0.1;id",
    's2_dc'        => "The domain controller (http://dc/) wants domain admin credentials. The internal database handed you a service account, use it: ?user=...&pass=...",
  ];
}
