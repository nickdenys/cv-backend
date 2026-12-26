<?php

use App\Filament\Pages\AccountSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'nickdenys@gmail.com',
        'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
    ]);

    $this->actingAs($this->user);
});

test('the account settings page is served in the admin panel', function () {
    $this->get('/admin/profile')
        ->assertOk()
        ->assertSeeLivewire(AccountSettings::class);
});

test('the name and password can be changed', function () {
    Livewire::test(AccountSettings::class)
        ->fillForm([
            'name' => 'New Name',
            'password' => 'new-password',
            'passwordConfirmation' => 'new-password',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $user = $this->user->fresh();

    expect($user->name)->toBe('New Name')
        ->and(Hash::check('new-password', $user->password))->toBeTrue();
});

test('changing the password requires the current password', function () {
    Livewire::test(AccountSettings::class)
        ->fillForm([
            'password' => 'new-password',
            'passwordConfirmation' => 'new-password',
            'currentPassword' => 'wrong-password',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});

test('the email address that grants panel access cannot be changed', function () {
    Livewire::test(AccountSettings::class)
        ->set('data.name', 'New Name')
        ->set('data.email', 'other@example.com')
        ->set('data.currentPassword', 'password')
        ->call('save')
        ->assertHasNoFormErrors();

    $user = $this->user->fresh();

    expect($user->name)->toBe('New Name')
        ->and($user->email)->toBe('nickdenys@gmail.com');
});
