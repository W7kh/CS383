# Rentify – Setup Guide (running the project on another computer)

This guide is for someone who **received the project** (by GitHub or as a zip/folder) and wants to run it on their own
Windows laptop. It takes about 15 minutes.

---

## Part A – For the person sharing the project

Choose one way to share:

| Way | What to do | Notes |
|---|---|---|
| **GitHub (recommended)** | Commit and push the project, send the repository link. | `.env`, `vendor/` and `public/storage` are git-ignored, so the receiver runs `composer install` (needs internet). |
| **Zip / USB** | Zip the whole `rental-management-system` folder **without** `vendor\` (to keep it small) or **with** it (if the receiver has no internet for Composer). | Do **not** zip `.env` if you share it publicly — it contains the `APP_KEY`. Between team members it is fine. |

The database is **not** inside the project folder (it lives in your MySQL). The receiver creates it again from the
migrations and seeders, and gets exactly the same demo data.

---

## Part B – For the person receiving the project

### 1. Install the tools (once)

1. Install **Laragon** (Full edition) from https://laragon.org. It contains Apache, MySQL, PHP and Composer.
2. Make sure Laragon uses **PHP 8.3 or newer**: right-click the Laragon window → *PHP* → *Version*.
3. Enable the PHP extensions the project needs: right-click → *PHP* → *Extensions* and tick
   **soap**, **pdo_mysql**, **pdo_sqlite**, **mbstring**, **intl**, **fileinfo**.
4. Click **Start All** in Laragon.

> **Important:** run all commands in the **Laragon Terminal** (Laragon window → *Terminal*).
> In a normal PowerShell/CMD window `php`, `composer` and `mysql` are usually *not recognized*.

Check:
```bash
php -v                     # PHP 8.3.x or newer
php -m | findstr soap      # must print "soap"
composer -V
```

### 2. Put the project in the right folder

The folder **must** be:
```
C:\laragon\www\rental-management-system
```
- From GitHub:
  ```bash
  cd C:\laragon\www
  git clone <repository-link> rental-management-system
  ```
- From a zip: extract it so that `C:\laragon\www\rental-management-system\artisan` exists
  (not `...\rental-management-system\rental-management-system\artisan`).

Laragon creates the website address from the folder name: `rental-management-system` →
**http://rental-management-system.test**. Keep this exact name, otherwise see [Different folder name](#different-folder-name-or-no-laragon).

Then right-click the Laragon window → *Apache* → **Reload** (allow the administrator prompt; Laragon adds the
`.test` address to the Windows hosts file).

### 3. Install and configure

In the Laragon Terminal:

```bash
cd C:\laragon\www\rental-management-system

# 3.1 PHP libraries (skip if the folder already has a "vendor" folder)
composer install

# 3.2 Environment file (skip both lines if a ".env" file already exists)
copy .env.example .env
php artisan key:generate
```

Open `.env` and check these lines (Laragon's MySQL has user `root` and an **empty** password by default):
```
APP_URL=http://rental-management-system.test
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rentify
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Create the database with demo data

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS rentify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
```
This creates all tables and fills them with 14 users, 22 cars, 144 bookings, payments and maintenance records.
(You can also create the database with HeidiSQL: Laragon → *Database*.)

### 5. Link the upload folder (car photos)

```bash
rmdir public\storage
php artisan storage:link
```
The first line removes a broken link that may have been copied with the project — if it says
*"cannot find the file"*, that is fine. If `storage:link` fails with a permission error, open the Laragon Terminal
**as administrator** and run it again.

### 6. Open the website

Go to **http://rental-management-system.test** and log in (password for every account: `password`):

| Role | Email |
|---|---|
| Admin | `admin@rentify.test` |
| Agent | `agent@rentify.test` |
| Customer | `customer@rentify.test` |

### 7. Check that everything works

```bash
php artisan test                 # all tests should pass (uses an in-memory SQLite DB, your data is safe)
php artisan rentify:soap-demo    # calls the SOAP web service and prints the XML
```
- REST API: import `docs/postman/Rentify.postman_collection.json` into Postman and run **Login** first.
- SOAP in SoapUI: new SOAP project with WSDL `http://rental-management-system.test/soap?wsdl`.

---

## Different folder name or no Laragon

If the project is in another folder (e.g. `C:\laragon\www\rentify` → `http://rentify.test`) or you use
`php artisan serve` instead of Laragon (→ `http://localhost:8000`), change the address in **three** places:

1. `.env` → `APP_URL=http://localhost:8000` (or your `.test` address), then run `php artisan config:clear`.
2. Postman → collection variable `base_url`.
3. `public/wsdl/rentify.wsdl` → the last lines: `<soap:address location="http://localhost:8000/soap"/>`
   (only needed for SoapUI; `php artisan rentify:soap-demo` already uses `APP_URL`).

---

## Troubleshooting

| Problem | Solution |
|---|---|
| `'php' is not recognized` | Use the **Laragon Terminal**, not a normal PowerShell/CMD window. |
| Browser: *site can't be reached* for `rental-management-system.test` | Laragon → *Apache* → *Reload* (accept the admin prompt). Check that the folder name is exactly `rental-management-system`. Or use `php artisan serve`. |
| Page shows the folder listing or *Not Found* for every link | The site must point to the `public` folder — this happens automatically with Laragon's `.test` address; don't open `localhost/rental-management-system`. |
| `500 – No application encryption key` | `php artisan key:generate` |
| `SQLSTATE[HY000] [1049] Unknown database 'rentify'` | Create the database (step 4). |
| `SQLSTATE[HY000] [1045] Access denied for user 'root'` | Put your MySQL password in `DB_PASSWORD` in `.env`, then `php artisan config:clear`. |
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL is not running: Laragon → *Start All*. |
| `could not find driver` | Enable `pdo_mysql` (website) / `pdo_sqlite` (tests) in Laragon → *PHP* → *Extensions*. |
| `Class "SoapServer" not found` / SOAP fails | Enable the **soap** extension and restart Laragon. |
| `composer install` fails with a PHP version error | Switch Laragon to PHP 8.3+ (*PHP* → *Version*). |
| Car photos are broken images | Step 5 (`storage:link`). |
| `rmdir public\storage` says *"The directory is not empty"*, or `storage:link` says *"already exists"* | The zip turned the link into a normal folder. Move any photos from `public\storage\cars` to `storage\app\public\cars`, delete the `public\storage` folder in Explorer, then run `php artisan storage:link`. |
| Cannot log in with the test accounts | The database was not seeded: `php artisan migrate:fresh --seed`. |
| Old page / translation / config still showing | `php artisan optimize:clear` |

> `php artisan migrate:fresh --seed` **deletes all data** and rebuilds the demo data. Use it whenever you want a clean
> start, but not if you want to keep changes you made in the app.

More details: [README.md](README.md) · documentation in [docs/](docs/).
