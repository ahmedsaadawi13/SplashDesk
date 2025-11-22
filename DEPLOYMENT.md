# SplashDesk - Production Deployment Guide

Complete guide for deploying SplashDesk to production servers.

## Table of Contents

1. [Server Requirements](#server-requirements)
2. [Pre-Deployment Checklist](#pre-deployment-checklist)
3. [Installation Steps](#installation-steps)
4. [Web Server Configuration](#web-server-configuration)
5. [Database Setup](#database-setup)
6. [Security Hardening](#security-hardening)
7. [Performance Optimization](#performance-optimization)
8. [Monitoring & Maintenance](#monitoring--maintenance)
9. [Backup Strategy](#backup-strategy)
10. [Troubleshooting](#troubleshooting)

---

## Server Requirements

### Minimum Specifications

- **OS**: Ubuntu 20.04+ LTS or CentOS 8+
- **CPU**: 2 cores
- **RAM**: 4 GB
- **Storage**: 50 GB SSD
- **Network**: 100 Mbps

### Recommended Specifications

- **OS**: Ubuntu 22.04 LTS
- **CPU**: 4+ cores
- **RAM**: 8+ GB
- **Storage**: 100+ GB SSD (RAID 10)
- **Network**: 1 Gbps

### Required Software

- PHP 8.1+ (PHP 8.2 recommended)
- MySQL 8.0+ or MariaDB 10.6+
- Apache 2.4+ or Nginx 1.20+
- Certbot (for SSL certificates)
- Git (for deployment)

### Required PHP Extensions

```bash
php -m | grep -E '(pdo|pdo_mysql|mbstring|openssl|curl|json|xml|zip)'
```

All should be present. If not, install:

```bash
sudo apt install php8.2-common php8.2-mysql php8.2-mbstring \
  php8.2-curl php8.2-xml php8.2-zip php8.2-gd php8.2-opcache
```

---

## Pre-Deployment Checklist

### Code Preparation

- [ ] All tests passing (`php tests/test_basic.php`)
- [ ] `.env.example` updated with production values
- [ ] Database migrations reviewed
- [ ] Default passwords removed/changed
- [ ] Debug mode disabled (`APP_DEBUG=false`)
- [ ] Error reporting configured for production
- [ ] Asset files minified (if applicable)
- [ ] Code versioned in Git

### Security Checklist

- [ ] SSL certificate obtained
- [ ] Firewall configured
- [ ] SSH key authentication enabled
- [ ] Root login disabled
- [ ] Database remote access restricted
- [ ] Strong database passwords set
- [ ] File permissions reviewed
- [ ] CSRF protection verified
- [ ] API rate limiting configured

### Infrastructure

- [ ] Domain name configured
- [ ] DNS records set
- [ ] Backup solution ready
- [ ] Monitoring tools prepared
- [ ] Email service configured (for notifications)

---

## Installation Steps

### Step 1: Server Setup

#### Update System

```bash
sudo apt update
sudo apt upgrade -y
```

#### Install Required Packages

```bash
# Install Apache
sudo apt install apache2 -y

# Install MySQL
sudo apt install mysql-server -y

# Install PHP 8.2
sudo apt install software-properties-common -y
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install php8.2 php8.2-fpm php8.2-mysql php8.2-mbstring \
  php8.2-curl php8.2-xml php8.2-zip php8.2-gd php8.2-opcache -y

# Install additional tools
sudo apt install git unzip certbot python3-certbot-apache -y
```

#### Configure Firewall

```bash
sudo ufw allow 22/tcp     # SSH
sudo ufw allow 80/tcp     # HTTP
sudo ufw allow 443/tcp    # HTTPS
sudo ufw enable
```

### Step 2: Database Setup

#### Secure MySQL

```bash
sudo mysql_secure_installation
```

Answer:
- Set root password: YES
- Remove anonymous users: YES
- Disallow root login remotely: YES
- Remove test database: YES
- Reload privilege tables: YES

#### Create Database and User

```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE splashdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'splashdesk_user'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON splashdesk.* TO 'splashdesk_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 3: Application Deployment

#### Create Application Directory

```bash
sudo mkdir -p /var/www/splashdesk
sudo chown -R $USER:$USER /var/www/splashdesk
cd /var/www/splashdesk
```

#### Clone Repository

```bash
git clone https://github.com/yourusername/splashdesk.git .
```

Or upload via SFTP/SCP.

#### Set Permissions

```bash
sudo chown -R www-data:www-data /var/www/splashdesk
sudo chmod -R 755 /var/www/splashdesk
sudo chmod -R 777 /var/www/splashdesk/storage
```

#### Configure Environment

```bash
cp .env.example .env
nano .env
```

Update:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_HOST=localhost
DB_DATABASE=splashdesk
DB_USERNAME=splashdesk_user
DB_PASSWORD=STRONG_PASSWORD_HERE
```

#### Import Database

```bash
mysql -u splashdesk_user -p splashdesk < database.sql
```

#### Remove Default Passwords

```bash
mysql -u splashdesk_user -p splashdesk
```

```sql
-- Change platform admin password
UPDATE users SET password = '$2y$10$YOUR_NEW_HASH_HERE' WHERE email = 'admin@splashdesk.com';

-- Or delete demo accounts
DELETE FROM users WHERE email LIKE '%example%';
```

Generate hash in PHP:
```bash
php -r "echo password_hash('new_password_here', PASSWORD_DEFAULT);"
```

---

## Web Server Configuration

### Apache Configuration

#### Create Virtual Host

```bash
sudo nano /etc/apache2/sites-available/splashdesk.conf
```

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    ServerAdmin admin@yourdomain.com
    DocumentRoot /var/www/splashdesk/public

    <Directory /var/www/splashdesk/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Logging
    ErrorLog ${APACHE_LOG_DIR}/splashdesk-error.log
    CustomLog ${APACHE_LOG_DIR}/splashdesk-access.log combined

    # Security Headers
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
</VirtualHost>
```

#### Enable Site and Modules

```bash
sudo a2ensite splashdesk.conf
sudo a2enmod rewrite headers
sudo a2dissite 000-default.conf
sudo systemctl restart apache2
```

#### Install SSL Certificate

```bash
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com
```

Follow prompts. Certbot will:
- Obtain certificate
- Configure HTTPS
- Set up auto-renewal

Verify auto-renewal:
```bash
sudo certbot renew --dry-run
```

### Nginx Configuration (Alternative)

```bash
sudo nano /etc/nginx/sites-available/splashdesk
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com www.yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name yourdomain.com www.yourdomain.com;

    root /var/www/splashdesk/public;
    index index.php index.html;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security Headers
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Strict-Transport-Security "max-age=31536000" always;

    # Logging
    access_log /var/log/nginx/splashdesk-access.log;
    error_log /var/log/nginx/splashdesk-error.log;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }

    location ~* \.(jpg|jpeg|png|gif|ico|css|js)$ {
        expires 365d;
        add_header Cache-Control "public, immutable";
    }
}
```

Enable and restart:
```bash
sudo ln -s /etc/nginx/sites-available/splashdesk /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

---

## Security Hardening

### 1. File Permissions

```bash
# Application files: read-only
sudo find /var/www/splashdesk -type f -exec chmod 644 {} \;
sudo find /var/www/splashdesk -type d -exec chmod 755 {} \;

# Storage: writable
sudo chmod -R 777 /var/www/splashdesk/storage

# Protect sensitive files
sudo chmod 600 /var/www/splashdesk/.env
```

### 2. Hide .env from Web

Add to `.htaccess`:
```apache
<Files .env>
    Order allow,deny
    Deny from all
</Files>
```

### 3. Disable PHP Errors in Production

Edit `php.ini`:
```bash
sudo nano /etc/php/8.2/apache2/php.ini
```

```ini
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log
```

### 4. Configure PHP Security

```ini
; Prevent file uploads to arbitrary locations
open_basedir = /var/www/splashdesk:/tmp

; Disable dangerous functions
disable_functions = exec,passthru,shell_exec,system,proc_open,popen

; Session security
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

### 5. Database Security

```sql
-- Remove unnecessary privileges
REVOKE FILE ON *.* FROM 'splashdesk_user'@'localhost';
REVOKE SUPER ON *.* FROM 'splashdesk_user'@'localhost';

-- Disable remote root access
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
FLUSH PRIVILEGES;
```

### 6. Implement Rate Limiting

Install fail2ban:
```bash
sudo apt install fail2ban -y
```

Configure jail:
```bash
sudo nano /etc/fail2ban/jail.local
```

```ini
[DEFAULT]
bantime = 3600
findtime = 600
maxretry = 5

[apache-auth]
enabled = true
port = http,https
logpath = /var/log/apache2/splashdesk-error.log
```

---

## Performance Optimization

### 1. Enable OPcache

Edit `php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
```

Restart Apache/PHP-FPM:
```bash
sudo systemctl restart apache2
# or
sudo systemctl restart php8.2-fpm
```

### 2. MySQL Optimization

Edit `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
[mysqld]
# InnoDB optimizations
innodb_buffer_pool_size = 2G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
innodb_flush_method = O_DIRECT

# Query cache
query_cache_type = 1
query_cache_size = 128M

# Connection pool
max_connections = 200

# Slow query log
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow-query.log
long_query_time = 2
```

Restart MySQL:
```bash
sudo systemctl restart mysql
```

### 3. Enable Gzip Compression

Apache `.htaccess`:
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css
    AddOutputFilterByType DEFLATE application/javascript application/json
</IfModule>
```

Nginx:
```nginx
gzip on;
gzip_vary on;
gzip_types text/plain text/css application/json application/javascript text/xml;
```

### 4. Browser Caching

`.htaccess`:
```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>
```

---

## Monitoring & Maintenance

### 1. Set Up Monitoring

Install monitoring tools:
```bash
sudo apt install monit -y
```

Configure:
```bash
sudo nano /etc/monit/monitrc
```

```
# Apache
check process apache with pidfile /var/run/apache2/apache2.pid
    start program = "/bin/systemctl start apache2"
    stop program = "/bin/systemctl stop apache2"

# MySQL
check process mysql with pidfile /var/run/mysqld/mysqld.pid
    start program = "/bin/systemctl start mysql"
    stop program = "/bin/systemctl stop mysql"
```

### 2. Log Rotation

Create `/etc/logrotate.d/splashdesk`:
```
/var/www/splashdesk/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

### 3. Automated Backups

Create backup script `/root/backup-splashdesk.sh`:
```bash
#!/bin/bash

# Configuration
BACKUP_DIR="/backups/splashdesk"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="splashdesk"
DB_USER="splashdesk_user"
DB_PASS="YOUR_PASSWORD"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Backup files
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/splashdesk/storage

# Delete old backups (keep 30 days)
find $BACKUP_DIR -type f -mtime +30 -delete

# Upload to S3 (optional)
# aws s3 sync $BACKUP_DIR s3://your-bucket/backups/
```

Make executable and schedule:
```bash
chmod +x /root/backup-splashdesk.sh
crontab -e
```

Add:
```
0 2 * * * /root/backup-splashdesk.sh
```

---

## Backup Strategy

### What to Backup

1. **Database** (critical)
   - Full database dump daily
   - Incremental backups hourly (optional)

2. **User Uploads** (critical)
   - `/storage/uploads`
   - Sync to remote storage

3. **Configuration** (important)
   - `.env` file
   - Web server configs

### Backup Locations

- **Local**: Daily backups on server
- **Remote**: S3, Google Cloud Storage, or remote server
- **Offsite**: Different geographic location

### Recovery Testing

Test restoration monthly:
```bash
# Test database restore
mysql -u root -p splashdesk_test < backup.sql

# Test file restore
tar -xzf files_backup.tar.gz -C /tmp/test
```

---

## Troubleshooting

### Issue: 500 Internal Server Error

**Check:**
```bash
tail -f /var/log/apache2/splashdesk-error.log
```

**Common causes:**
- Incorrect file permissions
- PHP syntax error
- Missing PHP extension
- `.htaccess` misconfiguration

### Issue: Database Connection Failed

**Check:**
```bash
mysql -u splashdesk_user -p splashdesk
```

**Verify:**
- Database exists
- User has correct permissions
- Password in `.env` is correct
- MySQL is running: `sudo systemctl status mysql`

### Issue: Slow Performance

**Diagnose:**
```bash
# Check server load
top

# Check MySQL queries
mysqladmin -u root -p processlist

# Check slow queries
tail -f /var/log/mysql/slow-query.log
```

**Solutions:**
- Enable OPcache
- Optimize database queries
- Add indexes
- Increase server resources

### Issue: SSL Certificate Problems

**Renew manually:**
```bash
sudo certbot renew
```

**Check expiration:**
```bash
sudo certbot certificates
```

---

## Post-Deployment Checklist

- [ ] Application accessible via HTTPS
- [ ] SSL certificate valid and auto-renewing
- [ ] Login working with new credentials
- [ ] Tickets can be created and managed
- [ ] API endpoints responding correctly
- [ ] Customer portal functional
- [ ] Email notifications working (if configured)
- [ ] Backups running automatically
- [ ] Monitoring alerts configured
- [ ] Log rotation configured
- [ ] Performance acceptable (page load < 1s)
- [ ] Security headers present
- [ ] Firewall rules active
- [ ] Documentation updated with production URLs

---

## Maintenance Schedule

### Daily
- Monitor application logs
- Check backup success
- Review error logs

### Weekly
- Review security logs
- Check disk space
- Review performance metrics

### Monthly
- Apply security updates
- Test backup restoration
- Review and optimize slow queries
- Check SSL certificate expiration

### Quarterly
- Security audit
- Performance audit
- Review and update documentation
- Capacity planning review

---

**Deployment Guide Version**: 1.0
**Last Updated**: January 2025
**Status**: ✅ Ready for Production Use
