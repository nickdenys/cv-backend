<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the api allows 60 requests per minute from one address', function () {
    foreach (range(1, 60) as $request) {
        $this->getJson('/api/v1/projects')->assertOk();
    }

    $this->getJson('/api/v1/projects')->assertTooManyRequests();

    $this->travel(61)->seconds();
    $this->getJson('/api/v1/projects')->assertOk();
});
