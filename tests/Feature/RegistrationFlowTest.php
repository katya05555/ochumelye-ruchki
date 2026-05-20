<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MasterClass;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_open_booking_confirmation_page(): void
    {
        [$visitor, $masterClass] = $this->prepareRegistrationData();

        $this->actingAs($visitor)
            ->get(route('booking.confirm', $masterClass->id))
            ->assertOk()
            ->assertSee('Подтверждение записи');
    }

    public function test_visitor_can_register_for_master_class(): void
    {
        [$visitor, $masterClass] = $this->prepareRegistrationData();

        $this->actingAs($visitor)
            ->post(route('booking.store', $masterClass->id))
            ->assertRedirect(route('category.show', $masterClass->category_id));

        $this->assertDatabaseHas('registrations', [
            'master_class_id' => $masterClass->id,
            'user_id' => $visitor->id,
        ]);
    }

    public function test_visitor_cannot_register_twice(): void
    {
        [$visitor, $masterClass] = $this->prepareRegistrationData();

        Registration::create([
            'master_class_id' => $masterClass->id,
            'user_id' => $visitor->id,
        ]);

        $this->actingAs($visitor)
            ->post(route('booking.store', $masterClass->id))
            ->assertRedirect(route('category.show', $masterClass->category_id))
            ->assertSessionHas('errorMessage');
    }

    public function test_leader_cannot_register_for_master_class(): void
    {
        [$visitor, $masterClass] = $this->prepareRegistrationData();

        $leader = User::create([
            'name' => 'Лидер Тестовый Иванович',
            'email' => 'leader-register@test.ru',
            'phone' => '+79000000023',
            'password' => 'password',
            'role' => 'leader',
        ]);

        $this->actingAs($leader)
            ->post(route('booking.store', $masterClass->id))
            ->assertRedirect(route('home'))
            ->assertSessionHas('errorMessage');

        $this->assertDatabaseMissing('registrations', [
            'master_class_id' => $masterClass->id,
            'user_id' => $visitor->id,
        ]);
    }

    public function test_cancel_registration_button_redirects_to_category(): void
    {
        [$visitor, $masterClass] = $this->prepareRegistrationData();

        $this->actingAs($visitor)
            ->post(route('booking.cancel', $masterClass->id))
            ->assertRedirect(route('category.show', $masterClass->category_id))
            ->assertSessionHas('errorMessage');
    }

    private function prepareRegistrationData(): array
    {
        $category = Category::create([
            'title' => 'Кулинария',
            'description' => 'Описание категории',
            'image' => 'cooking.jpg',
        ]);

        $leader = User::create([
            'name' => 'Ведущий Тестовый Иванович',
            'email' => 'leader-flow@test.ru',
            'phone' => '+79000000020',
            'password' => 'password',
            'role' => 'leader',
        ]);

        $visitor = User::create([
            'name' => 'Посетитель Тестовый Иванович',
            'email' => 'visitor-flow@test.ru',
            'phone' => '+79000000021',
            'password' => 'password',
            'role' => 'visitor',
        ]);

        $masterClass = MasterClass::create([
            'category_id' => $category->id,
            'leader_id' => $leader->id,
            'title' => 'Тестовая кулинария',
            'description' => 'Описание мастер-класса',
            'class_date' => now()->addDays(2)->toDateString(),
            'time_slot' => '09:00',
            'capacity' => 2,
            'price' => 1000,
        ]);

        return [$visitor, $masterClass];
    }
}
