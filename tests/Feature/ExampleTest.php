<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the public storefront returns a successful response', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Packages are being prepared');
});
