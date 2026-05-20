<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MasterClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterClassManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_leader_can_open_cabinet(): void
    {
        $leader = $this->createUser('leader-cabinet@test.ru', '+79000000006', 'leader');

        Category::create([
            'title' => 'Архитектурное моделирование',
            'description' => 'Описание категории',
            'image' => 'architecture.jpg',
        ]);

        $this->actingAs($leader)
            ->get(route('cabinet'))
            ->assertOk()
            ->assertSee('Мои мастер-классы');
    }

    public function test_visitor_cannot_open_leader_cabinet(): void
    {
        $visitor = $this->createUser('visitor-cabinet@test.ru', '+79000000007', 'visitor');

        $this->actingAs($visitor)
            ->get(route('cabinet'))
            ->assertRedirect(route('home'));
    }

    public function test_leader_can_create_master_class(): void
    {
        $leader = $this->createUser('leader-create@test.ru', '+79000000008', 'leader');
        $category = $this->createCategory();

        $this->actingAs($leader)
            ->post(route('master-class.store'), [
                'category_id' => $category->id,
                'title' => 'Гончарное дело',
                'description' => 'Создаем изделие из глины',
                'class_date' => now()->addDays(2)->toDateString(),
                'time_slot' => '11:00',
                'capacity' => 8,
                'price' => 1800,
            ])
            ->assertRedirect(route('cabinet'));

        $this->assertDatabaseHas('master_classes', [
            'title' => 'Гончарное дело',
            'leader_id' => $leader->id,
            'price' => 1800,
        ]);
    }

    public function test_leader_cannot_create_master_class_on_busy_slot(): void
    {
        $leader = $this->createUser('leader-busy@test.ru', '+79000000009', 'leader');
        $category = $this->createCategory();
        $classDate = now()->addDays(3)->toDateString();

        MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Занятый слот',
            'description' => 'Описание',
            'class_date' => $classDate,
            'time_slot' => '13:00',
            'capacity' => 5,
            'price' => 1000,
        ]);

        $this->actingAs($leader)
            ->from(route('master-class.create'))
            ->post(route('master-class.store'), [
                'category_id' => $category->id,
                'title' => 'Другой мастер-класс',
                'description' => 'Описание',
                'class_date' => $classDate,
                'time_slot' => '13:00',
                'capacity' => 6,
                'price' => 1200,
            ])
            ->assertRedirect(route('master-class.create'))
            ->assertSessionHasErrors('time_slot');
    }

    public function test_busy_slots_endpoint_returns_json(): void
    {
        $leader = $this->createUser('leader-slots@test.ru', '+79000000010', 'leader');
        $category = $this->createCategory();
        $classDate = now()->addDays(4)->toDateString();

        MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Акварель',
            'description' => 'Описание',
            'class_date' => $classDate,
            'time_slot' => '15:00',
            'capacity' => 6,
            'price' => 900,
        ]);

        $this->actingAs($leader)
            ->getJson(route('master-class.busy-slots', ['date' => $classDate]))
            ->assertOk()
            ->assertJson(['15:00']);
    }

    public function test_leader_can_update_own_master_class(): void
    {
        $leader = $this->createUser('leader-update@test.ru', '+79000000011', 'leader');
        $category = $this->createCategory();
        $masterClass = $this->createMasterClass($category, $leader);

        $this->actingAs($leader)
            ->post(route('master-class.update', $masterClass->id), [
                'description' => 'Обновленное описание',
                'price' => 2500,
            ])
            ->assertRedirect(route('master-class.show', $masterClass->id));

        $this->assertDatabaseHas('master_classes', [
            'id' => $masterClass->id,
            'description' => 'Обновленное описание',
            'price' => 2500,
        ]);
    }

    private function createCategory(): Category
    {
        return Category::create([
            'title' => 'Кулинария',
            'description' => 'Описание категории',
            'image' => 'cooking.jpg',
        ]);
    }

    private function createUser(string $email, string $phone, string $role): User
    {
        return User::create([
            'name' => 'Тестовый Пользователь Иванович',
            'email' => $email,
            'phone' => $phone,
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createMasterClass(Category $category, User $leader): MasterClass
    {
        return MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Тестовый мастер-класс',
            'description' => 'Описание',
            'class_date' => now()->addDays(5)->toDateString(),
            'time_slot' => '09:00',
            'capacity' => 10,
            'price' => 1000,
        ]);
    }
}
