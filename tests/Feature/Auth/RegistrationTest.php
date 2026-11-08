<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    $user = User::where('email', 'test@example.com')->firstOrFail();

    expect($user->name)->toBe('John Doe');
    expect(Hash::check('password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('users cannot register with an existing email', function () {
    $existingUser = User::factory()->create();

    $response = $this->post(route('register.store'), [
        'name' => 'Another User',
        'email' => $existingUser->email,
        'password' => 'BookStore123!',
        'password_confirmation' => 'BookStore123!',
    ]);

    $response->assertSessionHasErrors('email');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

test('users cannot register with a short password', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'short-password@example.com',
        'password' => 'Abc12!',
        'password_confirmation' => 'Abc12!',
    ]);

    $response->assertSessionHasErrors('password');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('users cannot register with mismatched password confirmation', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'mismatch@example.com',
        'password' => 'BookStore123!',
        'password_confirmation' => 'BookStore456!',
    ]);

    $response->assertSessionHasErrors('password');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});
