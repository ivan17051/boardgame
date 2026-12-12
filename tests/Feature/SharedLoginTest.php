<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SharedLoginTest extends TestCase
{
    private $credentials = ['username' => '08120007721', 'password' => 'shared-password'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'login_test', 'database.connections.login_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        DB::statement('create table m_users (id integer primary key, username text, password text, is_active integer, remember_token text)');
        DB::statement('create table m_members (id integer primary key, no_hp text, password text)');
        DB::table('m_users')->insert(['username' => $this->credentials['username'],
            'password' => Hash::make('shared-password'), 'is_active' => 1]);
        DB::table('m_members')->insert(['no_hp' => '+628120007721', 'password' => Hash::make('shared-password')]);
    }

    public function test_staff_username_and_remember_option(): void
    {
        DB::table('m_users')->update(['username' => 'cashier']);
        $this->credentials['username'] = 'cashier';
        $this->post('/login', $this->credentials + ['remember' => '1'])->assertRedirect(route('rental.index'));
        $this->assertAuthenticated('web');
        $this->assertNotEmpty(DB::table('m_users')->value('remember_token'));
    }

    public function test_existing_member_link_and_form(): void
    {
        $this->get(route('member.login'))->assertRedirect(route('login'));
        $this->post(route('member.authenticate'), ['no_hp' => '0812 000 7721', 'password' => 'shared-password'])
            ->assertRedirect(route('member.history'));
        $this->assertAuthenticated('member');
    }

    public function test_changed_password_invalidates_choice(): void
    {
        $choice = $this->prompt();
        DB::table('m_members')->update(['password' => Hash::make('new-password')]);
        $this->post('/login/choose', $choice + ['account' => 'member'])->assertSessionHasErrors();
        $this->assertGuest('member');
        $this->assertGuest('web');
    }

    public function test_only_matching_password_signs_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Username atau nomor HP')
            ->assertSeeInOrder(['id="loginPassword"', 'id="togglePassword"', "togglePassword.addEventListener('click'"], false);
        DB::table('m_users')->update(['password' => Hash::make('staff-password')]);
        $this->post('/login', $this->credentials)->assertRedirect(route('member.history'))
            ->assertSessionHas('member_password_version');
        $this->assertAuthenticated('member');
        $this->assertGuest('web');
        $this->credentials['password'] = 'staff-password';
        $this->post('/login', $this->credentials)->assertRedirect(route('rental.index'));
        $this->assertAuthenticated('web');
        $this->assertGuest('member');
    }

    private function prompt(): array
    {
        $response = $this->post('/login', $this->credentials)->assertOk()->assertSee('Pilih akun');
        $this->assertGuest('web');
        $this->assertGuest('member');

        return ['challenge' => $response->viewData('challenge')];
    }

    public function test_choose_member(): void
    {
        $this->post('/login/choose', $this->prompt() + ['account' => 'member'])
            ->assertRedirect(route('member.history'))->assertSessionMissing('login_choice');
        $this->assertAuthenticated('member');
        $this->assertGuest('web');
    }

    public function test_choose_staff(): void
    {
        $this->post('/login/choose', $this->prompt() + ['account' => 'staff'])
            ->assertRedirect(route('rental.index'));
        $this->assertAuthenticated('web');
        $this->assertGuest('member');
    }

    public function test_disabled_staff_cannot_be_selected(): void
    {
        $choice = $this->prompt();
        DB::table('m_users')->update(['is_active' => 0]);
        $this->post('/login/choose', $choice + ['account' => 'staff'])->assertSessionHasErrors();
        $this->assertGuest('web');
        $this->post('/login', $this->credentials)->assertRedirect(route('member.history'));
    }

    public function test_expired_choice_and_wrong_password_fail(): void
    {
        $choice = $this->prompt();
        $this->travel(3)->minutes();
        $this->post('/login/choose', $choice + ['account' => 'member'])->assertSessionHasErrors();
        $this->credentials['password'] = 'incorrect';
        $this->post('/login', $this->credentials)->assertSessionHasErrors('username');
        $this->assertGuest('member');
        $this->assertGuest('web');
    }
}
