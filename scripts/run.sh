#!/usr/bin/env bash
# Breach Range helper. Usage: ./scripts/run.sh [up|down|test]
# `up` generates machine secrets into .env, auto-detects the VM's real IP(s) (you
# cannot enter an address the VM does not hold), prompts for the instructor password
# and ports, brings the stack up, then tests that it is actually reachable.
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

detect_ips() {          # the VM's real, routable IPv4 addresses (no loopback, no docker bridges)
  if command -v ip >/dev/null 2>&1; then
    ip -4 -o addr show scope global 2>/dev/null | awk '$2 !~ /^(docker|br-|veth|lo)/ {split($4,a,"/"); print a[1]}'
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

    # --- choose the public IP from the VM's real addresses only -------------
    mapfile -t CANDS < <(detect_ips)
    [ "${#CANDS[@]}" -gt 0 ] || CANDS=("127.0.0.1")
    if [ -n "${PUBLIC_HOST:-}" ] && ! printf '%s\n' "${CANDS[@]}" | grep -qx "$PUBLIC_HOST"; then
      echo "  PUBLIC_HOST=$PUBLIC_HOST is not an address this VM holds; ignoring it."
      PUBLIC_HOST=""
    fi
    if [ -z "${PUBLIC_HOST:-}" ]; then
      if [ "${#CANDS[@]}" -eq 1 ]; then
        PUBLIC_HOST="${CANDS[0]}"
        echo "Detected VM IP: $PUBLIC_HOST"
      elif [ -t 0 ]; then
        echo "This VM has several addresses. Which should students use?"
        i=1; for c in "${CANDS[@]}"; do echo "  $i) $c"; i=$((i+1)); done
        read -rp "Choose [1]: " sel; sel="${sel:-1}"
        PUBLIC_HOST="${CANDS[$((sel-1))]:-${CANDS[0]}}"
      else
        PUBLIC_HOST="${CANDS[0]}"
      fi
    fi

    INSTRUCTOR_PASSWORD="$(ask_secret 'Instructor password for the Rebonametlholofa (leaderboard) page' INSTRUCTOR_PASSWORD)"
    if [ -z "$INSTRUCTOR_PASSWORD" ]; then
      INSTRUCTOR_PASSWORD='change-me-instructor'
      echo "  (no password entered, using the default 'change-me-instructor', change it next time)"
    fi
    TARGET_PORT="$(ask 'Target port'  8080 TARGET_PORT)"
    CONSOLE_PORT="$(ask 'Console port' 8081 CONSOLE_PORT)"
    export BIND_HOST="${BIND_HOST:-0.0.0.0}" INSTRUCTOR_PASSWORD TARGET_PORT CONSOLE_PORT PUBLIC_HOST
    docker compose up --build -d --remove-orphans

    # --- reachability test --------------------------------------------------
    echo; echo "Waiting for services to answer..."
    for i in $(seq 1 30); do curl -fsS --max-time 2 "http://127.0.0.1:${CONSOLE_PORT}/index.php" >/dev/null 2>&1 && break || sleep 2; done
    LOCAL_C="$(reachable "http://127.0.0.1:${CONSOLE_PORT}/index.php")"
    PUB_C="$(reachable "http://${PUBLIC_HOST}:${CONSOLE_PORT}/index.php")"
    PUB_T="$(reachable "http://${PUBLIC_HOST}:${TARGET_PORT}/index.php")"
    echo "=============================================================="
    echo " Give students this IP:   $PUBLIC_HOST"
    echo " Target (attack this):    http://$PUBLIC_HOST:$TARGET_PORT      [$PUB_T]"
    echo " Console (submit flags):  http://$PUBLIC_HOST:$CONSOLE_PORT      [$PUB_C]"
    echo " Rebonametlholofa (you):  http://$PUBLIC_HOST:$CONSOLE_PORT/rebonametlholofa.php"
    echo " They nmap $PUBLIC_HOST and find ports $TARGET_PORT and $CONSOLE_PORT."
    echo "=============================================================="
    if [ "$PUB_C" != "OK" ] || [ "$PUB_T" != "OK" ]; then
      echo " !! Not reachable at $PUBLIC_HOST (locally: console=$LOCAL_C)."
      if [ "$LOCAL_C" = "OK" ]; then
        echo "    The app is up but $PUBLIC_HOST is blocked. Likely a firewall:"
        echo "      sudo ufw allow ${TARGET_PORT}/tcp && sudo ufw allow ${CONSOLE_PORT}/tcp"
        echo "    Or you are browsing from another host that cannot route to $PUBLIC_HOST."
      else
        echo "    The app did not answer locally either, check: docker compose ps / logs."
      fi
    else
      echo " Reachable and working. Hand out $PUBLIC_HOST."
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
