# Setup & Installation

## Требования

- PHP 8.1+
- Laravel 11.x
- SQLite (по умолчанию) или MySQL
- Composer

## Установка

### 1. Клонирование репозитория

```bash
git clone https://github.com/your-org/test-hotel-ideas.git
cd test-hotel-ideas
```

### 2. Установка зависимостей

```bash
composer install
```

### 3. Создание файла окружения

```bash
cp .env.example .env
```

### 4. Генерация ключа приложения

```bash
php artisan key:generate
```

### 5. Настройка БД

Отредактируйте `.env` для вашей БД:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# Или для MySQL:
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hunting_tours
DB_USERNAME=root
DB_PASSWORD=password
```

Для SQLite просто создайте файл БД:

```bash
touch database/database.sqlite
```

### 6. Выполнение миграций

```bash
php artisan migrate
```

**Результат:** создадутся таблицы `guides` и `hunting_bookings`

### 7. Запуск тестов (опционально)

```bash
php artisan test
```

Результат должен быть: **все тесты пройдены ✅**

### 8. Запуск сервера

```bash
php artisan serve
```

Приложение будет доступно по адресу: `http://localhost:8000`

---

## Структура таблиц БД

### Table: guides

```sql
CREATE TABLE guides (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(255) NOT NULL,
    experience_years TINYINT UNSIGNED NOT NULL,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Table: hunting_bookings

```sql
CREATE TABLE hunting_bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tour_name VARCHAR(255) NOT NULL,
    hunter_name VARCHAR(255) NOT NULL,
    guide_id INTEGER NOT NULL,
    date DATE NOT NULL,
    participants_count TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(guide_id, date),
    FOREIGN KEY(guide_id) REFERENCES guides(id) ON DELETE RESTRICT
);
```

---

## Использование API

### Посмотреть активных гидов

```bash
curl http://localhost:8000/api/guides
```

**Response:**
```json
[]
```

### Добавить тестовых гидов (через artisan tinker)

```bash
php artisan tinker

>>> App\Models\Guide::factory()->create(['name' => 'Иван Охотник', 'experience_years' => 12])
>>> App\Models\Guide::factory()->create(['name' => 'Сергей Ветеран', 'experience_years' => 8])
>>> exit
```

### Получить гидов через API

```bash
curl http://localhost:8000/api/guides
```

**Response:**
```json
[
  {
    "id": 1,
    "name": "Иван Охотник",
    "experience_years": 12,
    "is_active": true
  },
  {
    "id": 2,
    "name": "Сергей Ветеран",
    "experience_years": 8,
    "is_active": true
  }
]
```

### Создать бронирование

```bash
curl -X POST http://localhost:8000/api/bookings \
  -H "Content-Type: application/json" \
  -d '{
    "tour_name": "Охота на медведя",
    "hunter_name": "Владимир Охотовед",
    "guide_id": 1,
    "date": "2025-11-15",
    "participants_count": 4
  }'
```

---

## Запуск тестов

### Все тесты

```bash
php artisan test
```

### Только Feature тесты

```bash
php artisan test tests/Feature
```

### Только Unit тесты

```bash
php artisan test tests/Unit
```

### Конкретный класс тестов

```bash
php artisan test tests/Feature/BookingApiTest.php
php artisan test tests/Unit/CreateBookingServiceTest.php
```

### С подробным выводом

```bash
php artisan test --verbose
```

---

## Разработка

### Создание миграции

```bash
php artisan make:migration create_some_table
```

### Создание модели

```bash
php artisan make:model SomeModel
```

### Создание контроллера

```bash
php artisan make:controller Api/SomeController
```

### Создание Form Request

```bash
php artisan make:request SomeRequest
```

### Создание Resource

```bash
php artisan make:resource SomeResource
```

### Создание тестов

```bash
php artisan make:test Feature/SomeApiTest
php artisan make:test Unit/SomeTest --unit
```

---

## Отладка

### Artisan Tinker (интерактивная оболочка)

```bash
php artisan tinker

# Создать гида
>>> $guide = App\Models\Guide::factory()->create()
>>> $guide->name

# Создать бронирование
>>> App\Models\HuntingBooking::create([...])

# Выполнить сервис
>>> $service = app(App\Application\Hunting\CreateBookingService::class)
>>> $booking = $service->execute([...])

>>> exit
```

### Логирование

Добавьте в код:
```php
\Log::info('Debug message', ['key' => 'value']);
```

Смотрите логи в `storage/logs/laravel.log`

---

## Проблемы и решения

### Миграции не выполняются

```bash
# Откатить все миграции
php artisan migrate:reset

# Выполнить всё заново
php artisan migrate
```

### БД заблокирована (SQLite)

```bash
rm database/database.sqlite
php artisan migrate
```

### Права доступа на директории

```bash
chmod -R 775 storage bootstrap/cache
```

### Composer требует много памяти

```bash
php -d memory_limit=-1 composer install
```

---

## Развёртывание в продакшене

### 1. Клонирование
```bash
git clone <repo> /var/www/html
```

### 2. Установка зависимостей
```bash
cd /var/www/html
composer install --no-dev --optimize-autoloader
```

### 3. Кеширование конфигурации
```bash
php artisan config:cache
php artisan route:cache
```

### 4. Миграции БД
```bash
php artisan migrate --force
```

### 5. Права доступа
```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

### 6. Web server (nginx пример)

```nginx
server {
    listen 80;
    server_name api.hunting-tours.com;
    root /var/www/html/public;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## Дальнейшие шаги

1. **Добавить аутентификацию** - `php artisan make:auth`
2. **Добавить рейт-лимитинг** - `middleware('throttle:60,1')`
3. **Добавить документацию API** - Swagger/OpenAPI
4. **Добавить CI/CD** - GitHub Actions, GitLab CI
5. **Мониторинг** - Sentry, New Relic
6. **Кеширование** - Redis, Memcached
