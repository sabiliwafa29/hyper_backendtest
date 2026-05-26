# Courier Management API

Backend API service built with Laravel 11 to manage Courier (Kurir) master data.

## Features
- **Full CRUD API** for Couriers.
- **Pagination**: Default 15 items per page (customizable via `per_page` query param).
- **Default Sorting**: Alphabetically by `name` (A-Z).
- **Override Sort**: Easily sort by registration date (`?sort=created_at` in descending order).
- **Dynamic Search**: Search couriers by name using multi-word queries (e.g. `?search=budi+agung` matches "Budiono Hadi Agung").
- **Level Filtering**: Filter couriers by level (`?level=2,3` to match levels 2 and 3).
- **Automated Testing**: 100% test coverage for API endpoints and query logic.

---

## Technical Specifications

### Database Schema (Table: `couriers`)
- `id` (bigint, primary key)
- `name` (string)
- `email` (string, unique)
- `phone_number` (string)
- `level` (unsigned tinyint, values 1-5)
- `is_active` (boolean, default true)
- `created_at` (timestamp)
- `updated_at` (timestamp)

---

## API Reference

### 1. List Couriers
Retrieve a paginated list of couriers.
- **URL**: `GET /api/couriers`
- **Headers**: `Accept: application/json`
- **Query Parameters**:
  - `per_page` (int, default: 15): Number of items per page.
  - `sort` (string, options: `created_at`): Sorts by `created_at` descending. Default sorts by `name` ascending.
  - `search` (string): Search query matching names. Multi-word queries split and match all tokens.
  - `level` (string, comma-separated, e.g. `2,3`): Filter by levels.
- **Response Sample (`200 OK`)**:
  ```json
  {
    "data": [
      {
        "id": 1,
        "name": "Andi Budiman",
        "email": "andi@example.com",
        "phone_number": "+628123456789",
        "level": 3,
        "is_active": true,
        "created_at": "2026-05-26T14:50:11+00:00",
        "updated_at": "2026-05-26T14:50:11+00:00"
      }
    ],
    "links": {
      "first": "http://localhost/api/couriers?page=1",
      "last": "http://localhost/api/couriers?page=1",
      "prev": null,
      "next": null
    },
    "meta": {
      "current_page": 1,
      "from": 1,
      "last_page": 1,
      "per_page": 15,
      "to": 1,
      "total": 1
    }
  }
  ```

### 2. Show Courier Detail
Retrieve a single courier.
- **URL**: `GET /api/couriers/{id}`
- **Headers**: `Accept: application/json`
- **Response Sample (`200 OK`)**:
  ```json
  {
    "data": {
      "id": 1,
      "name": "Andi Budiman",
      "email": "andi@example.com",
      "phone_number": "+628123456789",
      "level": 3,
      "is_active": true,
      "created_at": "2026-05-26T14:50:11+00:00",
      "updated_at": "2026-05-26T14:50:11+00:00"
    }
  }
  ```

### 3. Create Courier
Create a new courier record.
- **URL**: `POST /api/couriers`
- **Headers**:
  - `Accept: application/json`
  - `Content-Type: application/json`
- **Request Payload**:
  ```json
  {
    "name": "Budiono Hadi Agung",
    "email": "budi.agung@example.com",
    "phone_number": "+6289999999",
    "level": 4,
    "is_active": true
  }
  ```
- **Validation Rules**:
  - `name`: Required, min 3 characters, max 255 characters.
  - `email`: Required, valid email format, unique in `couriers` table.
  - `phone_number`: Required, valid format (only digits, `+`, `-`, and spaces), max 20 characters.
  - `level`: Required, integer, must be between 1 and 5.
  - `is_active`: Optional, boolean.
- **Response Sample (`201 Created`)**:
  ```json
  {
    "data": {
      "id": 2,
      "name": "Budiono Hadi Agung",
      "email": "budi.agung@example.com",
      "phone_number": "+6289999999",
      "level": 4,
      "is_active": true,
      "created_at": "2026-05-26T15:07:00+00:00",
      "updated_at": "2026-05-26T15:07:00+00:00"
    }
  }
  ```

### 4. Update Courier
Update an existing courier record.
- **URL**: `PUT/PATCH /api/couriers/{id}`
- **Headers**:
  - `Accept: application/json`
  - `Content-Type: application/json`
- **Request Payload (partial update supported)**:
  ```json
  {
    "name": "Budiono H. Agung",
    "level": 5
  }
  ```
- **Response Sample (`200 OK`)**:
  ```json
  {
    "data": {
      "id": 2,
      "name": "Budiono H. Agung",
      "email": "budi.agung@example.com",
      "phone_number": "+6289999999",
      "level": 5,
      "is_active": true,
      "created_at": "2026-05-26T15:07:00+00:00",
      "updated_at": "2026-05-26T15:07:45+00:00"
    }
  }
  ```

### 5. Delete Courier
Delete a courier record.
- **URL**: `DELETE /api/couriers/{id}`
- **Headers**: `Accept: application/json`
- **Response Sample (`200 OK`)**:
  ```json
  {
    "message": "Courier deleted successfully."
  }
  ```

---

## Setup Instructions

1. Clone the repository and enter the directory.
2. Install Composer dependencies:
   ```bash
   composer install
   ```
3. Copy `.env.example` to `.env` and generate the app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Set up database configurations in `.env` (PostgreSQL/MySQL/SQLite).
5. Run migrations:
   ```bash
   php artisan migrate
   ```
6. Start the local server:
   ```bash
   php artisan serve
   ```

---

## Automated Tests

Tests are located in `tests/Feature/CourierApiTest.php`.

To execute tests, run:
```bash
vendor/bin/phpunit
```
