# Paliroots — Palestinian Heritage E-Commerce Platform

> A full-stack e-commerce web application celebrating Palestinian culture, products, and heritage.

This was my first web development project, built as part of a Web Programming course. I chose to recreate Paliroots, a real Palestinian clothing and heritage brand, because it felt like a meaningful thing to build.

---

## Overview

Paliroots is a fully functional e-commerce platform for browsing and purchasing Palestinian inspired products, from Kufiya accessories and tatreez-embroidered clothing to jewelry and lifestyle items. It includes a complete shopping experience for customers and a management interface for admins.

---

## Features

**For customers:**
- Browse product collections 
- Register, log in, and manage your account
- Add items to a slide-out cart with real-time updates
- Save products to a wishlist
- Complete a full checkout flow with order processing
- Email verification on registration

**For admins:**
- Dashboard with order and product overview
- Add, edit, and manage product stock
- View and update order statuses
- Separate admin login and logout

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP |
| Frontend | HTML, CSS, JavaScript |
| Database | MySQL |
| Dependencies | Composer |

---

## Project Structure

```
Paliroots/
├── includes/
│   ├── bootstrap.php        # settings (.env), session, database, security helpers
│   ├── catalog.php          # ALL built-in products & collections (edit prices/photos here)
│   ├── header.php / footer.php   # shared navigation, footer and shopping bag
│   ├── product_page.php     # one template for every product page
│   ├── collection_page.php  # one template for every collection page
│   ├── orders.php           # pricing, promo codes, order helpers
│   └── mailer.php           # sending email (PHPMailer)
├── assets/site.css          # shared styles
├── cart.js                  # bag, wishlist, product page behaviour
├── database/schema.sql      # database tables
├── database/make_admin.php  # create the first admin account
├── main.php / home.php      # home pages
├── product.php              # the ONE product page (product.php?p=nablus-kufiya)
├── products.php             # Shop All (filter + sort)
├── search.php               # product search
├── checkout.php             # checkout page
├── process_checkout.php     # checkout API (prices are checked on the server)
├── order_success.php        # order confirmation
├── auth.php / verify.php    # log in, sign up, email verification
├── account.php              # orders + account settings
├── admin_dashboard.php      # admin panel (admins only)
└── [Collection pages]       # 3-line files that use collection_page.php
```

---

## Setup & Installation

1. Clone the repository
   ```bash
   git clone https://github.com/Shahddwekat/Paliroots.git
   cd Paliroots
   ```

2. Install PHP dependencies
   ```bash
   composer install
   ```

3. Create the database: open phpMyAdmin → **Import** → choose `database/schema.sql`
   (or run `mysql -u root < database/schema.sql`).

4. Copy `.env.example` to `.env` and fill in your database and email settings.
   Never commit `.env` – it is already in `.gitignore`.
   On XAMPP without email set up, use `MAIL_LOG_ONLY=1`: emails (including the
   verification code) are written to `logs/mail.log` instead of being sent.

5. Create your admin account:
   ```bash
   php database/make_admin.php you@example.com "a-strong-password"
   ```

6. Put the project in `htdocs` and open `http://localhost/Paliroots/main.php`.
   Log in with your admin account to reach the dashboard.

**Adding or changing a built-in product:** edit `includes/catalog.php` – no new page file is needed,
it appears at `product.php?p=<its-id>` and in its collection automatically.
Products added from the admin dashboard are stored in the database and appear in
Shop All and search automatically.

**Promo codes** (demo): `WELCOME10` (10% off), `SAVE15` (15% off over ₪400), `FREESHIP`.

---

## Product Collections

| Collection | Items |
|-----------|-------|
| Kufiya | Scarves, bandanas, lanyards, ties, wrist lanyards |
| Sea | Fishermen vests, fishnet bags, rugby shirts, tatreez shirts |
| Core | Crewnecks, beanies, windbreakers, water bottles |
| Pali Flag | Hoodies, signet rings, stone bracelets |
| Accessories | Coins, maps, bracelets, necklaces, silk scarves, socks |
| Home | Land of Olive prints, Palestine Varsity pieces |

---

## Developer

**Shahd Dwekat**
Computer Engineering Student
[GitHub](https://github.com/Shahddwekat)

---

## Disclaimer

This is an academic recreation of the real [Paliroots](https://paliroots.com) brand. All product names, designs, and content belong to the original Paliroots brand. This project was built for educational purposes only.
