# Pet Nutrition Studio

A lightweight web app for calculating daily food portions, water intake, and meal schedules for dogs and cats based on AAFCO/NRC energy formulas (RER and DER). Built with Vanilla PHP 8 (OOP + PDO), MySQL/MariaDB, and a mobile-first multi-page UI.

## Features

- **Nutrition Calculator (`index.php`)**: Calculates RER, DER multiplier, daily grams, minimum water intake, and a 24-hour proportional meal timeline (1–4 meals/day). Supports dog/cat profiles, age stages, activity levels, neutered status, dog breed size, and market calorie presets.
- **My Pets Dashboard (`pets.php`)**: Save, filter (all/dogs/cats), edit (via `index.php?pet_id=<id>`), and delete multiple pet profiles with live calculated nutrition summaries.
- **AAFCO/NRC Reference (`guide.php`)**: Documents the exact energy equations, multiplier tables, and common calorie benchmarks used by the backend.
- **Authentication (`auth.php`)**: Dedicated sign-in and registration page with session-based access control.

## Tech Stack

- **Backend**: PHP 8.x (OOP domain classes + `NutritionValidator`), PDO (`mysql` / MariaDB)
- **Frontend**: HTML5, Vanilla JavaScript (ES6+), Mobile-First CSS (`studio.css`)
- **Security**: Strict CSP (`script-src 'self'`), CSRF tokens, prepared statements, `password_hash`, session regeneration, and login rate limiting

## Quick Start

### Prerequisites

- PHP 8.1+ with the `pdo_mysql` extension enabled
- MySQL 8+ or MariaDB 10.4+

### Setup

1. Copy `.env.example` to `.env` and update your database credentials:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=pet_nutrition_db
   DB_USER=root
   DB_PASS=
   ```
2. Create the database and import `database/schema.sql`:
   ```sql
   CREATE DATABASE pet_nutrition_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   mysql -u root -p pet_nutrition_db < database/schema.sql
   ```
3. Start the local server (uses `router.php` to block direct HTTP access to internal files):
   ```bash
   php -S 127.0.0.1:8088 -t . router.php
   ```
   > **Windows (XAMPP):** If `php` in `PATH` lacks `pdo_mysql`, use `& 'C:\xampp\php\php.exe' -S 127.0.0.1:8088 -t . router.php`.
4. Open `http://127.0.0.1:8088/index.php` in your browser.

## Running Verification Tests

With the local server running at `http://127.0.0.1:8088`, run the automated API parity and security verification suite:

```bash
php tests/verify_mvp.php
```

## Project Structure

```text
.
├── api.php                     # REST-like JSON API endpoint
├── index.php                   # Calculator workspace (hero + 3-step/3-col deck)
├── pets.php                    # Saved pets dashboard
├── auth.php                    # Sign-in and registration page
├── guide.php                   # AAFCO/NRC formulas and multiplier reference
├── router.php                  # Dev server router blocking internal paths
├── includes/
│   └── layout.php              # Shared app shell (sidebar, mobile nav, CSP headers)
├── assets/
│   ├── css/studio.css          # Mobile-first stylesheet
│   └── js/app.js               # Page-aware client logic & SVG timeline builder
├── classes/
│   ├── Pet.php                 # Abstract Pet + Dog / Cat multipliers
│   ├── Food.php                # Food model with calorie validation
│   ├── FeedingCalculator.php   # RER, DER, portion, water, and plan calculator
│   ├── FeedingSchedule.php     # Meal distribution and 24-hour slot generation
│   └── NutritionValidator.php  # Server-side input validation
├── config/
│   ├── env.php                 # .env file loader
│   ├── db.php                  # Singleton PDO connection
│   └── security.php            # CSP/headers, secure sessions, CSRF, rate limiting
├── database/
│   └── schema.sql              # Clean MySQL/MariaDB schema (users & pets with FK)
└── tests/
    └── verify_mvp.php          # Automated calculation parity & security test script
```

## API Endpoints

| Endpoint | Method | Auth | CSRF | Description |
| :--- | :---: | :---: | :---: | :--- |
| `api.php?action=check_session` | `GET` | No | No | Returns login state and current CSRF token |
| `api.php?action=register` | `POST` | No | Yes | Create user account (`password` 8–128 chars) |
| `api.php?action=login` | `POST` | No | Yes | Authenticate user (rate-limited) |
| `api.php?action=logout` | `POST` | No | Yes | Destroy session and clear cookie |
| `api.php?action=calculate` | `POST` | No | No | Calculate feeding plan via OOP classes |
| `api.php?action=get_pets` | `GET` | Yes | No | List pets owned by the current user |
| `api.php?action=save_pet` | `POST` | Yes | Yes | Create (`201`) or update (`200`, owner-checked) |
| `api.php?action=delete_pet` | `POST` | Yes | Yes | Delete pet (owner-checked) |

## Security Summary

- **Parameterized Queries**: PDO native prepared statements (`EMULATE_PREPARES => false`).
- **CSRF & Method Guards**: `X-CSRF-Token` validated with `hash_equals()`; wrong HTTP methods return `405`.
- **IDOR Checks**: `save_pet` and `delete_pet` verify record ownership before mutating (`403` / `404`).
- **XSS & CSP**: DOM built with `createElement`/`textContent` (no `innerHTML`), no inline JS handlers.
- **Internal File Blocking**: `.htaccess` (Apache) and `router.php` (PHP built-in server) deny access to dotfiles, `config/`, `classes/`, `includes/`, `database/`, `storage/`, `tests/`, `*.sql`, and `*.md`.

## Disclaimer

Calculations follow general AAFCO/NRC reference formulas for educational and planning purposes only. They do not replace advice from a licensed veterinarian.
