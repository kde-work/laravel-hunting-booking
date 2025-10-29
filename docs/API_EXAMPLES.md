# API Examples - Охотничьи туры

## Примеры запросов и ответов

### 1. Получить список активных гидов

#### Request
```bash
GET /api/guides HTTP/1.1
Host: example.com
Accept: application/json
```

#### Response (200 OK)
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

---

### 2. Фильтр гидов по опыту

#### Request
```bash
GET /api/guides?min_experience=10 HTTP/1.1
Host: example.com
Accept: application/json
```

#### Response (200 OK)
```json
[
  {
    "id": 1,
    "name": "Иван Охотник",
    "experience_years": 12,
    "is_active": true
  }
]
```

#### Response (200 OK - пустой результат)
```bash
GET /api/guides?min_experience=50
```

```json
[]
```

---

### 3. Успешное создание бронирования

#### Request
```bash
POST /api/bookings HTTP/1.1
Host: example.com
Content-Type: application/json

{
  "tour_name": "Охота на медведя в Сибири",
  "hunter_name": "Владимир Охотовед",
  "guide_id": 1,
  "date": "2025-11-15",
  "participants_count": 4
}
```

#### Response (201 CREATED)
```json
{
  "id": 42,
  "tour_name": "Охота на медведя в Сибири",
  "hunter_name": "Владимир Охотовед",
  "guide": {
    "id": 1,
    "name": "Иван Охотник",
    "experience_years": 12,
    "is_active": true
  },
  "date": "2025-11-15",
  "participants_count": 4,
  "created_at": "2025-10-29T14:23:45.000000Z"
}
```

---

### 4. Ошибка - Гид не найден

#### Request
```bash
POST /api/bookings HTTP/1.1
Content-Type: application/json

{
  "tour_name": "Охота на лося",
  "hunter_name": "Петр Стрелок",
  "guide_id": 999,
  "date": "2025-11-20",
  "participants_count": 2
}
```

#### Response (422 UNPROCESSABLE ENTITY)
```json
{
  "message": "Гид не найден или неактивен"
}
```

---

### 5. Ошибка - Гид уже занят

#### Request
```bash
POST /api/bookings HTTP/1.1
Content-Type: application/json

{
  "tour_name": "Охота на куропатку",
  "hunter_name": "Максим Путник",
  "guide_id": 1,
  "date": "2025-11-15",
  "participants_count": 2
}
```

**Примечание:** На 2025-11-15 уже есть бронирование на этого гида

#### Response (409 CONFLICT)
```json
{
  "message": "У выбранного гида уже есть бронирование на эту дату"
}
```

---

### 6. Ошибка - Слишком много участников

#### Request
```bash
POST /api/bookings HTTP/1.1
Content-Type: application/json

{
  "tour_name": "Охота на дичь",
  "hunter_name": "Николай Охотник",
  "guide_id": 1,
  "date": "2025-11-25",
  "participants_count": 15
}
```

#### Response (400 BAD REQUEST)
```json
{
  "message": "Максимум 10 участников"
}
```

---

### 7. Ошибка - Дата в прошлом

#### Request
```bash
POST /api/bookings HTTP/1.1
Content-Type: application/json

{
  "tour_name": "Охота на кабана",
  "hunter_name": "Егор Охотоман",
  "guide_id": 1,
  "date": "2025-10-01",
  "participants_count": 3
}
```

#### Response (422 UNPROCESSABLE ENTITY)
```json
{
  "message": "The date field must be a date after or equal to today.",
  "errors": {
    "date": ["The date field must be a date after or equal to today."]
  }
}
```

---

### 8. Ошибка - Недостающие поля

#### Request
```bash
POST /api/bookings HTTP/1.1
Content-Type: application/json

{
  "tour_name": "Охота на фазана"
}
```

#### Response (422 UNPROCESSABLE ENTITY)
```json
{
  "message": "The following fields are required: hunter_name, guide_id, date, participants_count",
  "errors": {
    "hunter_name": ["The hunter_name field is required."],
    "guide_id": ["The guide_id field is required."],
    "date": ["The date field is required."],
    "participants_count": ["The participants_count field is required."]
  }
}
```

---

## cURL примеры

### Получить список гидов
```bash
curl -X GET "http://localhost:8000/api/guides" \
  -H "Accept: application/json"
```

### Получить гидов с опытом >= 10 лет
```bash
curl -X GET "http://localhost:8000/api/guides?min_experience=10" \
  -H "Accept: application/json"
```

### Создать бронирование
```bash
curl -X POST "http://localhost:8000/api/bookings" \
  -H "Content-Type: application/json" \
  -d '{
    "tour_name": "Охота на медведя",
    "hunter_name": "Иван Охотовед",
    "guide_id": 1,
    "date": "2025-11-15",
    "participants_count": 4
  }'
```

---

## JavaScript/Fetch примеры

### Получить список гидов
```javascript
fetch('/api/guides')
  .then(response => response.json())
  .then(guides => console.log(guides))
  .catch(error => console.error('Error:', error));
```

### Создать бронирование
```javascript
fetch('/api/bookings', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    tour_name: 'Охота на медведя',
    hunter_name: 'Владимир Охотовед',
    guide_id: 1,
    date: '2025-11-15',
    participants_count: 4
  })
})
  .then(response => {
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    return response.json();
  })
  .then(booking => console.log('Booking created:', booking))
  .catch(error => console.error('Error:', error));
```

### С обработкой ошибок
```javascript
async function createBooking(data) {
  try {
    const response = await fetch('/api/bookings', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });

    if (response.status === 201) {
      const booking = await response.json();
      console.log('✅ Бронирование создано:', booking);
      return booking;
    } else if (response.status === 409) {
      const error = await response.json();
      console.error('❌ Гид уже занят:', error.message);
    } else if (response.status === 400) {
      const error = await response.json();
      console.error('❌ Ошибка валидации:', error.message);
    } else if (response.status === 422) {
      const error = await response.json();
      console.error('❌ Некорректные данные:', error.message);
    }
  } catch (error) {
    console.error('💥 Ошибка сети:', error);
  }
}

createBooking({
  tour_name: 'Охота на медведя',
  hunter_name: 'Петр Стрелок',
  guide_id: 1,
  date: '2025-11-15',
  participants_count: 4
});
```

---

## Статус коды

| Код | Статус | Описание |
|-----|--------|----------|
| 200 | OK | Успешно получены данные |
| 201 | Created | Бронирование успешно создано |
| 400 | Bad Request | Ошибка валидации бизнес-правил (> 10 участников) |
| 409 | Conflict | Конфликт - гид уже занят на эту дату |
| 422 | Unprocessable Entity | Ошибка валидации полей или гид не найден |
| 500 | Internal Server Error | Ошибка сервера |

---

## Правила валидации

### CreateBookingRequest

| Поле | Правило | Ошибка |
|------|---------|--------|
| `tour_name` | required, string, max:255 | Обязательно, должно быть строкой (макс 255 символов) |
| `hunter_name` | required, string, max:255 | Обязательно, должно быть строкой (макс 255 символов) |
| `guide_id` | required, integer, exists:guides,id | Обязательно, должно быть числом, гид должен существовать |
| `date` | required, date, after_or_equal:today | Обязательно, должна быть валидной датой, не раньше сегодня |
| `participants_count` | required, integer, min:1, max:10 | Обязательно, от 1 до 10 участников |

---

## Примечания

- Все даты в формате ISO 8601: `YYYY-MM-DD`
- Все ответы в JSON формате
- Все ошибки содержат поле `message` с описанием
- Используется UTC timezone

