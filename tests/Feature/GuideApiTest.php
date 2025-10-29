<?php

namespace Tests\Feature;

use App\Models\Guide;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Feature тесты для API гидов
class GuideApiTest extends TestCase
{
    use RefreshDatabase;

    // Возвращает список активных гидов
    public function test_returns_list_of_active_guides(): void
    {
        Guide::factory()->create([
            'name' => 'Владимир Охотовед',
            'experience_years' => 10,
            'is_active' => true,
        ]);

        Guide::factory()->create([
            'name' => 'Дмитрий Егерь',
            'experience_years' => 5,
            'is_active' => true,
        ]);

        // Неактивный гид не должен быть в списке
        Guide::factory()->create([
            'name' => 'Анатолий Отдыхающий',
            'experience_years' => 15,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/guides');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Владимир Охотовед')
            ->assertJsonPath('data.1.name', 'Дмитрий Егерь')
            ->assertJsonMissing(['name' => 'Анатолий Отдыхающий']);
    }

    // Фильтрует гидов по минимальному опыту
    public function test_filters_guides_by_minimum_experience(): void
    {
        Guide::factory()->create([
            'name' => 'Сергей Ветеран',
            'experience_years' => 8,
            'is_active' => true,
        ]);

        Guide::factory()->create([
            'name' => 'Роман Новичок',
            'experience_years' => 2,
            'is_active' => true,
        ]);

        Guide::factory()->create([
            'name' => 'Леонид Мастер',
            'experience_years' => 15,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/guides?min_experience=5');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.experience_years', 8)
            ->assertJsonPath('data.1.experience_years', 15)
            ->assertJsonMissing(['experience_years' => 2]);
    }

    // Возвращает пустой список если нет активных гидов
    public function test_returns_empty_list_when_no_active_guides(): void
    {
        Guide::factory()->create([
            'name' => 'Евгений Уходящий',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/guides');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }
}
