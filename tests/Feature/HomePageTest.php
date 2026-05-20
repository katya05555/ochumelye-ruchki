<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MasterClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_available(): void
    {
        Category::create([
            'title' => 'Кулинария',
            'description' => 'Описание категории',
            'image' => 'cooking.jpg',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Кулинария');
    }

    public function test_category_page_shows_master_class(): void
    {
        $category = Category::create([
            'title' => 'Резьба по дереву',
            'description' => 'Описание категории',
            'image' => 'wood.jpg',
        ]);

        $leader = User::create([
            'name' => 'Иванова Ольга Ивановна',
            'email' => 'leader-home@test.ru',
            'phone' => '+79000000001',
            'password' => 'password',
            'role' => 'leader',
        ]);

        MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Основы резьбы',
            'description' => 'Учимся работать с деревом',
            'class_date' => now()->addDay()->toDateString(),
            'time_slot' => '09:00',
            'capacity' => 10,
            'price' => 1500,
        ]);

        $this->get(route('category.show', $category->id))
            ->assertOk()
            ->assertSee('Основы резьбы');
    }
}
