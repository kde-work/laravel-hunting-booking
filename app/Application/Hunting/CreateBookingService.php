<?php

namespace App\Application\Hunting;

use App\Domain\Hunting\ValueObjects\Participants;
use App\Domain\Hunting\Exceptions\GuideNotAvailableException;
use App\Domain\Hunting\Exceptions\InvalidGuideException;
use App\Models\Guide;
use App\Models\HuntingBooking;

// Application Service (Use Case) для создания бронирования
class CreateBookingService
{
    // Создать новое бронирование тура с валидацией всех бизнес-правил
    public function execute(array $data): HuntingBooking
    {
        $guide = Guide::find($data['guide_id']);
        
        if (!$guide || !$guide->is_active) {
            throw new InvalidGuideException();
        }

        // Валидируем участников через Value Object (будет выброшено исключение если > 10)
        $participants = new Participants($data['participants_count']);

        // Проверяем, нет ли другого бронирования на эту дату
        $existingBooking = HuntingBooking::where('guide_id', $guide->id)
            ->whereDate('date', $data['date'])
            ->exists();

        if ($existingBooking) {
            throw new GuideNotAvailableException();
        }

        return HuntingBooking::create([
            'tour_name' => $data['tour_name'],
            'hunter_name' => $data['hunter_name'],
            'guide_id' => $guide->id,
            'date' => $data['date'],
            'participants_count' => $participants->getValue(),
        ]);
    }
}
