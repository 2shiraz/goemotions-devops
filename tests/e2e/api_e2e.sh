#!/usr/bin/env bash
# End-to-end API tests against the running Docker Compose stack.
#   Frontend (Nginx) -> PHP API -> Python ML service -> SQLite
# Usage: tests/e2e/api_e2e.sh [frontend_url] [backend_url]
# Exits non-zero on the first failed assertion, which fails the CI quality gate.
set -euo pipefail

WEB="${1:-${E2E_WEB_URL:-http://localhost}}"
API_DIRECT="${2:-${E2E_BACKEND_URL:-http://localhost:8080}}"
API="$WEB/api"                       # same-origin path through the frontend proxy
ORIGIN="${E2E_ORIGIN:-http://localhost}"
RUN_ID="$(date +%s)-$RANDOM"
EMAIL_A="e2e-a-$RUN_ID@example.com"
EMAIL_B="e2e-b-$RUN_ID@example.com"
PASSWORD="e2e-secret-123"

passed=0
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

pass() { passed=$((passed + 1)); printf '  \033[32mPASS\033[0m %s\n' "$1"; }
fail() { printf '  \033[31mFAIL\033[0m %s\n' "$1"; [ -f "$TMP/body" ] && { echo "  response body:"; cat "$TMP/body"; echo; }; exit 1; }

# request METHOD URL [JSON_BODY] [TOKEN] -> sets STATUS, body saved in $TMP/body
request() {
  local method="$1" url="$2" body="${3:-}" token="${4:-}"
  local args=(-s -o "$TMP/body" -w '%{http_code}' -X "$method" "$url" -H 'Accept: application/json')
  [ -n "$body" ] && args+=(-H 'Content-Type: application/json' --data-binary "$body")
  [ -n "$token" ] && args+=(-H "Authorization: Bearer $token")
  STATUS="$(curl "${args[@]}")"
}

expect_status() { [ "$STATUS" = "$1" ] && pass "$2 (HTTP $STATUS)" || fail "$2: expected HTTP $1, got $STATUS"; }
expect_json() {  # expect_json JQ_FILTER EXPECTED DESCRIPTION
  local actual; actual="$(jq -r "$1" "$TMP/body")"
  [ "$actual" = "$2" ] && pass "$3" || fail "$3: expected '$2', got '$actual'"
}

echo "== 1. Platform health =="
request GET "$WEB/"
expect_status 200 "Angular UI is served by Nginx"
grep -q '<app-root' "$TMP/body" && pass "index.html contains the Angular root" || fail "index.html missing <app-root>"
request GET "$WEB/config.json"
expect_json '.apiBaseUrl' '/api' "runtime config.json is generated from .env"
request GET "$API/health"
expect_status 200 "PHP API health through the frontend proxy"
expect_json '.service' 'backend-php' "health reports the PHP service"
expect_json '.database' 'ok' "PHP can reach SQLite"
expect_json '.ml_service' 'ok' "PHP can reach the Python ML service over the Docker network"

echo "== 2. Catalog listing and details =="
request GET "$API/catalog/classes"
expect_status 200 "list sentiment classes"
expect_json '.count' '4' "catalog has 4 classes"
request GET "$API/catalog/classes/Ambiguous"
expect_status 200 "class detail"
expect_json '.class.emotions | index("curiosity") != null' 'true' "Ambiguous includes curiosity"

echo "== 3. Registration and login =="
request POST "$API/auth/register" "{\"name\":\"E2E User\",\"email\":\"$EMAIL_A\",\"password\":\"$PASSWORD\"}"
expect_status 201 "register user A"
TOKEN_A="$(jq -r '.token' "$TMP/body")"
request POST "$API/auth/register" "{\"name\":\"Again\",\"email\":\"$EMAIL_A\",\"password\":\"$PASSWORD\"}"
expect_status 409 "duplicate email is rejected"
request POST "$API/auth/register" '{"name":"","email":"bad","password":"x"}'
expect_status 422 "invalid registration is rejected"
request POST "$API/auth/login" "{\"email\":\"$EMAIL_A\",\"password\":\"wrong-password\"}"
expect_status 401 "wrong password is rejected"
request POST "$API/auth/login" "{\"email\":\"$EMAIL_A\",\"password\":\"$PASSWORD\"}"
expect_status 200 "login user A"
TOKEN_A="$(jq -r '.token' "$TMP/body")"
request GET "$API/auth/me" "" "$TOKEN_A"
expect_json '.user.email' "$EMAIL_A" "session token identifies user A"

