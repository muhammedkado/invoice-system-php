# Invoice System

A small PHP invoice manager: create invoices with line items and live totals, track payment status (Outstanding / Paid / Late), print them as a PDF, and email them to the customer.

## Live demo

**https://invoice.mkado.dev**

| | |
|---|---|
| Email | `demo@invoice.mkado.dev` |
| Password | `demo1234` |

Data resets every night at 03:00 UTC (`deploy/reseed.sh`) — feel free to create, edit, print and delete invoices. Outbound email is disabled on the public demo; sending an invoice shows what *would* have been sent instead of actually sending it.

## Tech stack

- Plain PHP 8.1+ (no framework), PDO/MySQL with prepared statements throughout
- [TCPDF](https://github.com/tecnickcom/TCPDF) for PDF generation, [PHPMailer](https://github.com/PHPMailer/PHPMailer) for email — both pulled in via Composer, not vendored
- Hand-written CSS and vanilla JavaScript for the UI (no framework, no jQuery); Fraunces + Public Sans from Google Fonts

## Local setup

```sh
git clone https://github.com/muhammedkado/invoice-system-php.git
cd invoice-system-php
composer install
cp config.example.php config.php   # fill in your local DB credentials
```

Create the database and load the schema + demo data:

```sh
mysql -u root -e "CREATE DATABASE invoice_system"
mysql -u root invoice_system < database/schema.sql
mysql -u root invoice_system < database/seed.sql   # optional demo data, password: demo1234
```

Run it (the webroot is `public/`, not the repo root):

```sh
php -S localhost:8000 -t public
```

## Project structure

```
public/       webroot — only these files are ever served over HTTP
src/          Invoice.php (PDO, prepared statements) + bootstrap.php (config, session, CSRF)
inc/          shared header/footer/menu includes (outside the webroot)
database/     schema.sql + seed.sql
deploy/       nginx vhost, PHP-FPM pool, deploy + nightly reseed scripts
config.example.php   copy to config.php for local dev (gitignored)
```

`src/`, `inc/`, `database/`, `vendor/` and `config.php` all live outside `public/`, so none of them are reachable over HTTP — no nginx deny rules needed for that.

## Security notes

This app was originally a set of top-level scripts with string-concatenated SQL queries and an unauthenticated delete endpoint. Before deploying it publicly it was rebuilt with:

- **Prepared statements everywhere** (PDO) — no query is built by concatenating request input
- **Every invoice query scoped to the logged-in user's `user_id`**, both in the `WHERE` clause and re-checked in PHP, so one account can never read, edit or delete another account's invoices
- **Hashed passwords** (`password_hash`/`password_verify`) instead of plaintext
- **CSRF tokens** on every state-changing form (login, create, edit, delete, logout)
- **Delete is POST-only** and requires a valid session + CSRF token (previously a bare `?delete=<id>` GET link)
- **Escaped output** (`htmlspecialchars`) everywhere invoice data is rendered
- A restructured `public/` webroot so the PDF library, mailer, database dumps and config are not web-accessible, instead of relying on `.htaccess`/nginx deny rules

If you're running an older clone of this repo: an earlier commit shipped a real Gmail app password inside `sendEmail.php`. That credential has been revoked — if you have your own copy of this repo with real SMTP credentials in history, rotate them too.

## License

MIT — see [LICENSE](LICENSE).
