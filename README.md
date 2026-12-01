# Car Rental Management System

Full-stack Car Rental Management System organized into separate **backend** (Laravel 12 REST API) and **frontend** (Vue 3 + Vuetify 3 + Vite 7 SPA) folders.

## Project Structure

```text
Car/
├── backend/    # Laravel 12 API, Eloquent models, migrations, seeders, Sanctum auth, email templates
└── frontend/   # Vue 3 + Vuetify 3 + Pinia + Vue Router SPA, static vehicle images, Vite dev proxy
```

## Running the System Locally

### Prerequisites
- PHP 8.2+ & Composer
- MySQL (database `car_rental`)
- Node.js 20+ & npm

### 1. Start the Backend (`backend/`)
```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Start the Frontend (`frontend/`)
In a second terminal:
```powershell
cd frontend
npm install
Copy-Item .env.example .env
npm run dev
```

### 3. Open the App
- **Customer Portal:** http://127.0.0.1:5173
- **Staff / Admin Login:** http://127.0.0.1:5173/staff-portal
  - **Email:** `admin@carrental.com`
  - **Password:** `password`
- **Backend API:** http://127.0.0.1:8000/api
