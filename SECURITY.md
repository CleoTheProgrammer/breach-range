# Security model

The **targets are deliberately vulnerable** (that is the training content). This document is about
protecting the **scoring system** (the console: accounts, flags, leaderboard, audit) so players
cannot bypass or tamper with it, even after fully compromising a target.

## Threat: a player who gets RCE on a target
Getting code execution on the perimeter target (and later the jump box, etc.) is the whole point.
So the scoring system is designed assuming the target is fully attacker-controlled.

## Controls enforced
1. **Network isolation of the scoring system.** The console and its database run on their own
   Docker network (`cnet`) with a **separate MySQL server** (`consoledb`). The target is on
   `tnet`/`corp`/`cloud` and shares **no network** with the console or `consoledb`. A player with
   RCE on a target cannot reach the console, its database, or the scoring data at all, not even to
   attempt a login. The target's own database (`targetdb`, kestrel) holds no scoring data.
2. **Per-stage flag peppers.** Flags are `FLAG{vuln_HMAC(player_key, PEPPER_Sn)}` where Stage 1,
   2 and 3 use different peppers (`PEPPER_S1/S2/S3`). `scripts/run.sh` generates strong random
   peppers into `.env` (gitignored) on first run, never the repo placeholders. A player who reads a
   pepper (e.g. via RCE on that stage's box) can only forge **that one stage's** flags, not the
   whole campaign. The console holds all three peppers and validates each flag with the right one.
3. **Stage-order enforcement.** The console rejects a Stage 2 flag unless Stage 1 is fully cleared,
   and a Stage 3 flag unless Stage 2 is cleared. Stage pages are server-gated too (you cannot open a
   stage you have not unlocked).
4. **Instructor-only surfaces.** The leaderboard (`rebonametlholofa.php`) and audit log
   (`tlareboneodirileng.php`) require an instructor password (`INSTRUCTOR_PASSWORD`), constant-time
   compared; their nav links are hidden from players. The audit log is append-only and HMAC
   hash-chained (`AUDIT_SECRET`), so tampering is detectable.
5. **Hardened console app.** Parameterised queries throughout, output encoding on all rendered
   values, HttpOnly/SameSite session cookies, bcrypt password hashing, and no debug/error exposure.
6. **Generated secrets, not repo defaults.** `run.sh` writes `PEPPER_S1/S2/S3`, `AUDIT_SECRET`,
   `CONSOLEDB_ROOT`, `CONSOLEDB_PASS` to `.env`. Keep `.env` private; it is gitignored.

## Known residual limitation
A player with RCE on a given stage's box can read that stage's pepper from the process environment
and forge that **stage's** remaining flags (not other stages', thanks to per-stage peppers, and not
the scoring database, thanks to network isolation). Eliminating even this requires **one target
instance per player** (flags baked per instance) rather than the shared-target model. For
high-stakes or competitive events, run per-player instances; for classroom training the staged
blast-radius limit is the pragmatic trade-off.

## Operator checklist
- Run via `./scripts/run.sh up` (it generates the secrets). Set a real `INSTRUCTOR_PASSWORD`.
- Keep `.env` secret. Never commit it.
- Run only on an isolated lab/classroom network. The targets are intentionally insecure.
