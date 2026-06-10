# Multi-Currency Payment System

A Laravel-based REST API for managing multi-currency payment requests across a company with employees in different countries. The system fetches real-time exchange rates, converts payments to EUR, and routes requests for approval by the finance team.

## Features

- **Authentication**: Token-based authentication using Laravel Sanctum (Register, Login, Logout)
- **Payment Requests**: Full CRUD for payment requests with automatic exchange rate fetching
- **Exchange Rate Integration**: Real-time EUR conversion via [exchangerate-api.com](https://api.exchangerate-api.com)
- **Role-Based Access**: Employee and Finance roles with appropriate permissions
- **Automatic Expiration**: Scheduled task to expire pending requests after 48 hours
- **Comprehensive Validation**: Input validation for amounts, currency codes, and required fields
- **Unit & Feature Tests**: 35 tests covering all critical functionalities

## Tech Stack

- **PHP** 8.3+
- **Laravel** 13 (latest)
- **Laravel Sanctum** for API authentication
- **SQLite** (default, easily switchable to MySQL/PostgreSQL)
- **PHPUnit** for testing

## Requirements

- PHP >= 8.3
- Composer
- SQLite (or MySQL/PostgreSQL)
- PHP Extensions: BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML

## Installation & Setup

### 1. Clone the repository

```bash
git clone <repository-url>
cd multi-currency-payment
```

### 2. Install dependencies

```bash
composer install
```

### 3. Environment configuration

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database setup

The project uses SQLite by default. To set up the database:

```bash
touch database/database.sqlite
php artisan migrate
```

For MySQL/PostgreSQL, update the `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=multi_currency_payment
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Seed the database

```bash
php artisan db:seed
```

This creates:
- 1 Finance user (`finance@buzzvel.com` / `password`)
- 5 Employees in different countries (Brazil, USA, UK, Japan, India)
- 5 Sample payment requests with various statuses

### 6. Run the application

```bash
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

## API Documentation

### Authentication

#### Register

```
POST /api/auth/register
```

**Request Body:**
```json
{
    "name": "João Santos",
    "email": "joao@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "country": "Brazil",
    "currency": "BRL"
}
```

**Response (201):**
```json
{
    "message": "User registered successfully.",
    "user": {
        "id": 1,
        "name": "João Santos",
        "email": "joao@example.com",
        "role": "employee",
        "country": "Brazil",
        "currency": "BRL"
    },
    "token": "1|abc123..."
}
```

#### Login

```
POST /api/auth/login
```

**Request Body:**
```json
{
    "email": "joao@example.com",
    "password": "password123"
}
```

**Response (200):**
```json
{
    "message": "Login successful.",
    "user": { ... },
    "token": "2|xyz789..."
}
```

#### Logout

```
POST /api/auth/logout
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "message": "Logged out successfully."
}
```

#### Get Profile

```
GET /api/auth/profile
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "user": {
        "id": 1,
        "name": "João Santos",
        "email": "joao@example.com",
        "role": "employee",
        "country": "Brazil",
        "currency": "BRL"
    }
}
```

### Payment Requests

#### Create Payment Request

```
POST /api/payment-requests
Authorization: Bearer {token}
```

**Request Body:**
```json
{
    "amount": 1500.50,
    "currency": "BRL",
    "description": "Office supplies for São Paulo office"
}
```

**Response (201):**
```json
{
    "message": "Payment request created successfully.",
    "payment_request": {
        "id": 1,
        "user_id": 1,
        "amount": "1500.50",
        "currency": "BRL",
        "exchange_rate": "0.16722408",
        "exchange_rate_source": "api.exchangerate-api.com",
        "exchange_rate_timestamp": "2026-06-10T19:18:56.000000Z",
        "amount_in_eur": "250.92",
        "status": "pending",
        "description": "Office supplies for São Paulo office",
        "created_at": "2026-06-10T19:18:56.000000Z",
        "updated_at": "2026-06-10T19:18:56.000000Z"
    }
}
```

#### List Payment Requests

```
GET /api/payment-requests
GET /api/payment-requests?status=pending
Authorization: Bearer {token}
```

- Employees see only their own requests
- Finance users see all requests
- Optional `status` filter: `pending`, `approved`, `rejected`, `expired`

**Response (200):**
```json
{
    "data": [ ... ],
    "current_page": 1,
    "per_page": 15,
    "total": 5
}
```

#### Get Payment Request Details

```
GET /api/payment-requests/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "payment_request": {
        "id": 1,
        "user_id": 1,
        "amount": "1500.50",
        "currency": "BRL",
        "exchange_rate": "0.16722408",
        "exchange_rate_source": "api.exchangerate-api.com",
        "exchange_rate_timestamp": "2026-06-10T19:18:56.000000Z",
        "amount_in_eur": "250.92",
        "status": "pending",
        "description": "Office supplies",
        "approved_by": null,
        "approved_at": null,
        "user": { ... },
        "approver": null
    }
}
```

#### Approve/Reject Payment Request (Finance only)

```
PATCH /api/payment-requests/{id}
Authorization: Bearer {token}
```

**Request Body:**
```json
{
    "status": "approved"
}
```

or

```json
{
    "status": "rejected"
}
```

**Response (200):**
```json
{
    "message": "Payment request approved successfully.",
    "payment_request": {
        "id": 1,
        "status": "approved",
        "approved_by": 1,
        "approved_at": "2026-06-10T19:19:09.000000Z",
        ...
    }
}
```

### Error Responses

**Validation Error (422):**
```json
{
    "message": "The amount field is required.",
    "errors": {
        "amount": ["The payment amount is required."]
    }
}
```

**Unauthorized (401):**
```json
{
    "message": "Unauthenticated."
}
```

**Forbidden (403):**
```json
{
    "message": "Unauthorized. Only finance team members can approve or reject payment requests."
}
```

**Service Unavailable (503):**
```json
{
    "message": "Failed to fetch exchange rate.",
    "error": "Unable to connect to exchange rate service. Please try again later."
}
```

## Scheduled Tasks

The system includes a scheduled task that automatically expires payment requests pending for more than 48 hours.

### Running the Scheduler

```bash
php artisan schedule:work
```

Or add to your server's crontab:

```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

### Manual Execution

```bash
php artisan payments:expire
```

## Testing

Run the complete test suite:

```bash
php artisan test
```

Run specific test files:

```bash
php artisan test --filter=AuthTest
php artisan test --filter=PaymentRequestTest
php artisan test --filter=ExpirePaymentRequestsTest
php artisan test --filter=ExchangeRateServiceTest
```

### Test Coverage

- **Authentication Tests**: Registration, login, logout, profile, validation
- **Payment Request Tests**: CRUD operations, role-based access, status filtering, exchange rate immutability
- **Expiration Tests**: Scheduled task behavior, edge cases
- **Exchange Rate Service Tests**: API integration, error handling, currency conversion

## Seeded Users

| Name | Email | Role | Country | Currency | Password |
|------|-------|------|---------|----------|----------|
| Maria Silva | finance@buzzvel.com | finance | Portugal | EUR | password |
| João Santos | joao@buzzvel.com | employee | Brazil | BRL | password |
| John Smith | john@buzzvel.com | employee | United States | USD | password |
| Emma Wilson | emma@buzzvel.com | employee | United Kingdom | GBP | password |
| Yuki Tanaka | yuki@buzzvel.com | employee | Japan | JPY | password |
| Priya Patel | priya@buzzvel.com | employee | India | INR | password |

## Project Structure

```
app/
├── Console/Commands/
│   └── ExpirePaymentRequests.php    # Scheduled task command
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php       # Authentication endpoints
│   │   └── PaymentRequestController.php  # Payment CRUD
│   └── Requests/
│       ├── StorePaymentRequestRequest.php   # Create validation
│       └── UpdatePaymentRequestRequest.php  # Update validation
├── Models/
│   ├── PaymentRequest.php           # Payment request model
│   └── User.php                     # User model with roles
└── Services/
    └── ExchangeRateService.php      # Exchange rate API integration

config/
└── exchange_rate.php                # Exchange rate API config

database/
├── factories/
│   ├── PaymentRequestFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── ...create_users_table.php
│   ├── ...add_role_and_currency_to_users_table.php
│   └── ...create_payment_requests_table.php
└── seeders/
    └── DatabaseSeeder.php           # 6 users + 5 payment requests

routes/
├── api.php                          # API route definitions
└── console.php                      # Scheduled tasks

tests/
├── Feature/
│   ├── AuthTest.php
│   ├── ExpirePaymentRequestsTest.php
│   └── PaymentRequestTest.php
└── Unit/
    └── ExchangeRateServiceTest.php
```

## Design Decisions

1. **Laravel Sanctum over Passport**: Sanctum provides a simpler, lightweight token-based authentication ideal for API-only applications without the complexity of full OAuth2.

2. **Exchange Rate Immutability**: The exchange rate is fetched once at payment creation time and stored alongside the record. It never changes, ensuring financial accuracy.

3. **Role-Based Access**: Simple string-based roles (`employee`, `finance`) stored directly on the user model, avoiding over-engineering with a full RBAC system for this scope.

4. **Service Layer**: The `ExchangeRateService` encapsulates all exchange rate logic, making it easily testable and replaceable.

5. **Form Requests**: Dedicated validation classes keep controllers clean and validation logic reusable.

6. **SQLite Default**: Simplifies local development and testing while remaining easily switchable to MySQL/PostgreSQL for production.

## License

This project was developed as part of the Buzzvel 2026 Dev Team Test.
