<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tour_name' => 'required|string|max:255',
            'hunter_name' => 'required|string|max:255',
            'guide_id' => 'required|integer|exists:guides,id',
            'date' => 'required|date|after_or_equal:today',
            'participants_count' => 'required|integer|min:1|max:10',
        ];
    }

    public function messages(): array
    {
        return [
            'guide_id.exists' => 'Выбранный гид не найден',
            'date.after_or_equal' => 'Дата должна быть не раньше сегодняшнего дня',
            'participants_count.max' => 'Максимум 10 участников',
        ];
    }
}
