<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\HuntingBooking;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Feature тесты для API бронирований
class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    // Успешное создание бронирования с валидными данными
    public function test_creates_booking_successfully_with_valid_data(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Дмитрий Охотник',
            'experience_years' => 12,
            'is_active' => true,
        ]);

        $payload = [
            'tour_name' => 'Охота на медведя в Сибири',
            'hunter_name' => 'Владимир Охотовед',
            'guide_id' => $guide->id,
            'date' => now()->addDays(7)->toDateString(),
            'participants_count' => 4,
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('tour_name', 'Охота на медведя в Сибири')
            ->assertJsonPath('hunter_name', 'Владимир Охотовед')
            ->assertJsonPath('guide.name', 'Дмитрий Охотник')
            ->assertJsonPath('participants_count', 4);

        $this->assertDatabaseHas('hunting_bookings', [
            'tour_name' => 'Охота на медведя в Сибири',
            'guide_id' => $guide->id,
        ]);
    }

    // Ошибка 422 при попытке забронировать неактивного гида
    public function test_returns_unprocessable_entity_for_inactive_guide(): void
    {
        $guide = Guide::factory()->inactive()->create([
            'name' => 'Константин Пенсионер',
        ]);

        $payload = [
            'tour_name' => 'Охота на лося',
            'hunter_name' => 'Егор Охотоман',
            'guide_id' => $guide->id,
            'date' => now()->addDays(5)->toDateString(),
            'participants_count' => 3,
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Гид не найден или неактивен');
    }

    // Ошибка 409 при конфликте дат (гид уже занят)
    public function test_returns_conflict_when_guide_already_booked(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Сергей Популярный',
            'is_active' => true,
        ]);

        $date = now()->addDays(10)->toDateString();

        // Первое бронирование
        HuntingBooking::create([
            'tour_name' => 'Охота на фазана',
            'hunter_name' => 'Павел Охотник',
            'guide_id' => $guide->id,
            'date' => $date,
            'participants_count' => 2,
        ]);

        // Попытка второго бронирования на ту же дату
        $payload = [
            'tour_name' => 'Охота на куропатку',
            'hunter_name' => 'Максим Стрелок',
            'guide_id' => $guide->id,
            'date' => $date,
            'participants_count' => 2,
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'У выбранного гида уже есть бронирование на эту дату');
    }

    // Ошибка 400 при превышении максимального количества участников
    public function test_returns_bad_request_for_too_many_participants(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Александр Лесник',
            'is_active' => true,
        ]);

        $payload = [
            'tour_name' => 'Охота на дичь',
            'hunter_name' => 'Николай Охотник',
            'guide_id' => $guide->id,
            'date' => now()->addDays(8)->toDateString(),
            'participants_count' => 15,
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Максимум 10 участников');
    }

    // Ошибка валидации при недостающих полях
    public function test_returns_validation_error_for_missing_fields(): void
    {
        $payload = [
            'tour_name' => 'Охота на кабана',
            // Недостающие обязательные поля
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['hunter_name', 'guide_id', 'date', 'participants_count']);
    }

    // Ошибка валидации при дате в прошлом
    public function test_returns_validation_error_for_past_date(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Валентин Охотовед',
            'is_active' => true,
        ]);

        $payload = [
            'tour_name' => 'Охота на кабана',
            'hunter_name' => 'Иван Стрелок',
            'guide_id' => $guide->id,
            'date' => now()->subDays(1)->toDateString(),
            'participants_count' => 2,
        ];

        $response = $this->postJson('/api/bookings', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }
}
