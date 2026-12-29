# RootCircle

A Laravel-based social networking and plant care platform for gardening enthusiasts.

## Tech Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`
- **Database:** MySQL (with 25+ schema tables and Eloquent models)
- **Frontend:** Blade Templates, Bootstrap 5.3 (CDN), Bootstrap Icons
- **Media Storage:** Direct public uploads (`public/post_images`, `public/profile_pictures`, `public/plant_photos`, `public/growth_photos`) — no symlink required

## Local Setup Instructions

### 1. Prerequisites
- PHP >= 8.2
- Composer
- MySQL Server (e.g., MySQL 8.x)
- Git

### 2. Clone the Repository
```bash
git clone https://github.com/Ahmedbracu/RootCircle.git
cd RootCircle
```

### 3. Install Dependencies
```bash
composer install
```

### 4. Configure Environment
Copy the example environment file and generate an app key:
```bash
cp .env.example .env
php artisan key:generate
```

Update your database credentials in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rootcircle
DB_USERNAME=your_db_username
DB_PASSWORD=your_db_password
```

Make sure the `rootcircle` database exists in MySQL before running migrations.

### 5. Run Migrations & Seed Admin Account
```bash
php artisan migrate
php artisan db:seed --class=AdminSeeder
```

### 6. Start the Development Server
```bash
php artisan serve
```

Visit (http://127.0.0.1:8000) in your browser.
