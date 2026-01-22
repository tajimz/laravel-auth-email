
---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="300" alt="Laravel Logo"></a></p>

# Laravel Auth Tutorial with Email Verification

A simple guide and starter template for building user authentication in Laravel with **registration, login, and email verification**.

---

## Features

* User registration with validation
* Login using email and password
* Email verification after registration
* Secure password hashing
* API routes ready for SPA or mobile app usage

---

## Requirements

* PHP >= 8.0
* Laravel >= 12
* MySQL or any database supported by Laravel
* Mail configuration (SMTP, Mailtrap, Gmail, etc.)

---

## Installation

1. Clone the repository:

   ```bash
   git clone <https://github.com/tajimz/laravel-auth-email>
   ```

2. Install dependencies:

   ```bash
   composer install
   ```

3. Configure your environment:

   * Copy `.env.example` to `.env`
   * Set up database credentials
   * Configure mail settings (SMTP or Mailtrap for testing)

4. Generate app key:

   ```bash
   php artisan key:generate
   ```

5. Run migrations:

   ```bash
   php artisan migrate
   ```

---

## Usage

### Routes

Define your API routes in `routes/api.php`:

```php
use App\Http\Controllers\UserController;

Route::post('/register', [UserController::class, 'register']);
Route::post('/login', [UserController::class, 'login']);
Route::get('/email/verify/{id}/{hash}', [UserController::class, 'verifyEmail'])->name('verification.verify');
```

### User Controller

* `register(Request $request)` → Registers a new user and sends a verification email.
* `login(Request $request)` → Authenticates a user.
* `verifyEmail(EmailVerificationRequest $request)` → Verifies the user’s email.

---

## Mail Setup

* Laravel uses `Illuminate\Mail\Mailable` for sending emails.
* Configure your `.env` for mail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="Laravel Auth"
```

---

## Testing

* Use [Postman](https://www.postman.com/) or [Insomnia](https://insomnia.rest/) to test API endpoints.
* Ensure email sending works before testing verification links.

---

## License

This project is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).

---

