# HireHub — Installation & Deployment Guide

## 1. Prerequisites
- **OS:** Ubuntu Linux (Oracle VirtualBox VM or WSL) or Windows (XAMPP)
- **Web Server:** Apache2 (`mod_rewrite` enabled, `AllowOverride All`)
- **Database:** MariaDB 10.4+ / MySQL 8.0+
- **PHP:** PHP 8.2+ with `pdo_mysql`, `mbstring`, `xml`, `curl`, `fileinfo`

---

## 2. Ubuntu Linux Setup (Oracle VirtualBox)

### Step 1: Install Apache2, MariaDB, and PHP
```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring php-xml php-curl unzip git
sudo systemctl start apache2 mariadb
```

### Step 2: Deploy Project Files
```bash
sudo git clone https://github.com/mikola-codes/Hirehub.git /var/www/html/hirehub
sudo chown -R www-data:www-data /var/www/html/hirehub
sudo chmod -R 755 /var/www/html/hirehub
sudo chmod -R 775 /var/www/html/hirehub/assets/uploads /var/www/html/hirehub/private_uploads
```

### Step 3: Create Database & Import Schema
```bash
sudo mysql
```
```sql
CREATE DATABASE IF NOT EXISTS hirehub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hirehub_user'@'127.0.0.1' IDENTIFIED BY '<YOUR_DB_PASSWORD>';
GRANT ALL PRIVILEGES ON hirehub_db.* TO 'hirehub_user'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
```
```bash
sudo mysql hirehub_db < /var/www/html/hirehub/database/hirehub_db.sql
```

### Step 4: Configure Local Environment (`config/local.php`)
Create `/var/www/html/hirehub/config/local.php` (ignored by Git):
```php
<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hirehub_db');
define('DB_USER', 'hirehub_user');
define('DB_PASS', '<YOUR_DB_PASSWORD>');
```

### Step 5: Enable `.htaccess` Support
```bash
sudo a2enmod rewrite
```
In `/etc/apache2/sites-available/000-default.conf`, inside `<VirtualHost *:80>`, add:
```apache
<Directory /var/www/html/hirehub>
    AllowOverride All
    Require all granted
</Directory>
```
Restart Apache:
```bash
sudo systemctl restart apache2
```

### Step 6: Access via VirtualBox Host-Only Adapter
1. Attach a **Host-Only Adapter** (Adapter 2) to the VM in VirtualBox Network Settings.
2. Run `hostname -I` in Ubuntu to get the VM IP (e.g., `192.168.56.101`).
3. Open `http://192.168.56.101/hirehub/` in your host browser.

---

## 3. Windows XAMPP Setup (Alternative)
1. Copy the repository into `C:\xampp\htdocs\hirehub\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Import `database/hirehub_db.sql` via phpMyAdmin (`http://localhost/phpmyadmin`).
4. `config/database.php` defaults to `127.0.0.1`, `root`, empty password, `hirehub_db`.
5. Open `http://localhost/hirehub/`.
