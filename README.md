<div align="center">

**English** | [فارسی](README.fa.md)

</div>

# Chatroom

A Persian-language chat platform with private messages, groups, photo and video sharing, and an admin panel with configurable roles and permissions.

## Features

- Private conversations between users
- Group creation, renaming, and member management
- Photo and video sharing
- Message replies and deletion
- Admin panel: dashboard, users, roles, and conversation review
- Built-in roles: admin, moderator, group manager, group creator, and user
- Switches for login, registration, group creation, channel creation, and media sharing
- Channels with ownership and membership
- Per-scope chat access control for private chats, groups, and channels
- Scheduled wipe of all messages, with no cron job required
- Account activation and deactivation
- Two-factor authentication and light/dark mode

## Screenshots

### Chat access control

![Chat access control](screenshots/01-chat-access.png)

### Admin dashboard

![Admin dashboard](screenshots/02-dashboard.png)

### Roles and permissions

![Roles and permissions](screenshots/03-roles.png)

### All conversations (channels tab)

![All conversations channels tab](screenshots/04-chats-channels.png)

## Tech Stack

- Laravel 13
- Livewire 4
- Flux UI
- Laravel Fortify
- Spatie Laravel Permission
- Tailwind CSS 4
- Vite Plus
- MySQL

## Requirements

```
PHP 8.3 or higher
Composer 2
Node.js 20.19 or higher
MySQL 8 or MariaDB 10.6
```

Required PHP extensions:

```
pdo_mysql, mbstring, fileinfo, gd, openssl, xml, curl
```

## Installation

### Step 1: Clone the project

```bash
git clone <repository-url> chatroom
cd chatroom
```

### Step 2: Install dependencies

```bash
composer install
npm install
```

### Step 3: Create the environment file

```bash
cp .env.example .env
php artisan key:generate
```

### Step 4: Create the database

```sql
CREATE DATABASE chatroom CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Step 5: Configure the database connection

Edit these values in the `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chatroom
DB_USERNAME=root
DB_PASSWORD=
```

### Step 6: Run migrations and seeders

```bash
php artisan migrate --seed
```

In local environments, three sample users and one sample conversation are also created.

### Step 7: Start the project

Run the server and the asset watcher together:

```bash
composer run dev
```

Or run each one in a separate terminal:

```bash
php artisan serve
```

```bash
npm run dev
```

Then open:

```
http://localhost:8000
```

## Creating the Main Admin

Choose one of the three methods below.

### Method 1: From the browser

1. Register an account on the site.
2. Open this path:

```
/setup
```

3. Enter the setup key if one is configured.

This page works only while no admin exists. If no setup key is configured, it works only when exactly one account exists.

### Method 2: With a setup key

Set a strong key in the `.env` file:

```env
ADMIN_SETUP_KEY=your-strong-secret
```

### Method 3: From the terminal

Register with the email you want, then run:

```bash
php artisan app:make-admin user@example.com
```

## Production Deployment

1. Set these values in the `.env` file:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
```

2. Install dependencies and build the assets:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

3. Run migrations. Sample data is not created in production:

```bash
php artisan migrate --force --seed
```

4. Optimize the application:

```bash
php artisan optimize
```

5. Point the web server document root to:

```
public
```

6. Make these directories writable by the web server:

```
storage
bootstrap/cache
```

## Notes

- Profile and group pictures are served by the app, so `storage:link` is not needed.
- Chat attachments are stored privately and served only to authorized users.

## Concurrent Users

The chat updates by polling. The admin panel has a section to change the polling values.

The cache setting changes the load a lot. The chat keeps a one-second cache of the "did anything change" check. With the database store that cache costs a query, so the app skips it.

### With the file cache (recommended)

```env
CACHE_STORE=file
```

- Private chat: polling every 2 seconds, about **50 users** at the same time
- Group: polling every 3 seconds, about **70 users** at the same time
- Channel: polling every 3 seconds, about **70 users** at the same time

Total: about **50 to 60 users** at the same time.

### With the database cache

```env
CACHE_STORE=database
```

- Private chat: polling every 2 seconds, about **40 users** at the same time
- Group: polling every 3 seconds, about **55 users** at the same time
- Channel: polling every 3 seconds, about **55 users** at the same time

Total: about **40 to 45 users** at the same time.

The side menu polls every 60 seconds. These numbers include it.

These numbers are estimates for a shared host with 2 CPU cores and 2 GB of RAM. They are not load-tested. MySQL and the process limit of the host can lower them.
