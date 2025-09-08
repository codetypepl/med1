# Medical Results System

## Requirements
- PHP >= 8.1
- Node.js >= 18
- MySQL 8.0
- Docker (optional)

## Installation

### Standard
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan import:csv results.csv
npm run build
```

### Docker
```bash
docker-compose up -d
```
Access: http://localhost:8080

## Development
```bash
php artisan serve
npm run dev
```

## Testing
```bash
npm test
./vendor/bin/phpunit
```

## API

### POST /api/login
```json
{
  "login": "JanKowalski",
  "password": "1983-04-12"
}
```

### GET /api/results
Headers: `Authorization: Bearer {token}`

## Database

- `patients` - patient data
- `orders` - test orders
- `results` - test results

## Login Format
- Login: FirstnameLastname
- Password: YYYY-MM-DD or DD.MM.YYYY