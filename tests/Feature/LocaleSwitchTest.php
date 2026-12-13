<?php

test('switching language stores it in the session and goes back to the previous page', function () {
    $this->from('/books')
        ->get('/language/en')
        ->assertRedirect('/books')
        ->assertSessionHas('locale', 'en');
});

test('unsupported language returns 404', function () {
    $this->get('/language/fr')->assertNotFound();
});

test('shop header follows the chosen language', function () {
    $this->get('/')->assertSee('Tất cả sách');

    $this->withSession(['locale' => 'en'])
        ->get('/')
        ->assertSee('All books');
});
