# Breach Range

A self-hosted, multi-stage **offensive-security CTF**. You run it on a VM, hand out an address,
and anyone can play from their browser and a shell. It is built to teach the attacker mindset
end to end, not just isolated tricks.

> **Isolated, trusted network only.** The targets are deliberately vulnerable by design. Never
> expose them on a public or shared network. Run on a VM behind NAT, bridged, or host-only.

## What it is

You are assessing a fictional company, **Kestrel Freight Solutions**, a logistics firm that
rushed its systems to launch and cut corners doing it. The engagement runs across three
escalating environments:

- **Stage 1, the perimeter** — its internet-facing customer portal and partner API.
- **Stage 2, inside the fence** — the internal corporate network behind the perimeter.
- **Stage 3, cloud cover** — the company's cloud account.

**30 flags** in total. Each flag is one real vulnerability you have to find and exploit. It is in
the spirit of DVWA / OWASP Juice Shop, but as a full campaign with a scoring console, lessons,
quizzes, and a leaderboard.

## The intention

Practice real tradecraft the way an engagement actually flows: recon, find a foothold, escalate,
pivot, loot, repeat. Along the way you cover web and API exploitation, post-exploitation and
lateral movement, pivoting into an internal network, credential chaining, and cloud attack paths.
Every flag you capture unlocks a short debrief, what the weakness is, why it matters to the
business, and how it should have been fixed, plus a quiz. So you leave understanding both the
attack and the defence.

## How to think about it

- **Enumerate before you attack.** Look at everything a target exposes. Read responses, errors,
  comments, odd endpoints. The way in is usually something someone left lying around.
- **One flag = one real exploit.** You cannot guess or forge flags; you capture them by actually
  doing the thing. Capture it, then submit it on the console.
- **Chain your access.** A foothold in one place is the doorway to the next. What you loot early,
  a password, a key, a credential, tends to open a later door. Keep notes.
- **Work the story.** Each environment hands you the thread to the next. Follow it.
- **Stuck? Buy a hint.** Every challenge has a hint that costs points. Use it when you are truly
  blocked, not before.

## The stages

| Stage | Theme | Environment | Flags |
|-------|-------|-------------|-------|
| 1 | Last Mile | Perimeter web app + partner API | 21 |
| 2 | Inside the Fence | Internal corporate network | 6 |
| 3 | Cloud Cover | Cloud account | 3 |

Clear every flag in a stage to unlock the next. Clear all three for the **campaign victory screen**.
Difficulty ramps up: Stage 1 is the gentle on-ramp with the most guidance; Stages 2 and 3 give you
less and expect you to enumerate and chain on your own.

## The rules

- **Screenshot every flag.** Keep a running document of your screenshots, that is your evidence
  for each challenge. A flag with no proof of exploitation does not count.
- **Flags are personal.** Every flag is unique to you, so there is nothing to share or copy from
  someone else.
- **Submit on the console, play fair.** Capture flags by exploiting, not by cheating the scoring.
- **Isolated network only.** The targets are intentionally insecure; keep them off untrusted networks.

## How scoring works

1. Open the **console** in your browser and enlist a handle.
2. **Launch the target** (this personalises your flags).
3. Attack, capture a flag, and **submit** it on the console.
4. Each capture unlocks a lesson and a quiz. Flags and quizzes earn points; hints cost points.
5. The **leaderboard** ranks by flags first, then by who got there fastest. (Leaderboard is
   instructor-only.)

---

## Setup on a VM

**You need:** a Linux VM (Ubuntu works well) with Docker, the Docker Compose plugin, and git,
and a network adapter that gives the VM a reachable IP (bridged or host-only in your hypervisor).

1. **Install prerequisites** (once):
   ```bash
   sudo apt update && sudo apt install -y git docker.io docker-compose-plugin
   sudo usermod -aG docker $USER && newgrp docker
   ```
2. **Get the code:**
   ```bash
   git clone <your-repository-url> && cd breach-range
   ```
3. **Bring it up:**
   ```bash
   ./scripts/run.sh up
   ```
   It will prompt for an instructor password, the host ports, and the public IP (detected from the
   VM, pick from the list), wait for everything to finish booting, and then print the addresses and
   confirm they are reachable.
4. **Hand out the address it prints.** Players open the console in a browser and attack the target
   at the shown IP and ports. If `ufw` is active, the script tells you which ports to open.

## Using `scripts/run.sh`

| Command | What it does |
|---------|--------------|
| `./scripts/run.sh up` | First-time / full setup. Prompts for ports, IP, instructor password. Data **persists** across restarts. |
| `./scripts/run.sh update` | **Update live:** apply new code while it's running, keeping everyone's progress and your settings, only changed web services blip for a few seconds. |
| `./scripts/run.sh reset` | **Clean start:** wipe all players, progress, scores and audit, then start fresh (asks you to confirm). |
| `./scripts/run.sh down` | Stop and remove the whole stack and its data. |
| `./scripts/run.sh test` | Quick smoke test that the services answer. |

**Clean start, quick guide:**
- On a **brand-new machine** it is clean automatically (data is per-machine).
- On the **same machine**, run `./scripts/run.sh reset` when you want a fresh board.

**Updating while people are playing:** pull the new code and apply it in place, progress is kept
(it lives in the database volumes, which are never touched) and only the changed web containers
restart for a few seconds; internal services update with no downtime:
```bash
git pull && ./scripts/run.sh update
```
Only `reset` and `down` remove data, so never run those mid-event.

The first `up` generates strong secrets into a local `.env` (gitignored); keep that file private.
Change the instructor password from its default before hosting.

## Hosting notes

- Give the VM a **bridged** or **host-only** adapter so it has a LAN IP others can reach; `run.sh`
  detects the VM's real addresses and lets you choose, it will not let you hand out an address the
  VM does not actually have (there is an advanced option for cloud/NAT setups).
- After boot, `run.sh` tests the target and console on the chosen IP and reports `[OK]` or not.
- Open firewall ports if prompted.

## Layout

```
web/       Stage 1 target (web portal + partner API)
console/   the scoring console (accounts, flags, lessons, quizzes, leaderboard, audit)
stage2/    Stage 2 internal services
stage3/    Stage 3 cloud services
db/        database init
scripts/   run.sh helper
docs/      STORYLINE.md (narrative)
```

## Other docs

- `SECURITY.md` — how the scoring system is protected from players (network isolation, per-stage
  secrets, tamper-evident audit). Operator reading.
- `docs/STORYLINE.md` — the narrative and the intent behind the campaign. No solutions.
- The instructor answer key is kept **local only** (gitignored) and is not part of this repo.
