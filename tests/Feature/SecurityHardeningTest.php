<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, bool $mustChangePassword = false): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Security' : 'User Security',
            'username' => $role.'.security.'.uniqid(),
            'email' => $role.'.security.'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => $mustChangePassword,
        ]);
    }

    private function createPropertyAsAdmin(User $admin, User $user, string $type, string $block, string $number): void
    {
        $this->actingAs($admin);

        $this->post(route('admin.properties.store'), [
            'user_id' => $user->id,
            'type' => $type,
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
        ])->assertRedirect(route('admin.properties.index'));
    }

    private function assertInitialPassword(User $user, string $expected): void
    {
        $user->refresh();

        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertTrue(Hash::check($expected, $user->password));
        $this->assertTrue((bool) $user->must_change_password);
    }

    /**
     * Generate a block value that is clearly test-only data and unique for the
     * current run, so the fixture never collides with existing (type, block,
     * number) rows in the development database.
     */
    private function fixtureBlock(): string
    {
        return 'TST'.substr((string) uniqid(), -6);
    }

    private function fixtureNumber(): string
    {
        return 'U'.substr((string) uniqid(), -6);
    }

    public function test_valid_login_redirects_to_dashboard(): void
    {
        $admin = $this->makeUser('admin');

        $this->post(route('login.attempt'), [
            'username' => $admin->username,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_valid_login_redirects_user_to_user_dashboard(): void
    {
        $user = $this->makeUser('user');

        $this->post(route('login.attempt'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('user.dashboard'));
    }

    public function test_wrong_credentials_redirect_back_with_error(): void
    {
        $this->post(route('login.attempt'), [
            'username' => 'nonexistent.'.uniqid(),
            'password' => 'wrong-password',
        ])->assertStatus(302)->assertSessionHasErrors('username');
    }

    public function test_login_throttled_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'username' => 'nonexistent.'.uniqid(),
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post(route('login.attempt'), [
            'username' => 'nonexistent.'.uniqid(),
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_login_throttle_not_bypassed_by_changing_username(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'username' => 'spoofed.user.'.$i,
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post(route('login.attempt'), [
            'username' => 'spoofed.user.99',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_login_page_get_is_not_throttled(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->get(route('login'))->assertOk();
        }
    }

    public function test_initial_password_rumah_block_b_number_01(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'rumah', 'B', '01');

        $this->assertInitialPassword($user, 'rumahb01');
    }

    public function test_initial_password_rumah_block_c_number_14(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'rumah', 'C', '14');

        $this->assertInitialPassword($user, 'rumahc14');
    }

    public function test_initial_password_kios_block_b_number_02(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'kios', 'B', '02');

        $this->assertInitialPassword($user, 'kiosb02');
    }

    public function test_initial_password_kios_block_ruko_number_2(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'kios', 'RUKO', '2');

        $this->assertInitialPassword($user, 'kiosruko2');
    }

    public function test_initial_password_follows_number_with_letter_suffix(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'rumah', 'B', '12A');

        $this->assertInitialPassword($user, 'rumahb12a');
    }

    public function test_second_property_does_not_change_initial_password(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $block = $this->fixtureBlock();
        $firstNumber = $this->fixtureNumber();
        $secondNumber = $this->fixtureNumber();

        $this->createPropertyAsAdmin($admin, $user, 'rumah', $block, $firstNumber);
        $user->refresh();
        $firstPassword = $user->password;

        $this->createPropertyAsAdmin($admin, $user, 'rumah', $block, $secondNumber);
        $user->refresh();

        $this->assertEquals($firstPassword, $user->password);
        $this->assertTrue(Hash::check(strtolower('rumah'.$block.$firstNumber), $user->password));
    }

    public function test_third_property_does_not_change_initial_password(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $block = $this->fixtureBlock();
        $firstNumber = $this->fixtureNumber();
        $secondNumber = $this->fixtureNumber();
        $thirdBlock = $this->fixtureBlock();
        $thirdNumber = $this->fixtureNumber();

        $this->createPropertyAsAdmin($admin, $user, 'rumah', $block, $firstNumber);
        $this->createPropertyAsAdmin($admin, $user, 'rumah', $block, $secondNumber);
        $this->createPropertyAsAdmin($admin, $user, 'kios', $thirdBlock, $thirdNumber);
        $user->refresh();

        $this->assertTrue(Hash::check(strtolower('rumah'.$block.$firstNumber), $user->password));
    }

    public function test_initial_password_works_for_first_login_and_forces_change(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'rumah', 'B', '01');

        auth()->logout();

        $this->post(route('login.attempt'), [
            'username' => $user->username,
            'password' => 'rumahb01',
        ])->assertRedirect(route('password.change'));
    }

    public function test_new_password_valid_without_symbol(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HarysA011',
            'password_confirmation' => 'HarysA011',
            'phone' => '081234567890',
        ])->assertRedirect(route('user.dashboard'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('HarysA011', $user->password));
    }

    public function test_new_password_rejected_without_uppercase(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'harysa011',
            'password_confirmation' => 'harysa011',
        ])->assertSessionHasErrors('password');
    }

    public function test_new_password_rejected_without_lowercase(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HARYSA011',
            'password_confirmation' => 'HARYSA011',
        ])->assertSessionHasErrors('password');
    }

    public function test_new_password_rejected_without_number(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HarysAbcd',
            'password_confirmation' => 'HarysAbcd',
        ])->assertSessionHasErrors('password');
    }

    public function test_new_password_rejected_when_short(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'Har1A',
            'password_confirmation' => 'Har1A',
        ])->assertSessionHasErrors('password');
    }

    public function test_password_change_invalidates_initial_password(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user', true);

        $this->createPropertyAsAdmin($admin, $user, 'rumah', 'B', '01');
        $user->refresh();
        $this->assertTrue(Hash::check('rumahb01', $user->password));

        $this->actingAs($user);

        $this->post(route('password.change.store'), [
            'password' => 'HarysA011',
            'password_confirmation' => 'HarysA011',
            'phone' => '081234567890',
        ])->assertRedirect(route('user.dashboard'));

        $user->refresh();

        $this->assertFalse((bool) $user->must_change_password);
        $this->assertFalse(Hash::check('rumahb01', $user->password));
        $this->assertTrue(Hash::check('HarysA011', $user->password));
    }

    public function test_profile_password_requires_mixed_case_and_numbers(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user);

        $this->patch(route('user.profile.password'), [
            'current_password' => 'password',
            'password' => 'harysa011',
            'password_confirmation' => 'harysa011',
        ])->assertSessionHasErrors('password');

        $this->patch(route('user.profile.password'), [
            'current_password' => 'password',
            'password' => 'HarysA011',
            'password_confirmation' => 'HarysA011',
        ])->assertSessionHasNoErrors()->assertStatus(302);
    }

    public function test_property_description_rejected_above_thousand_characters(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        $this->actingAs($admin);

        $this->post(route('admin.properties.store'), [
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'B',
            'number' => 'DESC-'.uniqid(),
            'ownership_status' => 'pemilik',
            'description' => str_repeat('a', 1001),
        ])->assertSessionHasErrors('description');

        $this->post(route('admin.properties.store'), [
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'B',
            'number' => 'DESC-'.uniqid(),
            'ownership_status' => 'pemilik',
            'description' => str_repeat('a', 1000),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.properties.index'));
    }

    public function test_fee_component_description_rejected_above_thousand_characters(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin);

        $this->post(route('admin.fees.components.store'), [
            'name' => 'Komponen '.uniqid(),
            'code' => 'comp-'.uniqid(),
            'description' => str_repeat('a', 1001),
        ])->assertSessionHasErrors('description');

        $this->post(route('admin.fees.components.store'), [
            'name' => 'Komponen '.uniqid(),
            'code' => 'comp-'.uniqid(),
            'description' => str_repeat('a', 1000),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.fees.index'));
    }
}
