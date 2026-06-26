# FindIt — Smart Lost & Found System

A full-featured, production-ready Lost & Found web application built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- **Report Lost Items** — Submit detailed lost item reports with photo upload
- **Report Found Items** — Help others by reporting found items
- **Smart Search** — Full-text search across name, description, and location
- **Category & Type Filters** — Filter by electronics, jewelry, pets, documents, etc.
- **Claim System** — Anyone can submit a claim on a listed item
- **Admin Panel** — Manage all items and approve/reject claims
- **Live Stats** — See total lost, found, and reunited counts
- **Image Upload** — Drag-and-drop image upload with preview
- **Responsive** — Works on mobile and desktop

## File Structure

```
lost-found/
├── index.php          # Main app entry point
├── config.php         # App configuration & helpers
├── db.php             # Database operations (PDO)
├── style.css          # All styles
├── app.js             # Frontend interactions
├── setup.sql          # Database setup + sample data
├── partials/
│   └── item_form.php  # Reusable report form
├── admin/
│   └── index.php      # Admin dashboard
└── uploads/           # Auto-created for images
```

## Setup Instructions

### 1. Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- A local server (XAMPP, WAMP, Laragon, or any LAMP stack)

### 2. Database Setup
```bash
mysql -u root -p < setup.sql
```
Or import `setup.sql` via phpMyAdmin.

### 3. Configuration
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lost_found_db');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

### 4. Run
Place the folder in your web server's root (e.g., `htdocs/lost-found/`) and open:
```
http://localhost/lost-found/
```

Admin panel:
```
http://localhost/lost-found/admin/
```

### 5. Uploads Directory
The `uploads/` folder is created automatically. Make sure PHP has write permissions:
```bash
chmod 755 uploads/
```

## Usage

| Feature | How to Use |
|---------|-----------|
| Browse items | Default view — scroll, search, filter |
| Report lost | Click "I Lost Something" tab |
| Report found | Click "I Found Something" tab |
| Claim item | Click "This is Mine!" on any card |
| Admin | Go to `/admin/` to manage items & claims |

## Security Notes for Production
- Add HTTP Basic Auth to `/admin/`
- Set `DB_PASS` to a strong password
- Enable HTTPS
- Add CSRF tokens to forms
- Rate-limit form submissions
- Validate uploaded images server-side (already done)
