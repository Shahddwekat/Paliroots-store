# What was fixed

## ⚠️ Do this first
A real Gmail app password was written into `verify.php` and `process_checkout.php`.
If this code was ever pushed to GitHub, the password is public (it stays in the git history even after this fix).
**Revoke it** in Google Account → Security → App passwords, create a new one, and put it only in `.env`.

## Security
| Problem | Fix |
|---|---|
| Gmail password hard-coded in two files | All settings now come from `.env` (`.env.example` provided, `.env` git-ignored) |
| `admin_dashboard.php` had **no login check** – anyone could open it, create admin users, delete products | Requires an admin login; every change also needs a CSRF token |
| `product_save.php`, `product_stock.php`, `update_order_status.php`, `get_order_details.php` were open to anyone (and unused) | Removed |
| Checkout trusted prices sent by the browser (anyone could buy for ₪1) | Server recalculates every price from the catalog/database |
| Stock could go negative | Stock is reserved in one database transaction and can't go below zero |
| Accessory pages used ids 14–21, which collided with database product ids, so checkout could reduce the stock of the wrong product | Every product has a unique id |
| Customer names/addresses were shown unescaped in the admin order popup (a customer could run script in the admin's browser) | Escaped |
| Product names were inserted unescaped into the bag | Escaped |
| Verification code: 6 digits, no attempt limit, stored in plain text, `rand()` | `random_int`, stored hashed, 5 tries per code, 60s resend cooldown |
| `verify.php?email=` let anyone target any account | Email comes from your own session only |
| No CSRF protection on any form | Added to login, sign-up, verify, checkout, account, admin |
| Image upload only checked the file extension | Also checks it's a real image (max 5 MB) |
| SSL certificate checks turned off for email | Turned back on |
| Raw database errors shown to users | Friendly messages; details go to the error log |

## Bugs
- **Sizes were lost:** `addToCart()` ignored the size, so an M and an L of the same hoodie became one line. Size and colour now stay with each line.
- **3-pack bandana sold for ₪82** instead of ₪259 when picked as a colour on the bandana page.
- **Wrong prices on the home page and Our Story** (e.g. Tatreez shirt shown as ₪123, really ₪395).
- **Free-shipping amount differed per page** (788 / 976 / 985). Now one value everywhere.
- **Admin product list showed the second-to-last product twice** and hid the last one (PHP `foreach` by reference without `unset`).
- **Broken links:** `hometeam.php`, `corecollection.php`, `theseaknowsourname.php` (wrong letter case, 404 on Linux hosting) and `Kids Pali Flag Hoodie.php` (page didn't exist – the product now has a normal product page).
- 8 accessory pages, the Land of Olives hoodie and the Lost Fisherman tee had **no working bag** (cart files not included); 4 other pages included the bag twice.
- Collections page was missing Kufiya and Accessories and showed made-up product counts.
- Sea collection showed the Core collection's description.
- Re-registering an unverified email kept the old password.
- Welcome email was sent before the email was verified.
- Promo code box showed "applied" but never changed the total.
- "Save this information" and the newsletter checkbox did nothing.
- Philanthropy jumped down past its hero on every page load.
- Revenue on the dashboard counted cancelled orders.
- No database schema in the repo, so the project couldn't be set up from the README.

## Easier to use
- **One header everywhere** with working search, account/login, wishlist and bag counters, and a mobile menu (the old "Search" and "Country" were dead text).
- **One product page design** for all 34 products: photo gallery with arrows, thumbnails, swipe and keyboard; colour and size pickers; quantity; clear "choose a size" message; "You may also like".
- **Collection pages** with quick-add, hover photo, wishlist hearts, sort by price, and links to the other collections.
- **Shop All** with filters, and a real **search** page.
- **Bag drawer:** quantity buttons, undo after removing, free-shipping progress, closes with Esc, can't check out when empty.
- **Checkout:** errors shown next to each field (no more pop-ups), working promo codes, edit items in place, optional "remember my address", login link, clear demo-payment note, total on the button.
- **Order confirmation page** with status tracker instead of an `alert()` and redirect.
- **Account page:** order history with status, change password, log out.
- **Login/sign-up:** show/hide password, repeat password, keeps your email after an error, returns you to where you were; verification logs you in directly, and the code box submits automatically.
- Help page for shipping, returns, contact, terms and privacy (footer links used to go nowhere).

## How the code is organised now
Product data lives in **one file**: `includes/catalog.php`. The 34 separate product pages were removed;
every product now opens in **one page**, `product.php?p=<id>` (e.g. `product.php?p=nablus-kufiya&variant=Red`).
Admin products use the same page with `product.php?id=<number>`. Collection files are 3-line files using a shared template.
