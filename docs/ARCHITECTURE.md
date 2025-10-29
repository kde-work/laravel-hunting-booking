# Архитектура модуля Hunting Tours Booking

## Слои архитектуры

### 1. Domain Layer (`app/Domain/Hunting/`)

**Ответственность:** Инкапсуляция бизнес-логики, независимо от фреймворка.

#### Value Objects

```php
// Participants.php - строго типизированный Value Object
$participants = new Participants(5); // OK
$participants = new Participants(15); // Throws InvalidArgumentException

// Инварианты:
// - Количество должно быть > 0
// - Количество не должно быть > 10
// - Значение неизменяемо (immutable)
```

**Преимущества:**
- Валидация данных на уровне домена
- Безопасная работа с ограничениями
- Повторное использование в разных контекстах

#### Domain Exceptions

```php
// Специфичные для домена исключения
throw new GuideNotAvailableException(); // Гид занят на дату
throw new InvalidGuideException(); // Гид не существует или неактивен
```

**Преимущества:**
- Явная обработка ошибок домена
- Разделение между Domain и Infrastructure ошибками

---

### 2. Application Layer (`app/Application/Hunting/`)

**Ответственность:** Оркестрация бизнес-процессов (Use Cases).

```php
class CreateBookingService
{
    // Сценарий: создание бронирования
    public function execute(array $data): HuntingBooking
    {
        // 1. Валидация гида
        $guide = Guide::find($data['guide_id']);
        if (!$guide || !$guide->is_active) {
            throw new InvalidGuideException();
        }

        // 2. Валидация участников (через Value Object)
        $participants = new Participants($data['participants_count']);

        // 3. Проверка доступности
        $existingBooking = HuntingBooking::where('guide_id', $guide->id)
            ->whereDate('date', $data['date'])
            ->exists();

        if ($existingBooking) {
            throw new GuideNotAvailableException();
        }

        // 4. Создание
        return HuntingBooking::create([...]);
    }
}
```

**Преимущества:**
- Single Responsibility - сервис отвечает за один Use Case
- Testability - легко тестировать бизнес-правила
- Reusability - можно использовать из разных контекстов (HTTP, CLI, Events)

---

### 3. Presentation Layer (`app/Http/`)

**Ответственность:** Преобразование HTTP запросов в доменные команды, ответы в JSON.

#### Controllers

```php
class BookingController extends Controller
{
    public function __construct(private CreateBookingService $bookingService)
    {
    }

    public function store(CreateBookingRequest $request)
    {
        try {
            $booking = $this->bookingService->execute($request->validated());
            return response()->json(
                new BookingResource($booking),
                Response::HTTP_CREATED
            );
        } catch (InvalidGuideException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (GuideNotAvailableException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }
}
```

**Преимущества:**
- Тонкие контроллеры - логика в сервисах
- Явная обработка Domain исключений
- Dependency Injection - легко мокировать

#### Form Requests

```php
class CreateBookingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tour_name' => 'required|string|max:255',
            'guide_id' => 'required|integer|exists:guides,id',
            'date' => 'required|date|after_or_equal:today',
            'participants_count' => 'required|integer|min:1|max:10',
        ];
    }
}
```

**Преимущества:**
- Валидация на уровне Infrastructure (Laravel)
- Разделение concerns - контроллер не содержит валидацию
- Автоматические JSON ошибки (422 status)

#### Resources

```php
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tour_name' => $this->tour_name,
            'guide' => new GuideResource($this->guide),
            'date' => $this->date->format('Y-m-d'),
            'participants_count' => $this->participants_count,
        ];
    }
}
```

**Преимущества:**
- Трансформация данных в JSON
- Вложенные ресурсы
- Версионирование API

---

### 4. Persistence Layer (`app/Models/` + `database/`)

**Ответственность:** Работа с БД.

#### Models

```php
class Guide extends Model
{
    public function bookings(): HasMany
    {
        return $this->hasMany(HuntingBooking::class);
    }

    // Бизнес-метод (может использоваться и в Domain)
    public static function active(?int $minExperience = null)
    {
        $query = self::where('is_active', true);
        if ($minExperience !== null) {
            $query->where('experience_years', '>=', $minExperience);
        }
        return $query;
    }
}
```

#### Factories & Seeders

```php
// Для тестирования
Guide::factory()->create(['name' => 'Иван Охотник']);
Guide::factory()->inactive()->create(['name' => 'Сергей Пенсионер']);
```

---

## SOLID принципы применены

