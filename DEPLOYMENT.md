# Deployment & Setup Guide

## 1. Local Setup (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Initialize the MySQL database and `contact_messages` table:
   ```powershell
   php scripts/init-db.php
   ```
3. Set an admin password for `/admin.php`:
   ```powershell
   php scripts/set-admin-password.php
   ```
4. Open `http://localhost/my-php-app/` for your public profile and `http://localhost/my-php-app/admin.php` for the message inbox.

---

## 2. Production Hosting on InfinityFree

1. **Create the MySQL Database on InfinityFree**
   - Log into the InfinityFree **Client Area → Control Panel → MySQL Databases**.
   - Create a database (for example `if0_12345678_profile`).
   - Note the 4 values shown:
     - **MySQL Host Name** (e.g. `sql207.infinityfree.com` — **not** `localhost`)
     - **Database Name** (e.g. `if0_12345678_profile`)
     - **MySQL User Name** (e.g. `if0_12345678`)
     - **MySQL Password**

2. **Import the Table Schema**
   - In Control Panel, open **phpMyAdmin** for your new database.
   - Click **Import**, select `database/schema.sql`, and click **Go**.

3. **Configure Production Credentials**
   - In `config/database.php`, update `host`, `dbname`, `username`, and `password` with your InfinityFree MySQL details.
   - In `config/app.php`:
     - Set `'env' => 'production'`
     - Set `'app_key'` to a unique random 32+ character string
     - Ensure `'admin_password_hash'` is populated (generate it locally first with `php scripts/set-admin-password.php`).

4. **Upload Files**
   - Upload the project files into your domain's `htdocs/` directory via File Manager or FTP (exclude `storage/*.log` and `storage/*.jsonl`).
   - Visit your site URL and test submitting the contact form, then verify the message appears in `/admin.php` and phpMyAdmin.
