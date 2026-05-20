<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\MasterClass;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterClassModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_class_calculates_free_places(): void
    {
        $category = Category::create([
            'title' => 'Кулинария',
            'description' => 'Описание категории',
            'image' => 'cooking.jpg',
        ]);

        $leader = $this->createUser('leader-model@test.ru', '+79000000030', 'leader');
        $visitor = $this->createUser('visitor-model@test.ru', '+79000000031', 'visitor');

        $masterClass = MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Тест свободных мест',
            'description' => 'Описание',
            'class_date' => now()->addDay()->toDateString(),
            'time_slot' => '11:00',
            'capacity' => 3,
            'price' => 700,
        ]);

        Registration::create([
            'master_class_id' => $masterClass->id,
            'user_id' => $visitor->id,
        ]);

        $this->assertSame(2, $masterClass->freePlaces());
        $this->assertTrue($masterClass->hasFreePlaces());
    }

    public function test_user_role_helpers_work_correctly(): void
    {
        $leader = $this->createUser('leader-role@test.ru', '+79000000032', 'leader');
        $visitor = $this->createUser('visitor-role@test.ru', '+79000000033', 'visitor');

        $this->assertTrue($leader->isLeader());
        $this->assertFalse($leader->isVisitor());
        $this->assertTrue($visitor->isVisitor());
        $this->assertFalse($visitor->isLeader());
    }

    private function createUser(string $email, string $phone, string $role): User
    {
        return User::create([
            'name' => 'Пользователь Тестовый Иванович',
            'email' => $email,
            'phone' => $phone,
            'password' => 'password',
            'role' => $role,
        ]);
    }
}
