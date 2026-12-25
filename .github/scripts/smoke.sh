#!/usr/bin/env bash
set -euo pipefail

BASE="${APP_URL:-http://127.0.0.1:8080}"
TMP="$(mktemp -d)"
ADMIN_JAR="$TMP/admin.cookies"
STUDENT_JAR="$TMP/student.cookies"
trap 'rm -rf "$TMP"' EXIT

fail() { echo "FAIL: $*" >&2; exit 1; }
pass() { echo "PASS: $*"; }

extract_csrf() {
  grep -o 'name="csrf_token" value="[^"]*"' | head -n1 | sed -E 's/.*value="([^"]*)".*/\1/'
}

# 1. Landing page renders.
code=$(curl -sS -o "$TMP/landing.html" -w '%{http_code}' "$BASE/")
[ "$code" = "200" ] || fail "landing page returned $code"
grep -q "UniGate" "$TMP/landing.html" || fail "landing page missing UniGate"
pass "landing page"

# 2. Protected route redirects anonymous users to login.
code=$(curl -sS -o /dev/null -w '%{http_code}' "$BASE/admin/dashboard")
[ "$code" = "302" ] || fail "anonymous /admin/dashboard returned $code (expected 302)"
pass "anonymous redirect"

# 3. Login without CSRF token is rejected.
code=$(curl -sS -o /dev/null -w '%{http_code}' -X POST \
  -d "email=admin@unigate.com&password=password123" "$BASE/auth/login")
[ "$code" = "419" ] || fail "login without CSRF returned $code (expected 419)"
pass "CSRF rejection on login"

# 4. Admin login with CSRF token succeeds.
curl -sS -c "$ADMIN_JAR" "$BASE/auth/login" -o "$TMP/login.html"
token=$(extract_csrf < "$TMP/login.html")
[ -n "$token" ] || fail "no CSRF token on login page"
code=$(curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o /dev/null -w '%{http_code} %{redirect_url}' \
  -X POST --data-urlencode "csrf_token=$token" \
  --data-urlencode "email=admin@unigate.com" \
  --data-urlencode "password=password123" \
  "$BASE/auth/login")
case "$code" in
  302*"/admin/dashboard") ;;
  *) fail "admin login returned: $code" ;;
esac
code=$(curl -sS -b "$ADMIN_JAR" -o "$TMP/admin.html" -w '%{http_code}' "$BASE/admin/dashboard")
[ "$code" = "200" ] || fail "admin dashboard returned $code"
grep -q "/admin/manage-users" "$TMP/admin.html" || fail "admin dashboard missing navigation"
pass "admin login and dashboard"

# 5. Admin management pages render.
for path in /admin/manage-users /admin/manage-courses; do
  code=$(curl -sS -b "$ADMIN_JAR" -o "$TMP/page.html" -w '%{http_code}' "$BASE$path")
  [ "$code" = "200" ] || fail "$path returned $code"
done
pass "admin management pages"

# 6. Student login and RBAC restriction.
curl -sS -c "$STUDENT_JAR" "$BASE/auth/login" -o "$TMP/login.html"
token=$(extract_csrf < "$TMP/login.html")
[ -n "$token" ] || fail "no CSRF token on student login page"
code=$(curl -sS -b "$STUDENT_JAR" -c "$STUDENT_JAR" -o /dev/null -w '%{http_code} %{redirect_url}' \
  -X POST --data-urlencode "csrf_token=$token" \
  --data-urlencode "email=student@unigate.com" \
  --data-urlencode "password=student123" \
  "$BASE/auth/login")
case "$code" in
  302*"/student/dashboard") ;;
  *) fail "student login returned: $code" ;;
esac
code=$(curl -sS -b "$STUDENT_JAR" -o "$TMP/student.html" -w '%{http_code}' "$BASE/student/dashboard")
[ "$code" = "200" ] || fail "student dashboard returned $code"
code=$(curl -sS -b "$STUDENT_JAR" -o /dev/null -w '%{http_code}' "$BASE/admin/dashboard")
[ "$code" = "403" ] || fail "student accessing /admin/dashboard returned $code (expected 403)"
pass "student login and RBAC"

# 7. Logout requires POST + CSRF.
code=$(curl -sS -b "$ADMIN_JAR" -o "$TMP/admin.html" -w '%{http_code}' "$BASE/admin/dashboard")
[ "$code" = "200" ] || fail "admin dashboard re-check returned $code"
token=$(extract_csrf < "$TMP/admin.html")
[ -n "$token" ] || fail "no CSRF token on admin dashboard"
code=$(curl -sS -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -X POST \
  --data-urlencode "csrf_token=$token" "$BASE/auth/logout")
[ "$code" = "302" ] || fail "logout returned $code (expected 302)"
code=$(curl -sS -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' "$BASE/admin/dashboard")
[ "$code" = "302" ] || fail "after logout /admin/dashboard returned $code (expected 302)"
pass "logout with CSRF"

echo "All UniGate smoke tests passed."
