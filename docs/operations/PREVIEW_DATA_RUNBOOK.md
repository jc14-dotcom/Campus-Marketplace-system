# Preview Data Runbook (Temporary Screenshot Dataset)

This runbook creates and removes a preview-only dataset for system screenshots.

## What This Setup Includes

- Main pages only: marketplace, sellers, seller profile, saved items, product page, chat, and my listings.
- Local profile/product/chat files copied to storage from internet sample images.
- No blocked users and no block relationships.
- Repeatable cleanup workflow.

## Preview Login

- Email: alex.rivera@campusmarket.local
- Password: password

## 1) Create A Separate Preview Database

Use MySQL to create a dedicated preview database.

```powershell
mysql -u root -e "CREATE DATABASE IF NOT EXISTS marketplace_preview CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## 2) Point The Session To Preview DB (PowerShell)

Set environment variables only in your current terminal session.

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_HOST = "127.0.0.1"
$env:DB_PORT = "3306"
$env:DB_DATABASE = "marketplace_preview"
$env:DB_USERNAME = "root"
$env:DB_PASSWORD = ""
```

## 3) Build Schema And Seed Preview Data

```powershell
php artisan migrate:fresh --force
php artisan preview:seed
```

## 4) Screenshot Pass

Use the preview login account and capture:

1. Marketplace home
2. Product detail
3. Sellers directory
4. Seller profile
5. Saved items
6. Chat page
7. My listings (optional)

## 5) Purge Preview Data

Run purge while still connected to the preview database.

```powershell
php artisan preview:purge
```

## 6) Optional Hard Reset

If you are done with poster captures, drop the preview database.

```powershell
mysql -u root -e "DROP DATABASE IF EXISTS marketplace_preview;"
```

## 7) Switch Back To Your Normal DB

Set DB variables back to your default local database for the same terminal session.

```powershell
$env:DB_DATABASE = "marketplace"
php artisan optimize:clear
```

## Commands Added

- `php artisan preview:seed`
- `php artisan preview:purge`

Both commands operate on whichever database connection is active in your current environment.
