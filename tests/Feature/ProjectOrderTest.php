<?php

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('puts a new project last', function () {
    Http::fake();

    $first = Project::create(['title' => 'First']);
    $second = Project::create(['title' => 'Second']);
    Project::setNewOrder([$second->id, $first->id]);
    $second->delete();

    Project::create(['title' => 'Third']);

    $this->getJson('/api/v1/projects')
        ->assertJsonPath('data.*.title', ['First', 'Third'])
        ->assertJsonPath('data.*.order', [2, 3]);
});
