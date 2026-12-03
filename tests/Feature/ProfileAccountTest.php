<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAccountTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $name, string $username): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Profil',
            'username' => 'admin.profil.'.uniqid(),
            'email' => 'admin.profil@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    public function test_profile_page_renders_account_form(): void
    {
        $user = $this->makeUser('Warga Profil', 'warga.profil');

        $this->actingAs($user);

        $this->get(route('user.profile'))
            ->assertOk()
            ->assertSee('Ubah Profil')
            ->assertSee('Username')
            ->assertSee('name="name"', false)
            ->assertSee('name="username"', false);
    }

    public function test_warga_can_update_name_and_username(): void
    {
        $user = $this->makeUser('Nama Lama', 'username.lama');

        $this->actingAs($user);

        $this->patch(route('user.profile.account'), [
            'name' => 'Nama Baru',
            'username' => 'username.baru',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('username.baru', $user->username);
    }

    public function test_warga_can_update_only_display_name(): void
    {
        $user = $this->makeUser('Nama Tampil Lama', 'username.tetap');

        $this->actingAs($user);

        $this->patch(route('user.profile.account'), [
            'name' => 'Nama Tampil Baru',
            'username' => 'username.tetap',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('Nama Tampil Baru', $user->name);
        $this->assertSame('username.tetap', $user->username);
    }

    public function test_username_that_belongs_to_other_user_is_rejected(): void
    {
        $other = $this->makeUser('Warga Lain', 'username.dipakai');
        $user = $this->makeUser('Warga Aktif', 'username.aktif');

        $this->actingAs($user);

        $this->from(route('user.profile'))
            ->patch(route('user.profile.account'), [
                'name' => $user->name,
                'username' => $other->username,
            ])->assertRedirect(route('user.profile'))
            ->assertSessionHasErrors('username');

        $user->refresh();

        $this->assertSame('username.aktif', $user->username);
    }

    public function test_own_username_unchanged_is_allowed(): void
    {
        $user = $this->makeUser('Warga Sendiri', 'username.sendiri');

        $this->actingAs($user);

        $this->patch(route('user.profile.account'), [
            'name' => 'Warga Sendiri',
            'username' => 'username.sendiri',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('username.sendiri', $user->username);
    }

    public function test_username_cannot_be_empty(): void
    {
        $user = $this->makeUser('Warga Kosong', 'username.kosong');

        $this->actingAs($user);

        $this->from(route('user.profile'))
            ->patch(route('user.profile.account'), [
                'name' => 'Warga Kosong',
                'username' => '',
            ])->assertSessionHasErrors('username');

        $user->refresh();

        $this->assertSame('username.kosong', $user->username);
    }

    public function test_login_still_works_with_new_username_and_old_does_not(): void
    {
        $user = $this->makeUser('Login Test', 'login.lama');

        $this->actingAs($user);

        $this->patch(route('user.profile.account'), [
            'name' => 'Login Test',
            'username' => 'login.baru',
        ])->assertRedirect()
            ->assertSessionHas('success');

        // Logout the current session so login can be exercised fresh.
        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'username' => 'login.lama',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->post(route('login.attempt'), [
            'username' => 'login.baru',
            'password' => 'password',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_username_unique_rule_also_blocks_other_role_users(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('Warga Unik', 'username.unik');

        $this->actingAs($user);

        $this->from(route('user.profile'))
            ->patch(route('user.profile.account'), [
                'name' => $user->name,
                'username' => $admin->username,
            ])->assertSessionHasErrors('username');
    }
}
