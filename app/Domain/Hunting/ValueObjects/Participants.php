<?php

namespace App\Domain\Hunting\ValueObjects;

// Value Object для количества участников с ограничением
class Participants
{
    private const MAX_PARTICIPANTS = 10;

    public function __construct(private int $count)
    {
        if ($count <= 0) {
            throw new \InvalidArgumentException('Количество участников должно быть больше нуля');
        }

        if ($count > self::MAX_PARTICIPANTS) {
            throw new \InvalidArgumentException("Максимум {$this->getMaxCount()} участников");
        }
    }

    public function getValue(): int
    {
        return $this->count;
    }

    public static function getMaxCount(): int
    {
        return self::MAX_PARTICIPANTS;
    }
}
