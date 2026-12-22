# Mobile Shop — WordPress + WooCommerce Storefront

[![Checks](https://github.com/roxanakhaleghi67/mobile-shop-wordpress/actions/workflows/checks.yml/badge.svg)](https://github.com/roxanakhaleghi67/mobile-shop-wordpress/actions/workflows/checks.yml)
[![Live demo](https://img.shields.io/badge/live%20demo-GitHub%20Pages-2ea44f)](https://roxanakhaleghi67.github.io/mobile-shop-wordpress/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-8.3-777bb4)
![WordPress](https://img.shields.io/badge/WordPress-WooCommerce-96588a)

A complete, production-ready online store for **mobile accessories**, built on **WordPress + WooCommerce** with a custom Astra child theme, a custom core plugin, and a one-command installer for a fresh Ubuntu 24.04 server. The interface is **Persian (RTL)**, with Iranian payment gateways, a customer wallet, SMS notifications and SEO built in.

**[Live demo](https://roxanakhaleghi67.github.io/mobile-shop-wordpress/)** · **[فارسی: توضیحات کامل](README.fa.md)**

The demo uses a fresh **aurora** palette (deep indigo night sky with teal-green and violet glows).

![Mobile Shop home page](screenshots/01-home.png)

> The `preview/` folder is a static, click-through build of the design that is published on GitHub Pages, so anyone can explore the store without installing anything. The real, dynamic store runs on WordPress (see *Quick start* below).

## Features

- **Storefront:** announcement bar, hero banner, category grid, best sellers, daily deals, brand strip and trust bar.
- **Live product search (v2):** sticky search bar on every page, AJAX suggestions with image, price, stock and category; keyboard navigation and a 5-minute cache.
- **Filters & sorting (v2):** category chips, min/max price range, in-stock only, clear-filter chips, and seven sort modes including best sellers, cheapest, most viewed and biggest discount.
- **Mobile-first UX (v2):** bottom navigation (home, shop, search, cart with counter, account), hover-zoom product cards, percentage discount and out-of-stock badges, scroll-reveal sections and reduced-motion support.
- **Full WooCommerce shop:** variable products with colours, stock, discounts, coupons, shipping and tax.
- **Customer accounts:** register / log in, saved addresses, order tracking, wishlist and a printable PDF invoice.
- **Wallet:** top up the balance in several steps and with several cards, then pay for orders from the wallet or the gateway.
- **Delivery note & receipt:** a printable page with the recipient's details for each order.
- **Payments:** Zarinpal (with a safe sandbox mode) and Zibal gateways, plus "pay from wallet"; the gateway layer is easy to extend.
- **Order channels:** per-product ordering through Telegram and Bale bots.
- **Notifications:** SMS via Kavenegar or SMS.ir and automatic WooCommerce order e-mails.
- **SEO:** product / organisation / breadcrumb schema, sitemap, robots and Open Graph tags.
- **Admin panel:** sales dashboard, products, orders, customers, stock, a "store support" role and a demo-data importer.
- **Contact form** (shortcode) and **Elementor** support for custom pages.
- **Everything editable from wp-admin:** logo, colours, prices, texts, products and shop settings.

## Tech stack

| Layer | Technology |
|---|---|
| CMS / shop | WordPress (Persian) + WooCommerce |
| Theme | Custom **Astra child theme** (`theme/mobile-shop`), RTL, WooCommerce templates |
| Plugin | Custom **Mobile Shop Core** (`plugin/mobile-shop-core`) |
| Language | PHP 8.3 |
| Database | MariaDB / MySQL 8 |
| Page builder | Elementor (installed automatically) |
| Web server | Nginx + Let's Encrypt (certbot) |
| Server | Ubuntu 24.04 (also 22.04 / Debian 12) |

## Live demo

Open the static demo: **https://roxanakhaleghi67.github.io/mobile-shop-wordpress/**

Pages you can click through: home · product · cart · checkout · wallet · admin panel.

## Quick start (Ubuntu 24.04)

Prerequisites: a **fresh Ubuntu 24.04 server**, **root** (or sudo) access, and a domain whose A record points to the server's IP.

```bash
git clone https://github.com/roxanakhaleghi67/mobile-shop-wordpress.git
cd mobile-shop-wordpress
sudo bash install.sh --domain shop.example.com --email you@example.com
```

Replace `shop.example.com` and `you@example.com` with your own domain and e-mail. The installer sets up Nginx, PHP 8.3, MariaDB, Persian WordPress, WooCommerce, the theme and the plugin, seeds demo data, issues a free Let's Encrypt certificate and enables daily backups. It prints the **site URL, admin user and admin password** at the end.

No domain yet (test on the server IP):

```bash
sudo bash install.sh --skip-ssl --email you@example.com
```

### Installer options

| Option | Purpose |
|---|---|
| `--domain shop.example.com` | Site domain. |
| `--email you@example.com` | Admin e-mail and SSL certificate. |
| `--title "Store name"` | Site title. |
| `--admin-user` / `--admin-pass` | Admin credentials (random if omitted). |
| `--skip-ssl` | Skip the certificate (IP-only test install). |
| `--no-demo` | Do not create the sample products and pages. |

## Project structure

```text
mobile-shop-wordpress/
├── theme/mobile-shop/          # Astra child theme (RTL storefront, WooCommerce templates)
├── plugin/mobile-shop-core/    # Core plugin: admin panel, gateways, wallet, SMS, SEO, contact form
├── demo/seed.php               # Sample data: categories, products, pages, menu
├── docs/                       # Admin guide and logo/product guide (Persian)
├── preview/                    # Static click-through demo (published on GitHub Pages)
├── screenshots/                # README screenshots
├── tests/run-checks.sh         # Fast project health checks
└── install.sh                  # One-command server installer
```

## Screenshots

| Home | Product |
|---|---|
| ![Home](screenshots/01-home.png) | ![Product](screenshots/02-product.png) |

| Cart | Checkout |
|---|---|
| ![Cart](screenshots/03-cart.png) | ![Checkout](screenshots/04-checkout.png) |

| Wallet | Admin panel |
|---|---|
| ![Wallet](screenshots/05-wallet.png) | ![Admin](screenshots/06-admin.png) |

## After install

1. Log in to `wp-admin` (URL, user and password are printed at the end of the install).
2. Set the brand name, logo, colours and phone under **Appearance → Customize → Store settings**.
3. Under **WooCommerce → Settings → Payments → Zarinpal** enter your merchant ID and turn off test mode.
4. Delete the sample products and add your real ones (or reset demo data under **My Store → Demo data**).
5. Place a test order end to end.

A step-by-step administrator guide (Persian) is in [`docs/راهنمای-مدیر.md`](docs/راهنمای-مدیر.md).

## Testing

```bash
bash tests/run-checks.sh
```

The script checks the required files, PHP/Bash/JS syntax, the theme's Astra parent, RTL, and scans for hard-coded keys or passwords. The same checks run in CI on every push (see [`.github/workflows/checks.yml`](.github/workflows/checks.yml)).

## Privacy & demo data

This repository is a **portfolio sample**. The brand, customers and orders you see are **fictional demo data**: no real person, business, address or contact detail appears anywhere in the repository, and **no passwords, API keys or tokens are stored in the code** (all secrets live in `wp-config.php` or the WordPress admin). Payment gateways ship in **sandbox mode** by default.

## License

Released under the **GNU General Public License v2.0 or later** — see [LICENSE](LICENSE). This matches the WordPress theme and plugin licensing.

## Author

**Roxana Khaleghi** — [github.com/roxanakhaleghi67](https://github.com/roxanakhaleghi67)

## See also

- [**Rose Gold Beauty — salon booking & cosmetics store**](https://github.com/roxanakhaleghi67/salon-booking-wordpress) · [live demo](https://roxanakhaleghi67.github.io/salon-booking-wordpress/) — a WordPress booking + shop site built with the same approach.