echo "== 4. Research inference (PHP -> ML service) and result submission =="
request POST "$API/predictions" '{"text":"hello"}'
expect_status 401 "predictions need a login"
request POST "$API/predictions" '{"text":""}' "$TOKEN_A"
expect_status 422 "empty text is rejected"
request POST "$API/predictions" '{"text":"I am extremely proud and happy about this result!"}' "$TOKEN_A"
expect_status 201 "submit positive comment"
expect_json '.prediction.prediction' 'Positive' "model predicts Positive (matches the notebook)"
expect_json '.prediction.scores | keys | join(",")' 'Ambiguous,Negative,Neutral,Positive' "4 decision scores returned"
expect_json '.prediction.model' 'Linear SVM' "model name passed through"
POSITIVE_ID="$(jq -r '.prediction.id' "$TMP/body")"
request POST "$API/predictions" '{"text":"This is disappointing and makes me angry."}' "$TOKEN_A"
expect_status 201 "submit negative comment"
expect_json '.prediction.prediction' 'Negative' "model predicts Negative (matches the notebook)"

echo "== 5. Stored records: listing and details =="
request GET "$API/predictions" "" "$TOKEN_A"
expect_status 200 "list user A's predictions"
expect_json '.count' '2' "both results were stored"
expect_json '.predictions[0].prediction' 'Negative' "newest record first"
request GET "$API/predictions/$POSITIVE_ID" "" "$TOKEN_A"
expect_status 200 "prediction detail"
expect_json '.prediction.text' 'I am extremely proud and happy about this result!' "detail returns the stored text"

echo "== 6. Isolation between users =="
request POST "$API/auth/register" "{\"name\":\"Other\",\"email\":\"$EMAIL_B\",\"password\":\"$PASSWORD\"}"
TOKEN_B="$(jq -r '.token' "$TMP/body")"
request GET "$API/predictions/$POSITIVE_ID" "" "$TOKEN_B"
expect_status 404 "user B cannot read user A's record"
request GET "$API/predictions" "" "$TOKEN_B"
expect_json '.count' '0' "user B has an empty history"

echo "== 7. CORS on the published PHP port =="
curl -s -o /dev/null -D "$TMP/headers" -X OPTIONS "$API_DIRECT/api/predictions" \
  -H "Origin: $ORIGIN" -H 'Access-Control-Request-Method: POST' \
  -H 'Access-Control-Request-Headers: authorization, content-type'
grep -qi "^HTTP/.* 204" "$TMP/headers" && pass "preflight answered with 204" || fail "preflight status"
grep -qi "^access-control-allow-origin: $ORIGIN" "$TMP/headers" && pass "allowed origin is echoed" || fail "missing Access-Control-Allow-Origin"
grep -qi "^access-control-allow-headers:.*authorization" "$TMP/headers" && pass "Authorization header allowed" || fail "Authorization not allowed"
curl -s -o /dev/null -D "$TMP/headers" "$API_DIRECT/api/health" -H 'Origin: https://not-allowed.example'
grep -qi "^access-control-allow-origin" "$TMP/headers" && fail "unknown origin must not get CORS headers" || pass "unknown origin is refused"

echo "== 8. Logout =="
request POST "$API/auth/logout" "" "$TOKEN_A"
expect_status 204 "logout"
request GET "$API/auth/me" "" "$TOKEN_A"
expect_status 401 "revoked token no longer works"

echo
printf '\033[32mAll %d end-to-end assertions passed.\033[0m\n' "$passed"
