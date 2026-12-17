#!/usr/bin/env bash
#
# بررسی سلامت فایل‌های پروژه (بدون نیاز به وردپرس).
# اجرا:  bash tests/run-checks.sh
#
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PASS=0
FAIL=0
green="\033[0;32m"; red="\033[0;31m"; blue="\033[0;34m"; off="\033[0m"
ok()   { echo -e "${green}  ✓${off} $1"; PASS=$((PASS+1)); }
bad()  { echo -e "${red}  ✗${off} $1"; FAIL=$((FAIL+1)); }
head() { echo -e "\n${blue}== $1 ==${off}"; }

head "۱) بررسی نحوی اسکریپت نصب (bash -n)"
if bash -n install.sh; then ok "install.sh نحوی درست است."; else bad "install.sh خطای نحوی دارد."; fi
if bash -n tests/run-checks.sh; then ok "run-checks.sh نحوی درست است."; else bad "run-checks.sh خطای نحوی دارد."; fi

head "۲) وجود فایل‌های ضروری"
for f in \
  install.sh README.md LICENSE .gitignore \
  demo/seed.php \
  theme/mobile-shop/style.css \
  theme/mobile-shop/functions.php \
  theme/mobile-shop/front-page.php \
  theme/mobile-shop/assets/css/main.css \
  theme/mobile-shop/assets/js/main.js \
  plugin/mobile-shop-core/mobile-shop-core.php \
  plugin/mobile-shop-core/includes/class-gateway-zarinpal.php \
  plugin/mobile-shop-core/includes/class-gateway-zibal.php \
  plugin/mobile-shop-core/includes/class-gateway-wallet.php \
  plugin/mobile-shop-core/includes/class-wallet.php \
  plugin/mobile-shop-core/includes/class-delivery-note.php \
  plugin/mobile-shop-core/includes/class-channels.php \
  plugin/mobile-shop-core/includes/class-checkout.php \
  plugin/mobile-shop-core/includes/class-demo-importer.php \
  docs/راهنمای-مدیر.md \
  docs/logo-and-products.md ; do
  [[ -f "$f" ]] && ok "$f" || bad "$f پیدا نشد"
done

head "۳) بررسی قالب فرزند بودن (Template: astra)"
if grep -qi '^Template:[[:space:]]*astra' theme/mobile-shop/style.css; then
  ok "style.css قالب پایهٔ astra را اعلام کرده."
else
  bad "style.css خط Template: astra ندارد."
fi

head "۴) بررسی کلید/رمز سخت‌کدشده در کد"
if grep -rniE '(api[_-]?key|secret|password|merchant)[[:space:]]*=[[:space:]]*["'"'"'][A-Za-z0-9]{12,}' \
   theme plugin demo 2>/dev/null | grep -viE 'password.?(new|generate|field|type|input|=""|\x27\x27)' ; then
  bad "ممکن است رمز/کلید سخت‌کدشده وجود داشته باشد (بالا را بررسی کنید)."
else
  ok "کلید یا رمز سخت‌کدشده‌ای پیدا نشد."
fi

head "۵) بررسی نحوی PHP (در صورت نصب بودن php)"
if command -v php >/dev/null 2>&1; then
  php_errors=0
  while IFS= read -r -d '' file; do
    if ! php -l "$file" >/dev/null 2>&1; then
      bad "خطای نحوی: $file"; php_errors=$((php_errors+1))
    fi
  done < <(find theme plugin demo -name '*.php' -print0)
  [[ $php_errors -eq 0 ]] && ok "همهٔ فایل‌های PHP نحوی درست دارند."
else
  echo "  ! php نصب نیست؛ این بخش رد شد (نیاز به اجرای جداگانه با docker/php دارد)."
fi

head "۶) بررسی نحوی JS (در صورت نصب بودن node)"
if command -v node >/dev/null 2>&1; then
  if node --check theme/mobile-shop/assets/js/main.js >/dev/null 2>&1; then
    ok "main.js نحوی درست است."
  else
    bad "main.js خطای نحوی دارد."
  fi
else
  echo "  ! node نصب نیست؛ این بخش رد شد."
fi

echo
echo "----------------------------------------"
echo -e "نتیجه: ${green}${PASS} موفق${off} / ${red}${FAIL} ناموفق${off}"
[[ $FAIL -eq 0 ]] && exit 0 || exit 1
