<?php

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->secret = 'JBSWY3DPEHPK3PXP';
    $this->user = User::factory()->create([
        'email' => 'nickdenys@gmail.com',
        'app_authentication_secret' => $this->secret,
        'app_authentication_recovery_codes' => [Hash::make('recovery-code')],
    ]);
});

function submitPassword()
{
    return Livewire::test(Login::class)
        ->fillForm(['email' => 'nickdenys@gmail.com', 'password' => 'password'])
        ->call('authenticate');
}

test('the password alone does not log in', function () {
    submitPassword()->assertHasNoFormErrors();

    $this->assertGuest();
});

test('a wrong code does not log in', function () {
    $code = (new Google2FA)->getCurrentOtp('KRSXG5CTMVRXEZLU');

    submitPassword()
        ->set('data.multiFactor.app.code', $code)
        ->call('authenticate')
        ->assertHasErrors('data.multiFactor.app.code');

    $this->assertGuest();
});

test('the code from the app logs in', function () {
    submitPassword()
        ->set('data.multiFactor.app.code', (new Google2FA)->getCurrentOtp($this->secret))
        ->call('authenticate')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($this->user);
});

test('a recovery code logs in once', function () {
    $submitRecoveryCode = fn () => submitPassword()
        ->set('data.multiFactor.app.useRecoveryCode', true)
        ->set('data.multiFactor.app.recoveryCode', 'recovery-code')
        ->call('authenticate');

    $submitRecoveryCode()->assertHasNoErrors();
    $this->assertAuthenticatedAs($this->user);

    auth()->logout();

    $submitRecoveryCode();
    $this->assertGuest();
});

test('the admin is closed until two-factor login is set up', function () {
    $this->user->forceFill(['app_authentication_secret' => null])->save();

    $this->actingAs($this->user)
        ->get('/admin/projects')
        ->assertRedirect('/admin/multi-factor-authentication/set-up');
});
