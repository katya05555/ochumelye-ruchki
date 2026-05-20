<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_register(): void
    {
        $this->post(route('register.post'), [
            'name' => 'Иванов Иван Иванович',
            'email' => 'new-user@test.ru',
            'password' => '12345678',
            'phone' => '+79000000002',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'new-user@test.ru',
            'phone' => '+79000000002',
            'role' => 'visitor',
        ]);
    }

    public function test_visitor_login_redirects_to_home(): void
    {
        User::create([
            'name' => 'Петров Петр Петрович',
            'email' => 'visitor-auth@test.ru',
            'phone' => '+79000000003',
            'password' => Hash::make('12345678'),
            'role' => 'visitor',
        ]);

        $this->post(route('login.post'), [
            'email' => 'visitor-auth@test.ru',
            'password' => '12345678',
        ])->assertRedirect(route('home'));
    }

    public function test_leader_login_redirects_to_cabinet(): void
    {
        User::create([
            'name' => 'Сидорова Анна Сергеевна',
            'email' => 'leader-auth@test.ru',
            'phone' => '+79000000004',
            'password' => Hash::make('12345678'),
            'role' => 'leader',
        ]);

        $this->post(route('login.post'), [
            'email' => 'leader-auth@test.ru',
            'password' => '12345678',
        ])->assertRedirect(route('cabinet'));
    }

    public function test_invalid_login_returns_validation_error(): void
    {
        $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => 'wrong@test.ru',
                'password' => 'bad-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Смирнов Иван Петрович',
            'email' => 'logout@test.ru',
            'phone' => '+79000000005',
            'password' => Hash::make('12345678'),
            'role' => 'visitor',
        ]);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
