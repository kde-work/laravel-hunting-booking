# Hunting Tours Booking Module

Минимальный Laravel-модуль для бронирования охотничьих туров с приложением DDD, чистой архитектуры и SOLID принципов.

## Архитектура

Модуль реализует гибридный подход с применением:

- **Domain Layer** - бизнес-логика (Value Objects, Exceptions)
- **Application Layer** - Use Cases (CreateBookingService)
- **Presentation Layer** - Controllers, Requests, Resources
- **Persistence Layer** - Models, Factories, Migrations

### Структура каталогов

```
app/
├── Domain/Hunting/           # Бизнес-логика
│   ├── ValueObjects/         # Participants (инварианты)
│   └── Exceptions/           # Domain-специфичные исключения
├── Application/Hunting/      # Application Services (Use Cases)
├── Http/
│   ├── Controllers/          # BookingController, GuideController
│   ├── Requests/             # Form Requests (валидация)
│   └── Resources/            # API Resources (формат ответов)
├── Models/                   # Eloquent Models
database/
├── migrations/               # Таблицы guides, hunting_bookings
└── factories/                # Model Factories
tests/
├── Feature/                  # API Feature тесты
└── Unit/                     # Доменные Unit тесты
```

## Особенности

✅ **PHP 8** - строгая типизация, конструктор свойств
✅ **DDD** - Value Objects, Domain Exceptions  
✅ **Clean Architecture** - разделение слоёв ответственности
✅ **SOLID** - Single Responsibility, Open/Closed, Dependency Injection
✅ **Тесты** - Unit + Feature с русскими данными

## API Endpoints

### GET /api/guides
Получить список активных гидов с опциональной фильтрацией.

**Query Parameters:**
- `min_experience` (optional) - минимальный опыт в годах

**Response (200):**
```json
[
  {
    "id": 1,
    "name": "Иван Охотник",
    "experience_years": 5,
    "is_active": true
  }
]
```

### POST /api/bookings
Создать новое бронирование охотничьего тура.

**Request Body:**
```json
{
  "tour_name": "Охота на медведя",
  "hunter_name": "Петр Стрелок",
  "guide_id": 1,
  "date": "2025-11-15",
  "participants_count": 3
}
```

**Response (201):**
```json
{
  "id": 1,
  "tour_name": "Охота на медведя",
  "hunter_name": "Петр Стрелок",
  "guide": { "id": 1, "name": "Иван Охотник", ... },
  "date": "2025-11-15",
  "participants_count": 3,
  "created_at": "2025-10-29T12:00:00Z"
}
```

**Error Responses:**
- `400` - Invalid participants_count (> 10)
- `409` - Guide уже забронирован на эту дату
- `422` - Guide не найден, неактивен или невалидные данные

## Бизнес-правила

1. **Максимум участников** - не более 10 человек на тур (Value Object `Participants`)
2. **Уникальность гида** - у гида не может быть 2+ бронирований на одну дату
3. **Активность гида** - можно забронировать только активного гида
4. **Валидность даты** - дата бронирования должна быть не раньше сегодня

## Миграции и Модели

### Table: guides
- `id` (PK)
- `name` (string)
- `experience_years` (tinyint unsigned)
- `is_active` (boolean, default: true)
- `timestamps`

### Table: hunting_bookings
- `id` (PK)
- `tour_name` (string)
- `hunter_name` (string)
- `guide_id` (FK → guides, onDelete: restrict)
- `date` (date)
- `participants_count` (tinyint unsigned)
- `timestamps`
- **Unique constraint**: `(guide_id, date)`

### Models
- `App\Models\Guide` - отношение hasMany с HuntingBooking
- `App\Models\HuntingBooking` - отношение belongsTo с Guide

## Запуск тестов

```bash
php artisan test
php artisan test tests/Feature/BookingApiTest.php
php artisan test tests/Unit/CreateBookingServiceTest.php
```

## Интеграция в BookingCore

Для встраивания в ядро BookingCore:

1. **Отделить модуль** в отдельный пакет Laravel Package
2. **Event-based интеграция**:
   - При создании бронирования диспатчить `BookingCreated` event
   - Слушать события из других модулей (оплата, уведомления)
3. **Shared Domain**:
   - Использовать общий `BookedResource` интерфейс
   - Кэшировать доступность гидов в Redis
4. **API Gateway**:
   - Фасад с единой точкой входа для всех модулей
   - Версионирование (/api/v1/, /api/v2/)

## SOLID принципы в коде

- **S** - `CreateBookingService` отвечает только за создание, валидацию правил
- **O** - Controllers открыты для расширения (новые Rules), закрыты для изменений
- **L** - Models соответствуют Eloquent контракту, Resources - JsonResource
- **I** - Interfaces разделены (GuideRepository, BookingRepository - при необходимости)
- **D** - Dependency Injection через конструктор, сервис-контейнер

## Примечания

- Используется встроенная Eloquent валидация и структура
- Domain layer минимизирован для экономии времени (1-2 часа)
- Tests используют русские имена людей для реалистичности
