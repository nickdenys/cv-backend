<?php

use App\Filament\Resources\Profiles\Pages\EditProfile;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::fake();

    $this->actingAs(User::factory()->create(['email' => 'nickdenys@gmail.com']));
});

function saveProfileWithLink(string $url)
{
    $profile = Profile::create([
        'title' => 'Nick',
        'bio' => 'Bio',
        'links' => [['title' => 'Link', 'url' => $url]],
    ]);

    return Livewire::test(EditProfile::class, ['record' => $profile->id])->call('save');
}

it('accepts web and email links', function (string $url) {
    saveProfileWithLink($url)->assertHasNoErrors();
})->with(['https://example.com/me?a=b', 'http://example.com', 'mailto:me@example.com']);

it('rejects other links', function (string $url) {
    $errors = saveProfileWithLink($url)->errors()->all();

    expect($errors)->toBe(['Enter a link that starts with https://, http:// or mailto:.']);
})->with(['javascript:alert(1)', 'javascript://example.com/%0aalert(1)', 'ftp://example.com', 'mailto:', 'example.com']);
