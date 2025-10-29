<?php

namespace App\Domain\Hunting\Exceptions;

use Exception;

// Исключение при попытке забронировать несуществующего или неактивного гида
class InvalidGuideException extends Exception
{
    public function __construct()
    {
        parent::__construct('Гид не найден или неактивен');
    }
}
