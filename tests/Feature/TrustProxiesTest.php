<?php

// Behind Cloudflare Tunnel the app itself only sees http, so links must follow the forwarded https header.
test('links use https when the proxy says the visitor came by https', function () {
    $this->get('/', ['X-Forwarded-Proto' => 'https'])
        ->assertOk()
        ->assertSee(str_replace('http://', 'https://', config('app.url')).'/login', false);
});

test('a forwarded host header is ignored', function () {
    $this->get('/', ['X-Forwarded-Host' => 'evil.example'])
        ->assertOk()
        ->assertDontSee('evil.example');
});
