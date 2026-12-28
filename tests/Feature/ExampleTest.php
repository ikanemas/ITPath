<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('the homepage uses HTTPS links and assets behind a TLS proxy', function (): void {
    $this->withHeader('X-Forwarded-Proto', 'https')
        ->get('http://itpath.example/')
        ->assertOk()
        ->assertSee('href="https://itpath.example/login"', false)
        ->assertSee('src="https://itpath.example/earth-natural.png"', false)
        ->assertDontSee('http://itpath.example/', false);
});
