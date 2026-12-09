# ZyrTradeHub — Deployment Guide

**Last Updated:** 2026-12-06

---

## 1. System Requirements

### Minimum Server Requirements
| Component | Requirement |
|-----------|-------------|
| **PHP** | 8.2 or higher |
| **MySQL** | 8.0 or higher |
| **Web Server** | Apache 2.4+ or Nginx 1.18+ |
| **RAM** | Minimum 2GB (4GB recommended for production) |
| **Disk** | Minimum 10GB SSD for application + storage |
| **Node.js** | 18+ (only for asset compilation, not runtime) |

### PHP Extensions Required
- BCMath
- Ctype
- Fileinfo
- JSON
- Mbstring
- OpenSSL
- PDO
- PDO_MySQL
- Tokenizer
- XML
- GD or Imagick (for image processing)

---

## 2. Local Development Setup

### 2.1 Clone Repository
```bash
git clone <repository-url>
cd ZyrTradeHub
```

### 2.2 Environment Configuration
```bash
# Copy environment templates
cp .env.example .env
cd backend
cp .env.example .env

# Edit backend/.env with local database credentials
# Set APP_URL=http://localhost:8000
# Set DB_DATABASE=zyrtradehub
# Set DB_USERNAME=your_username
# Set DB_PASSWORD=your_password
```

### 2.3 Install Dependencies
```bash
cd backend
composer install
npm install
```

### 2.4 Generate Application Key
```bash
php artisan key:generate
```

### 2.5 Run Migrations & Seed
```bash
php artisan migrate --seed
```

### 2.6 Compile Assets
```bash
npm run build
```

### 2.7 Start Development Server
```bash
php artisan serve
```

Application will be available at `http://localhost:8000`

---

## 3. Production Deployment

### 3.1 Document Root Configuration
**Important:** Laravel's public entry point is `backend/public`. Configure your web server document root to point to this directory, not the project root.

#### Apache Virtual Host Example
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    DocumentRoot /var/www/ZyrTradeHub/backend/public
    
    <Directory /var/www/ZyrTradeHub/backend/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    # Redirect to HTTPS in production
</VirtualHost>
```

#### Nginx Server Block Example
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/ZyrTradeHub/backend/public;
    
    index index.php index.html;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 3.2 Environment Configuration (Production)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zyrtradehub_prod
DB_USERNAME=production_user
DB_PASSWORD=secure_production_password

QUEUE_CONNECTION=database
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=yourdomain.com
```

### 3.3 File Permissions
```bash
# Set correct ownership
chown -R www-data:www-data /var/www/ZyrTradeHub

# Set directory permissions
chmod -R 755 /var/www/ZyrTradeHub/backend/storage
chmod -R 755 /var/www/ZyrTradeHub/backend/bootstrap/cache

# Restrict environment file
chmod 600 /var/www/ZyrTradeHub/backend/.env
```

### 3.4 Asset Compilation for Production
```bash
cd backend
npm ci
npm run build
```

This generates optimized assets in `backend/public/build/`.

### 3.5 Database Migrations
```bash
php artisan migrate --force
```

Always run migrations during deployment — never skip this step.

### 3.6 Cache Configuration
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Run these commands after deployment for optimal performance.

---

## 4. Production Environment Configuration

### 4.1 HTTPS Enforcement
Production requires HTTPS. Configure SSL via Let's Encrypt:
```bash
certbot --nginx -d yourdomain.com
```

Laravel will automatically enforce secure cookies when `APP_ENV=production`.

### 4.2 Queue Workers (Optional)
For background processing (not required for base functionality):
```bash
php artisan queue:work --daemon
```

Use systemd or supervisor to keep queue workers running.

### 4.3 Cron Scheduling (Optional)
For scheduled tasks:
```bash
* * * * * cd /var/www/ZyrTradeHub/backend && php artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Backup Strategy

### 5.1 Database Backup
```bash
# Daily database backup
mysqldump -u username -p zyrtradehub_prod > backup_$(date +%Y%m%d).sql

# Retain 30 days of backups
```

### 5.2 Storage Backup
```bash
# Backup storage directory
tar -czf storage_backup_$(date +%Y%m%d).tar.gz /var/www/ZyrTradeHub/backend/storage
```

### 5.3 Recommended Backup Schedule
- Database: Daily full backup
- Storage: Weekly full backup + daily incremental
- Retention: 30 days minimum

---

## 6. Safe Deployment Procedure

### Standard Deployment Checklist
1. **Put maintenance mode ON**
   ```bash
   php artisan down
   ```

2. **Pull latest code**
   ```bash
   git pull origin main
   ```

3. **Install dependencies**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   ```

4. **Compile assets**
   ```bash
   npm run build
   ```

5. **Run migrations**
   ```bash
   php artisan migrate --force
   ```

6. **Clear and rebuild cache**
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

7. **Put maintenance mode OFF**
   ```bash
   php artisan up
   ```

8. **Verify deployment**
   - Visit health check endpoint
   - Run quick smoke tests
   - Check error logs

---

## 7. Post-Deployment Verification

### Health Check
```bash
curl https://yourdomain.com/health
```

### Test Suite
```bash
php artisan test --testsuite=Feature
```

### Log Review
```bash
tail -f storage/logs/laravel.log
```

---

## 8. Known Deployment Blockers

None — all deployment requirements are satisfied. The application is shared-hosting compatible and does not require specialized infrastructure (Redis, queue workers, search engines) for base functionality.