#!/usr/bin/env bash
# Breach Range helper. Usage: ./scripts/run.sh [up|update|down|reset|test]
#   up     first-time / full setup (prompts for ports, IP, instructor password).
#   update apply code changes in place, keeps ALL data and settings, minimal downtime.
#   reset  wipe all databases (players, progress, scores, audit) for a clean start.
#   down   stop and remove the stack and its data.
# A brand-new machine always starts clean (volumes are per-machine).
# `up` generates machine secrets into .env, detects the VM's real IP(s) and lets you
# pick from them (with an advanced override for cloud/NAT), prompts for the instructor
# password and ports, brings the stack up, then tests that it is actually reachable.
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

set_env() {             # $1=KEY $2=VALUE; upsert into .env so settings persist
  local k="$1" v="$2"; touch .env
  { grep -v "^${k}=" .env 2>/dev/null || true; printf '%s=%s\n' "$k" "$v"; } > .env.tmp
  mv .env.tmp .env
}

detect_ips() {          # the VM's real, routable IPv4 addresses (no loopback / virtual bridges)
  if command -v ip >/dev/null 2>&1; then
    ip -4 -o addr show scope global 2>/dev/null \
      | awk '$2 !~ /^(docker|br-|veth|lo|virbr|vmnet|vboxnet|tun|tap|wg|tailscale|zt|cni|flannel|kube|cali)/ {split($4,a,"/"); print a[1]}'
  else
    hostname -I 2>/dev/null | tr ' ' '\n' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | grep -v '^127\.'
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

reachable() { curl -fsS --max-time 4 "$1" >/dev/null 2>&1 && echo OK || echo UNREACHABLE; }

case "${1:-up}" in
  up)
    for v in PEPPER_S1 PEPPER_S2 PEPPER_S3 AUDIT_SECRET CONSOLEDB_ROOT CONSOLEDB_PASS; do ensure_secret "$v"; done

    # --- choose the public IP: detected addresses by default, advanced override -
    mapfile -t CANDS < <(detect_ips)
    [ "${#CANDS[@]}" -gt 0 ] || CANDS=("127.0.0.1")
    IS_DETECTED=1
    if [ -n "${PUBLIC_HOST:-}" ]; then
      printf '%s\n' "${CANDS[@]}" | grep -qx "$PUBLIC_HOST" || IS_DETECTED=0
    elif [ -t 0 ]; then
      echo "Addresses detected on this VM:"
      i=1; for c in "${CANDS[@]}"; do echo "  $i) $c"; i=$((i+1)); done
      echo "  $i) Other (advanced: a cloud/NAT/forwarded address that is NOT on this VM)"
      read -rp "Which should players use? [1]: " sel; sel="${sel:-1}"
      if [ "$sel" = "$i" ]; then
        read -rp "  Enter the IP/host players will use: " PUBLIC_HOST
        IS_DETECTED=0
        echo "  (note: $PUBLIC_HOST is not on this VM; only use it if a NAT/proxy routes to it)"
      else
        PUBLIC_HOST="${CANDS[$((sel-1))]:-${CANDS[0]}}"
      fi
    else
      PUBLIC_HOST="${CANDS[0]}"
    fi

    INSTRUCTOR_PASSWORD="$(ask_secret 'Instructor password for the Rebonametlholofa (leaderboard) page' INSTRUCTOR_PASSWORD)"
    if [ -z "$INSTRUCTOR_PASSWORD" ]; then
      INSTRUCTOR_PASSWORD="$(grep '^INSTRUCTOR_PASSWORD=' .env 2>/dev/null | head -1 | cut -d= -f2-)"
      if [ -n "$INSTRUCTOR_PASSWORD" ]; then echo "  (keeping the saved instructor password)"
      else INSTRUCTOR_PASSWORD='change-me-instructor'; echo "  (using default; change it next time)"; fi
    fi
    TARGET_PORT="$(ask 'Target port'  8080 TARGET_PORT)"
    CONSOLE_PORT="$(ask 'Console port' 8081 CONSOLE_PORT)"
    export BIND_HOST="${BIND_HOST:-0.0.0.0}" INSTRUCTOR_PASSWORD TARGET_PORT CONSOLE_PORT PUBLIC_HOST
    # persist so `update` (and plain docker compose) reuse these with no prompting
    set_env BIND_HOST "$BIND_HOST"; set_env TARGET_PORT "$TARGET_PORT"; set_env CONSOLE_PORT "$CONSOLE_PORT"
    set_env PUBLIC_HOST "$PUBLIC_HOST"; set_env INSTRUCTOR_PASSWORD "$INSTRUCTOR_PASSWORD"
    docker compose up --build -d --remove-orphans

    # --- reachability test: wait for BOTH services to finish booting ---------
    echo; printf "Waiting for services to finish booting (DB init can take a minute)"
    ready=0
    for i in $(seq 1 90); do
      if curl -fsS --max-time 2 "http://127.0.0.1:${CONSOLE_PORT}/index.php" >/dev/null 2>&1          && curl -fsS --max-time 2 "http://127.0.0.1:${TARGET_PORT}/index.php" >/dev/null 2>&1; then
        ready=1; break
      fi
      printf "."; sleep 2
    done
    echo
    [ "$ready" = 1 ] && echo "Both services are up." || echo "Timed out waiting; reporting current state."
    LOCAL_C="$(reachable "http://127.0.0.1:${CONSOLE_PORT}/index.php")"
    LOCAL_T="$(reachable "http://127.0.0.1:${TARGET_PORT}/index.php")"
    PUB_C="$(reachable "http://${PUBLIC_HOST}:${CONSOLE_PORT}/index.php")"
    PUB_T="$(reachable "http://${PUBLIC_HOST}:${TARGET_PORT}/index.php")"
    echo "=============================================================="
    echo " Give players this address: $PUBLIC_HOST"
    echo " Target (attack this):    http://$PUBLIC_HOST:$TARGET_PORT      [$PUB_T]"
    echo " Console (submit flags):  http://$PUBLIC_HOST:$CONSOLE_PORT      [$PUB_C]"
    echo " Rebonametlholofa (you):  http://$PUBLIC_HOST:$CONSOLE_PORT/rebonametlholofa.php"
    echo "=============================================================="
    if [ "${IS_DETECTED:-1}" = "0" ]; then
      echo " Note: $PUBLIC_HOST is a NAT/cloud address. This test runs from the VM and may not"
      echo "       reflect what players see, verify from a player machine."
    fi
    if [ "$PUB_C" != "OK" ] || [ "$PUB_T" != "OK" ]; then
      echo " !! Not fully reachable at $PUBLIC_HOST from the VM (locally: console=$LOCAL_C, target=$LOCAL_T)."
      if [ "$LOCAL_C" = "OK" ] && [ "$LOCAL_T" = "OK" ]; then
        echo "    Both apps are up locally but $PUBLIC_HOST is blocked externally. Likely a firewall:"
        echo "      sudo ufw allow ${TARGET_PORT}/tcp && sudo ufw allow ${CONSOLE_PORT}/tcp"
      else
        echo "    A service did not answer locally, give it a few more seconds, or check:"
        echo "      docker compose ps   /   docker compose logs target consoledb targetdb"
      fi
    else
      echo " Reachable and working from the VM. Hand out $PUBLIC_HOST."
    fi
    echo " Reminder: run this only on an isolated, trusted network."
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
  reset)
    echo "This WIPES all players, progress, scores and the audit log (both databases)."
    read -rp "Type 'yes' for a clean start: " c
    [ "$c" = "yes" ] || { echo "Aborted, nothing changed."; exit 0; }
    docker compose down -v --remove-orphans
    echo "Databases wiped. Bringing up a fresh instance..."
    bash "$0" up
    ;;
  update)
    echo "Updating in place: rebuilding changed services, keeping all data and settings."
    echo "(Progress lives in the database volumes and is NOT touched. Only changed web"
    echo " containers restart for a few seconds; the databases stay up.)"
    docker compose up -d --build --remove-orphans
    echo "Update complete. Everyone's progress is intact."
    ;;
  *) echo "usage: $0 [up|update|down|reset|test]"; exit 1 ;;
esac
