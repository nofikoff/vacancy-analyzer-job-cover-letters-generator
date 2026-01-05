# Job Analyzer

Internal tool for automated job vacancy analysis using OpenAI GPT-4.

## What it does

- Analyzes job postings against candidate profile using AI
- Generates personalized cover letters for matching vacancies
- Provides rejection reasons for non-matching positions
- Stores analysis history with filtering and search

## Requirements

- PHP 8.1+
- MySQL 8.0+
- Composer
- Apache with mod_rewrite

## Installation

1. Clone and install dependencies:
```bash
composer install
```

2. Create database and run migration:
```sql
CREATE DATABASE job_analyzer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Then execute `migrations/001_create_job_vacancies.sql`

3. Configure environment:
```bash
cp .env.example .env
```
Edit `.env` with your credentials:
```
DB_HOST=localhost
DB_NAME=job_analyzer
DB_USER=your_user
DB_PASS=your_password
OPENAI_API_KEY=sk-your-openai-key
```

4. Configure Apache Virtual Host (document root must point to `/public`):

```apache
# /etc/apache2/sites-available/job-analyzer.conf (Ubuntu/Debian)
# or /etc/httpd/conf.d/job-analyzer.conf (CentOS)

<VirtualHost *:80>
    ServerName job-analyzer.local
    DocumentRoot /var/www/job-analyzer/public

    <Directory /var/www/job-analyzer/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/job-analyzer-error.log
    CustomLog ${APACHE_LOG_DIR}/job-analyzer-access.log combined
</VirtualHost>
```

Enable site (Ubuntu/Debian):
```bash
sudo a2ensite job-analyzer.conf
sudo a2enmod rewrite
sudo systemctl reload apache2
```

5. Ensure `/logs` directory is writable:
```bash
chmod 755 logs
```

## Server Authentication (Apache Basic Auth)

Since this is an internal tool, protect with Basic Authentication.

1. Create password file:
```bash
# First user (creates new file)
sudo htpasswd -c /var/www/.htpasswd your_username

# Additional users (append to existing file)
sudo htpasswd /var/www/.htpasswd another_user
```

2. `.htaccess` is already configured in `/public/.htaccess`. Just update the path if needed:
```apache
AuthUserFile /var/www/.htpasswd
```

## Usage

1. **Analyze** - paste job URL and description, AI evaluates match
2. **History** - view all analyzed vacancies with filters
3. **Copy** - one-click copy of generated cover letters

## Tech Stack

- PHP 8.1+ / PSR-4 autoloading
- MySQL 8.0 / PDO
- OpenAI GPT-4o API
- Bootstrap 5 / Vanilla JS
- Monolog for logging

---

*Internal use only*
