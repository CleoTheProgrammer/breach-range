#!/usr/bin/env bash
# Breach Range helper. Usage: ./scripts/run.sh [up|down|test]
# `up` generates strong machine secrets (per-stage flag peppers, console DB
# passwords, audit secret) into .env on first run, then prompts for the instructor
# password, host ports and public IP. Non-interactive? Set INSTRUCTOR_PASSWORD /
# TARGET_PORT / CONSOLE_PORT / PUBLIC_HOST in the environment to skip prompts.
set -euo pipefail
cd "$(dirname "$0")/.."

gen() { openssl rand -hex 24 2>/dev/null || head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n'; }

ensure_secret() {       # $1=env var name; write a strong random value to .env if absent
  local var="$1"; touch .env
  if ! grep -q "^${var}=" .env; then
    printf '%s=%s\n' "$var" "$(gen)" >> .env
    echo "  (generated $var into .env)"
  fi
}

ask() {                 # $1=label  $2=default  $3=env var name
  local label="$1" def="$2" var="$3" val
  if [ -n "${!var:-}" ]; then echo "${!var}"; return; fi
  if [ -t 0 ]; then read -rp "$label [$def]: " val; echo "${val:-$def}"; else echo "$def"; fi
}

ask_secret() {          # $1=label  $2=env var name   (typed input is hidden)
  local label="$1" var="$2" val
  if [ -n "${!var:-}" ]; then echo "${!var}"; return; fi
  if [ -t 0 ]; then read -rsp "$label: " val; echo >&2; echo "$val"; else echo ""; fi
}

case "${1:-up}" in
  up)
    # Machine secrets, generated once into .env (gitignored), read by docker compose.
    for v in PEPPER_S1 PEPPER_S2 PEPPER_S3 AUDIT_SECRET CONSOLEDB_ROOT CONSOLEDB_PASS; do ensure_secret "$v"; done
    DEF_IP="$(hostname -I 2>/dev/null | awk '{print $1}')"; [ -n "$DEF_IP" ] || DEF_IP="127.0.0.1"
    INSTRUCTOR_PASSWORD="$(ask_secret 'Instructor password for the Rebonametlholofa (leaderboard) page' INSTRUCTOR_PASSWORD)"
    if [ -z "$INSTRUCTOR_PASSWORD" ]; then
      INSTRUCTOR_PASSWORD='change-me-instructor'
      echo "  (no password entered, using the default 'change-me-instructor', change it next time)"
    fi
    TARGET_PORT="$(ask 'Target port'  8080 TARGET_PORT)"
    CONSOLE_PORT="$(ask 'Console port' 8081 CONSOLE_PORT)"
    PUBLIC_HOST="$(ask 'Public IP' "$DEF_IP" PUBLIC_HOST)"
    if ! hostname -I 2>/dev/null | tr ' ' '
' | grep -qx "$PUBLIC_HOST"; then
      echo "  WARNING: $PUBLIC_HOST is not an address this VM holds. The services bind to all"
      echo "           interfaces, reach them at one of the VM's real IPs: $(hostname -I 2>/dev/null)"
    fi
    export BIND_HOST="${BIND_HOST:-0.0.0.0}" INSTRUCTOR_PASSWORD TARGET_PORT CONSOLE_PORT PUBLIC_HOST
    docker compose up --build -d --remove-orphans
    echo
    echo "=============================================================="
    echo " Give students this IP:   $PUBLIC_HOST"
    echo " They nmap it and find:   $TARGET_PORT (target), $CONSOLE_PORT (console)"
    echo " Target (attack this):    http://$PUBLIC_HOST:$TARGET_PORT"
    echo " Console (submit flags):  http://$PUBLIC_HOST:$CONSOLE_PORT"
    echo " Rebonametlholofa (you):  http://$PUBLIC_HOST:$CONSOLE_PORT/rebonametlholofa.php"
    echo "=============================================================="
    if command -v ufw >/dev/null 2>&1 && sudo -n ufw status 2>/dev/null | grep -q "Status: active"; then
      echo " NOTE: ufw is active. Allow the ports:"
      echo "   sudo ufw allow ${TARGET_PORT}/tcp && sudo ufw allow ${CONSOLE_PORT}/tcp"
    fi
    echo " Reminder: run this only on an isolated lab/classroom network."
    ;;
  down) docker compose down -v --remove-orphans ;;
  test)
    TARGET_PORT="${TARGET_PORT:-8080}"; CONSOLE_PORT="${CONSOLE_PORT:-8081}"
    CONSOLE="http://127.0.0.1:${CONSOLE_PORT}"; TARGET="http://127.0.0.1:${TARGET_PORT}"
    echo "Waiting for services..."
    for i in $(seq 1 40); do curl -fsS "$CONSOLE/index.php" >/dev/null 2>&1 && curl -fsS "$TARGET/index.php" >/dev/null 2>&1 && break || sleep 2; done
    echo "[*] Console up:"; curl -fsS -o /dev/null -w "  %{http_code} $CONSOLE\n" "$CONSOLE/index.php"
    echo "[*] Target up:";  curl -fsS -o /dev/null -w "  %{http_code} $TARGET\n" "$TARGET/index.php"
    echo "[*] Legacy v0 API responds:"; curl -fsS "$TARGET/api/v0/" | grep -o '"flag":' && echo "  (flag field present)"
    echo "Smoke test done. Play from the console."
    ;;
  *) echo "usage: $0 [up|down|test]"; exit 1 ;;
esac
