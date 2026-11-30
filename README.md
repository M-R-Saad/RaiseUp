<div align="center">

<img src="assets/img/logo-dark.png" alt="RaiseUp" width="140">

# RaiseUp

**Empowering dreams, together.**

A community crowdfunding platform where people fund the causes, ideas and creative projects they care about.<br>
Built with plain PHP and MySQL: no frameworks and no build step.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-10.4%2B-4479A1?logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/Vanilla_JS-F7DF1E?logo=javascript&logoColor=black)

<img src="docs/screenshots/home.jpg" alt="RaiseUp landing page" width="900">

</div>

---

## Contents

- [About](#about)
- [Features](#features)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Demo accounts](#demo-accounts)
- [Project structure](#project-structure)
- [Database](#database)
- [Security](#security)
- [Project history](#project-history)

## About

RaiseUp connects people who have an idea worth funding with people who want to help. **Fundraisers** create campaigns with a goal, a story and a cover image. **Donors** discover campaigns, follow their progress and contribute by card or mobile wallet. **Admins** moderate campaigns, manage users and monitor activity from a dashboard.

> Payments are simulated. Card and wallet details are validated in the checkout but never stored, and no money moves.

## Features

### For everyone
- **Landing page** with live platform stats, a trending campaign and recent activity
- **Discover campaigns**: full-text search, 8 categories, sorting (newest, trending, most funded, closest to goal) and pagination
- **Campaign pages** with the story, funding progress, top gift, recent supporters and their messages, related campaigns and a share link
- **Public organizer profiles**
- Responsive on phones, tablets and desktops

### Donors
- One-page **checkout** with preset amounts, card or mobile wallet (bKash / Nagad / Rocket), a live card preview, an optional message and an anonymous option
- **Profile** with donation history and giving stats
- **Settings** to update profile details and photo, and change password

### Fundraisers
- **Create and edit campaigns** with a live preview card, character counters, 4 currencies (USD, EUR, GBP, BDT) and a cover image (upload or link)
- Track every campaign's progress from the profile page
- Donors can upgrade to a fundraiser account in one click

### Admins
- **Dashboard**: amount raised, donations, average gift and new campaigns, filterable by today / 7 days / 30 days / all time, plus a 30-day donations chart, top campaigns, money raised by category and recent donations
- **Campaigns**: search, filter by status or category, sort, and change status (active, completed, suspended, cancelled) inline
- **Users**: search, filter by role, see each user's activity, and change roles
- **Donations**: a full ledger filterable by donor, campaign and payment method

## Screenshots

| Discover | Campaign |
| :---: | :---: |
| <img src="docs/screenshots/discover.jpg" alt="Discover campaigns" width="440"> | <img src="docs/screenshots/campaign.jpg" alt="Campaign page" width="440"> |
| **Checkout** | **Start a campaign** |
| <img src="docs/screenshots/donate.jpg" alt="Donation checkout" width="440"> | <img src="docs/screenshots/create-campaign.jpg" alt="Create campaign form" width="440"> |
| **Profile** | **Sign in** |
| <img src="docs/screenshots/profile.jpg" alt="User profile" width="440"> | <img src="docs/screenshots/login.jpg" alt="Sign in page" width="440"> |
| **Admin dashboard** | **Admin: campaigns** |
| <img src="docs/screenshots/admin-dashboard.jpg" alt="Admin dashboard" width="440"> | <img src="docs/screenshots/admin-campaigns.jpg" alt="Admin campaign management" width="440"> |

<p align="center"><b>Mobile</b><br><img src="docs/screenshots/mobile.jpg" alt="Mobile views" width="900"></p>

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.1+ (procedural, PDO with prepared statements) |
| Database | MySQL 5.7+ / MariaDB 10.4+ |
| Frontend | Semantic HTML, a single hand-written CSS design system, vanilla JavaScript |
| Fonts & icons | [Plus Jakarta Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans); inline SVG icons in the style of [Lucide](https://lucide.dev) |
| Images | Demo campaign photos from [Pexels](https://www.pexels.com) |

There is no Composer, no npm and no build step. Copy the folder to a PHP server and it runs.

## Getting started

### Prerequisites

- PHP **8.1 or newer** with the `pdo_mysql` and `fileinfo` extensions (both are on by default in XAMPP)
- MySQL or MariaDB

### Option A: XAMPP / WAMP / MAMP

1. Clone the repository into your web root, for example `C:\xampp\htdocs\RaiseUp`:
   ```bash
   git clone https://github.com/M-R-Saad/RaiseUp.git
   ```
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open **phpMyAdmin** (<http://localhost/phpmyadmin>), go to **Import** and import `database/raiseupdb.sql`.
   This creates the `raiseupdb` database with demo data.
4. Visit **<http://localhost/RaiseUp>**.

> **Heads up:** the import replaces the tables in `raiseupdb` if that database already exists. If you have an older RaiseUp database you want to keep, export it first.

### Option B: PHP's built-in server

```bash
mysql -u root -p < database/raiseupdb.sql
php -S localhost:8000
```

Then open <http://localhost:8000>.

### Configuration

The defaults match a fresh XAMPP install: host `127.0.0.1`, port `3306`, user `root`, empty password, database `raiseupdb`. To change them, copy the example config and edit it:

```bash
cp config.local.example.php config.local.php
```

`config.local.php` is git-ignored. You can also use the environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` and `APP_URL`.

The app detects its own URL, so it works at a domain root or in a sub-folder without extra setup.

## Demo accounts

Every demo account uses the password **`password123`**. The sign-in page also has one-click buttons for these.

| Role | Username | Email |
| --- | --- | --- |
| Admin | `admin` | admin@raiseup.test |
| Fundraiser | `maya` | maya@raiseup.test |
| Fundraiser | `daniel` | daniel@raiseup.test |
| Donor | `alex` | alex@raiseup.test |
| Donor | `nadia` | nadia@raiseup.test |

The seed has 12 users, 14 campaigns across 8 categories and about 480 donations. All demo dates are relative to the moment you import, so the dashboard and "trending" sections always look active.

## Project structure

```
RaiseUp/
├── index.php              Landing page
├── campaigns.php          Discover: search, filter, sort
├── campaign.php           Campaign details
├── donate.php             Checkout
├── create-campaign.php    Create / edit a campaign
├── profile.php            Own profile, or a public one via ?u=username
├── settings.php           Edit profile and password
├── login.php · register.php · logout.php
│
├── admin/                 Admin console (admins only)
│   ├── index.php          Dashboard
│   ├── campaigns.php      Campaign moderation
│   ├── users.php          User and role management
│   └── donations.php      Donation ledger
│
├── includes/              Not web-accessible
│   ├── bootstrap.php      Loaded by every page: config, session, helpers
│   ├── config.php         Default settings (override with config.local.php)
│   ├── db.php             PDO connection and query helpers
│   ├── auth.php           Current user, login/logout, role guards
│   ├── helpers.php        URLs, escaping, CSRF, flash messages, formatting, uploads, icons
│   └── partials/          Header, footer, admin layout, campaign card, pagination…
│
├── assets/
│   ├── css/app.css        Design system and site styles
│   ├── css/admin.css      Admin console styles
│   ├── js/app.js          Progressive enhancements
│   └── img/               Logos and favicons
│
├── database/raiseupdb.sql Schema and demo data
├── uploads/               User-uploaded images (git-ignored)
├── docs/screenshots/      Images used in this README
└── config.local.example.php
```

## Database

```mermaid
erDiagram
    roles     ||--o{ user_info : has
    user_info ||--o{ campaign  : organizes
    user_info ||--o{ donation  : makes
    campaign  ||--o{ donation  : receives
    category  ||--o{ campaign  : groups
    status    ||--o{ campaign  : "is in"

    user_info {
        int id PK
        varchar name
        varchar username UK
        varchar email UK
        varchar password "bcrypt hash"
        tinyint roleID FK
        varchar organization
        varchar address
        varchar phone
        varchar image
    }
    campaign {
        int campaignID PK
        int userID FK
        varchar title
        text description
        decimal goalAmount
        decimal currentAmount
        tinyint statusID FK
        int categoryID FK
        varchar currency
        varchar image
    }
    donation {
        int donationID PK
        int campaignID FK
        int userID FK
        decimal amount
        varchar method "Card or MFS"
        varchar message
        tinyint isAnonymous
    }
```

Lookup tables: `roles` (Donor, Fundraiser, Admin), `status` (Active, Completed, Suspended, Cancelled) and `category` (8 categories, each with a slug and an icon).

## Security

- **SQL injection**: every query uses PDO prepared statements.
- **Passwords** are hashed with `password_hash()` (bcrypt) and rehashed automatically when the algorithm changes.
- **CSRF**: every form, including sign-out, carries a per-session token.
- **XSS**: all output is escaped with `htmlspecialchars`.
- **Sessions** use `HttpOnly` and `SameSite=Lax` cookies, and the session ID is regenerated on login.
- **Authorization**: the admin console requires the Admin role. Only the organizer or an admin can edit a campaign, and suspended campaigns are hidden from the public.
- **Uploads** are checked by their real MIME type and image header, limited to 5 MB and given random file names. `uploads/.htaccess` blocks script execution.
- **Redirects**: `?next=` and return URLs are restricted to this site, so they can't be used for open redirects.

## Project history

RaiseUp started in **early 2023** as a university group project: a working crowdfunding site built while we were learning web development. In **2026** it was redesigned and refactored:

- A new visual identity built around the original hummingbird logo, with a shared design system replacing per-page CSS from different templates
- Every page rebuilt to be responsive, including a new admin console
- The original flows were kept and extended: the two-step payment form became a single checkout, and a working image upload, campaign editing, public profiles, user/role management and a donations ledger were added
- Security fixes: prepared statements, password hashing, CSRF protection and role checks
- The code was reorganized into `includes/`, `admin/` and `assets/`, and unused files were removed