### S (Single Responsibility)
- `CreateBookingService` - создание бронирования
- `BookingController` - HTTP трансляция
- `Participants` - валидация количества

### O (Open/Closed)
```php
// Открыто для расширения - новые Domain Events
// Закрыто для изменения - сервис не меняется
interface DomainEvent {} // Для будущих событий
```

### L (Liskov Substitution)
- `BookingResource extends JsonResource` - полностью соответствует контракту
- `Guide extends Model` - полностью Eloquent

### I (Interface Segregation)
- Controllers зависят от `CreateBookingService` (узкий интерфейс)
- Не зависят от всей DI контейнера

### D (Dependency Injection)
```php
// ✅ Good
class BookingController
{
    public function __construct(private CreateBookingService $service)
    {
    }
}

// ❌ Bad (Tight Coupling)
class BookingController
{
    private $service;
    public function __construct()
    {
        $this->service = new CreateBookingService();
    }
}
```

---

## Тестирование

### Unit Tests (Domain Logic)

```php
// Тестируем Domain rules в изоляции
public function test_participants_rejects_count_over_maximum(): void
{
    $this->expectException(InvalidArgumentException::class);
    new Participants(11); // Нет БД, нет HTTP
}

public function test_throws_exception_when_guide_not_available_on_date(): void
{
    // Мокируем только нужное
    HuntingBooking::create([...]);
    
    $this->expectException(GuideNotAvailableException::class);
    $this->service->execute([...]);
}
```

**Преимущества:**
- Быстрые тесты (нет БД)
- Ясная логика
- Легко найти ошибку

### Feature Tests (API)

```php
// Тестируем HTTP flow полностью
public function test_creates_booking_successfully(): void
{
    $guide = Guide::factory()->create();
    
    $response = $this->postJson('/api/bookings', [
        'guide_id' => $guide->id,
        ...
    ]);
    
    $response->assertStatus(201);
}
```

**Преимущества:**
- Интегрированные тесты
- Проверяют HTTP статусы
- Проверяют структуру JSON

---

## Расширение модуля

### Добавление нового Use Case

```php
// app/Application/Hunting/CancelBookingService.php
class CancelBookingService
{
    public function execute(int $bookingId): void
    {
        $booking = HuntingBooking::findOrFail($bookingId);
        
        // Доменное правило
        if ($booking->date < now()) {
            throw new CannotCancelPastBookingException();
        }
        
        $booking->delete();
        
        // Диспатчить событие
        event(new BookingCancelled($booking));
    }
}
```

### Добавление фильтра

```php
// GET /api/guides?min_experience=5&max_experience=15
// Расширить FilterGuidesRequest

public function rules(): array
{
    return [
        'min_experience' => 'nullable|integer|min:0',
        'max_experience' => 'nullable|integer|min:0',
    ];
}

// GuideController
$guides = Guide::active()
    ->when($request->has('min_experience'), fn($q) => 
        $q->where('experience_years', '>=', $request->input('min_experience'))
    )
    ->when($request->has('max_experience'), fn($q) => 
        $q->where('experience_years', '<=', $request->input('max_experience'))
    )
    ->get();
```

---

## Интеграция в BookingCore

Этапы встраивания:

1. **Package конвертация** (если нужна в другом проекте)
   ```bash
   composer require booking-core/hunting-tours
   ```

2. **Event-driven архитектура**
   ```php
   // BookingCreated может быть услышано другими модулями
   event(new BookingCreated($booking));
   
   // Слушатели
   BookingCreated::listen(PaymentProcessor::class);
   BookingCreated::listen(NotificationSender::class);
   BookingCreated::listen(AnalyticsTracker::class);
   ```

3. **Shared Resources**
   ```php
   // Кэширование доступности
   Cache::remember('guide:'.$guideId.':bookings', 3600, fn() =>
       $guide->bookings()->pluck('date')->toArray()
   );
   ```

4. **API Versioning**
   ```php
   // app/Http/Controllers/Api/V1/
   // app/Http/Controllers/Api/V2/
   ```

---

## Чеклист качества кода

- ✅ PHP 8 strict types
- ✅ Type hints everywhere
- ✅ Domain exceptions vs Infrastructure
- ✅ Service layer для Use Cases
- ✅ Form Requests для валидации
- ✅ Resources для трансформации
- ✅ Tests (Unit + Feature)
- ✅ Русские комментарии и данные
- ✅ No magic - вся логика явная
- ✅ SOLID принципы применены
