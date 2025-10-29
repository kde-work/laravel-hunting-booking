<?php

namespace App\Domain\Hunting\Exceptions;

use Exception;

// Исключение при недоступности гида на выбранную дату
class GuideNotAvailableException extends Exception
{
    public function __construct()
    {
        parent::__construct('У выбранного гида уже есть бронирование на эту дату');
    }
}
