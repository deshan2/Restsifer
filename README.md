# Rentsifer

Rentsifer is a property rental management platform built with Laravel. It provides separate experiences for tenants, landlords and administrators, together with property discovery and management functionality.

## Technology Stack

- Backend: PHP 8.3+ and Laravel 13
- Database: MySQL 8
- Frontend: Blade, Vite and Tailwind CSS 4
- JavaScript: Axios and GSAP
- Build tooling: Node.js and npm

## Main Portals

| Portal | URL |
|---|---|
| Public Website | `/` |
| Tenant Login | `/login` |
| Tenant Registration | `/register` |
| Tenant Dashboard | `/tenant/dashboard` |
| Landlord Login | `/landlord/login` |
| Landlord Registration | `/landlord/register` |
| Landlord Dashboard | `/landlord/dashboard` |
| Admin Login | `/admin/login` |
| Admin Dashboard | `/admin` |

## Requirements

- PHP 8.3 or later
- Composer
- MySQL 8 or compatible version
- Node.js and npm
- PHP PDO MySQL extension

## Installation

### 1. Clone the repository

Run `git clone YOUR_REPOSITORY_URL`, then enter the project directory with `cd Rentsifer`.

### 2. Install dependencies

Run `composer install` and `npm install`.

### 3. Configure the environment

Copy `.env.example` to `.env` using `Copy-Item .env.example .env` in PowerShell.

Update the database credentials in `.env` to match your local MySQL configuration.

### 4. Create the database

Create an empty MySQL database named `rentsifer`.

### 5. Generate the application key

Run `php artisan key:generate`.

### 6. Run migrations and seeders

Run `php artisan migrate --seed`.

Laravel migrations create the required database tables. The current database seeder does not create demo users or fake property records.

### 7. Build frontend assets

Run `npm run build`.

### 8. Start the application

Run `php artisan serve` and open `http://127.0.0.1:8000` in your browser.

For frontend development, run `npm run dev` in a separate terminal.

## Database Setup

The database structure is maintained through Laravel migration files in `database/migrations`.

For a fresh installation:

1. Create an empty MySQL database named `rentsifer`.
2. Configure the database connection in `.env`.
3. Run `php artisan migrate --seed`.

Existing database records and SQL backup files are not required for a fresh setup.

## API Documentation

API documentation is available in `docs/API.md`.

## Security Notes

- Never commit `.env` or other environment files containing secrets.
- Do not commit database dumps, SQL backups, private uploads or credentials.
- Use `.env.example` as the environment configuration template.
- Keep production credentials and user data private.

## License

This project is currently maintained as a private project.