<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Domain\Hunting\ValueObjects\Participants;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Unit тесты для Participants Value Object
class HuntingBookingTest extends TestCase
{
    use RefreshDatabase;

    // Валидные количества участников должны создаваться без ошибок
    public function test_participants_value_object_accepts_valid_count(): void
    {
        $participants = new Participants(5);
        $this->assertEquals(5, $participants->getValue());
    }

    // Максимально допустимое количество участников (10)
    public function test_participants_accepts_maximum_count(): void
    {
        $participants = new Participants(10);
        $this->assertEquals(10, $participants->getValue());
    }

    // Количество участников не может быть больше 10
    public function test_participants_rejects_count_over_maximum(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Максимум ' . Participants::getMaxCount() . ' участников');
        
        new Participants(11);
    }

    // Количество участников не может быть нулевым или отрицательным
    public function test_participants_rejects_zero_and_negative_count(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Количество участников должно быть больше нуля');
        
        new Participants(0);
    }

    // Проверка максимального лимита участников
    public function test_get_max_count_returns_correct_value(): void
    {
        $this->assertEquals(10, Participants::getMaxCount());
    }
}
