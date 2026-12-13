<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    public function test_login_page_links_to_a_separate_registration_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSee('Buat akun baru')
            ->assertSee('Olah Waktu')
            ->assertDontSee('todo-list telkom school')
            ->assertDontSee('name="password_confirmation"', false);
    }

    public function test_registration_page_has_separate_account_fields_and_links_back_to_login(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun baru')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('id="register-success-link"', false)
            ->assertSee('id="register-success-link" class="register-success-link" href="'.route('login').'" hidden', false)
            ->assertSee(route('login'));
    }

    public function test_unknown_paths_show_a_branded_not_found_page(): void
    {
        $this->get('/path-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('ERROR 404')
            ->assertSee('Logo Telkom Schools')
            ->assertSee('Olah Waktu');
    }
}
