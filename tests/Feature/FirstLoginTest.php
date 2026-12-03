<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FirstLoginTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(bool $mustChangePassword = false, ?string $phone = null, string $role = 'user'): User
    {
        return User::create([
            'name' => 'First Login '.substr((string) uniqid(), -8),
            'username' => 'firstlogin.'.uniqid(),
            'email' => 'firstlogin.'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'phone' => $phone,
            'must_change_password' => $mustChangePassword,
        ]);
    }

    private function validPayload(string $password = 'HarysA011', string $phone = '081234567890'): array
    {
        return [
            'password' => $password,
            'password_confirmation' => $password,
            'phone' => $phone,
        ];
    }

    public function test_first_login_user_is_redirected_to_change_password(): void
    {
        $user = $this->makeUser(true);

        $this->post(route('login.attempt'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('password.change'));
    }

    public function test_first_login_without_phone_fails_and_keeps_flag(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HarysA011',
            'password_confirmation' => 'HarysA011',
        ])->assertSessionHasErrors('phone');

        $user->refresh();
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNull($user->phone);
    }

    public function test_first_login_with_invalid_phone_fails_and_keeps_flag(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload('HarysA011', '12345'))
            ->assertSessionHasErrors('phone');

        $user->refresh();
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNull($user->phone);
    }

    public function test_invalid_phone_with_non_digits_is_rejected(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload('HarysA011', '08abcdefghij'))
            ->assertSessionHasErrors('phone');

        $user->refresh();
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_first_login_with_valid_password_and_phone_succeeds(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload())
            ->assertRedirect(route('user.dashboard'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertSame('081234567890', $user->phone);
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertTrue(Hash::check('HarysA011', $user->password));
    }

    public function test_password_is_stored_as_hash(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload());

        $user->refresh();
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertNotSame('HarysA011', $user->password);
    }

    public function test_existing_phone_is_prefilled_on_change_password_page(): void
    {
        $user = $this->makeUser(true, '081234567890');

        $this->actingAs($user);

        $this->get(route('password.change'))
            ->assertOk()
            ->assertSee('Nomor HP')
            ->assertSee('value="081234567890"', false);
    }

    public function test_existing_phone_can_be_updated_during_first_login(): void
    {
        $user = $this->makeUser(true, '081234567890');

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload('HarysA011', '6281234567890'))
            ->assertRedirect(route('user.dashboard'));

        $user->refresh();
        $this->assertSame('6281234567890', $user->phone);
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('HarysA011', $user->password));
    }

    public function test_empty_phone_does_not_wipe_existing_phone(): void
    {
        $user = $this->makeUser(true, '081234567890');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HarysA011',
            'password_confirmation' => 'HarysA011',
            'phone' => '',
        ])->assertSessionHasErrors('phone');

        $user->refresh();
        $this->assertSame('081234567890', $user->phone);
        $this->assertTrue((bool) $user->must_change_password);
    }

    public function test_user_without_forced_password_is_not_redirected(): void
    {
        $user = $this->makeUser(false);

        $this->post(route('login.attempt'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('user.dashboard'));

        $this->get(route('user.dashboard'))->assertOk();
    }

    public function test_forced_password_cannot_be_bypassed_by_opening_dashboard_directly(): void
    {
        $user = $this->makeUser(true);

        $this->actingAs($user);

        $this->get(route('user.dashboard'))->assertRedirect(route('password.change'));
    }

    public function test_user_cannot_change_another_users_phone(): void
    {
        $attacker = $this->makeUser(true);
        $victim = $this->makeUser(false, '085123456789');

        $this->actingAs($attacker);

        $this->post(route('password.change.store'), $this->validPayload('HarysA011', '081234567890') + ['user_id' => $victim->id])
            ->assertRedirect(route('user.dashboard'));

        $attacker->refresh();
        $victim->refresh();

        $this->assertSame('081234567890', $attacker->phone);
        $this->assertSame('085123456789', $victim->phone);
        $this->assertFalse((bool) $attacker->must_change_password);
        $this->assertFalse((bool) $victim->must_change_password);
        $this->assertTrue(Hash::check('HarysA011', $attacker->password));
        $this->assertTrue(Hash::check('password', $victim->password));
    }

    public function test_failed_transaction_rolls_back_everything(): void
    {
        $user = $this->makeUser(true);

        DB::partialMock()->shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function (Closure $callback) {
                DB::beginTransaction();
                $callback();
                DB::rollBack();

                throw new \RuntimeException('Simulated transaction failure');
            });

        $this->actingAs($user);

        $this->post(route('password.change.store'), $this->validPayload())
            ->assertStatus(500);

        $user->refresh();
        $this->assertTrue((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNull($user->phone);
    }

    public function test_phone_appears_in_admin_data_warga(): void
    {
        $admin = $this->makeUser(false, null, 'admin');
        $this->makeUser(false, '081234567890');

        $this->actingAs($admin);

        $this->get(route('admin.users.index', ['search' => '081234567890']))
            ->assertOk()
            ->assertSee('No HP')
            ->assertSee('081234567890');
    }

    public function test_existing_login_flow_still_works(): void
    {
        $user = $this->makeUser(false, '081234567890');

        $this->post(route('login.attempt'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('user.dashboard'));

        $this->actingAs($user);

        $this->get(route('user.dashboard'))->assertOk();
    }
}
