<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Application\Hunting\CreateBookingService;
use App\Domain\Hunting\Exceptions\InvalidGuideException;
use App\Domain\Hunting\Exceptions\GuideNotAvailableException;
use App\Models\Guide;
use App\Models\HuntingBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Unit тесты для Application Service CreateBookingService
class CreateBookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private CreateBookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CreateBookingService();
    }

    // Успешное создание бронирования с валидными данными
    public function test_successfully_creates_booking_with_valid_data(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Иван Охотник',
            'experience_years' => 5,
            'is_active' => true,
        ]);

        $data = [
            'tour_name' => 'Охота на медведя',
            'hunter_name' => 'Петр Стрелок',
            'guide_id' => $guide->id,
            'date' => now()->addDays(5)->toDateString(),
            'participants_count' => 3,
        ];

        $booking = $this->service->execute($data);

        $this->assertInstanceOf(HuntingBooking::class, $booking);
        $this->assertEquals('Охота на медведя', $booking->tour_name);
        $this->assertEquals('Петр Стрелок', $booking->hunter_name);
        $this->assertEquals($guide->id, $booking->guide_id);
        $this->assertEquals(3, $booking->participants_count);
    }

    // Исключение при попытке забронировать неактивного гида
    public function test_throws_exception_for_inactive_guide(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Серый Охотник',
            'is_active' => false,
        ]);

        $data = [
            'tour_name' => 'Охота на лося',
            'hunter_name' => 'Егор Природолюб',
            'guide_id' => $guide->id,
            'date' => now()->addDays(7)->toDateString(),
            'participants_count' => 4,
        ];

        $this->expectException(InvalidGuideException::class);
        $this->service->execute($data);
    }

    // Исключение при попытке забронировать несуществующего гида
    public function test_throws_exception_for_nonexistent_guide(): void
    {
        $data = [
            'tour_name' => 'Охота на кабана',
            'hunter_name' => 'Николай Странник',
            'guide_id' => 9999,
            'date' => now()->addDays(3)->toDateString(),
            'participants_count' => 2,
        ];

        $this->expectException(InvalidGuideException::class);
        $this->service->execute($data);
    }

    // Исключение при попытке забронировать гида на дату, когда он занят
    public function test_throws_exception_when_guide_not_available_on_date(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Константин Лесник',
            'experience_years' => 8,
            'is_active' => true,
        ]);

        $date = now()->addDays(10)->toDateString();

        // Создаём существующее бронирование на эту дату
        HuntingBooking::create([
            'tour_name' => 'Охота на фазана',
            'hunter_name' => 'Павел Охотник',
            'guide_id' => $guide->id,
            'date' => $date,
            'participants_count' => 2,
        ]);

        $data = [
            'tour_name' => 'Охота на куропатку',
            'hunter_name' => 'Максим Путник',
            'guide_id' => $guide->id,
            'date' => $date,
            'participants_count' => 3,
        ];

        $this->expectException(GuideNotAvailableException::class);
        $this->service->execute($data);
    }

    // Исключение при превышении максимального количества участников
    public function test_throws_exception_for_too_many_participants(): void
    {
        $guide = Guide::factory()->create([
            'name' => 'Виктор Охотник',
            'is_active' => true,
        ]);

        $data = [
            'tour_name' => 'Охота на дичь',
            'hunter_name' => 'Александр Искатель',
            'guide_id' => $guide->id,
            'date' => now()->addDays(15)->toDateString(),
            'participants_count' => 15,
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->service->execute($data);
    }
}
