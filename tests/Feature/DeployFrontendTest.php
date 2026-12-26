<?php

use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::fake(fn () => ($this->hookResponse ?? fn () => Http::response())());

    $this->projects = collect(['One', 'Two', 'Three'])->map(fn (string $title) => Project::create(['title' => $title]));
    $this->profile = Profile::create(['title' => 'Nick', 'bio' => 'Bio', 'links' => []]);
    app()->forgetInstance(DeferredCallbackCollection::class);

    $this->actingAs(User::factory()->create(['email' => 'nickdenys@gmail.com']));
});

function assertDeployments(int $count): void
{
    app(DeferredCallbackCollection::class)->invoke();

    Http::assertSentCount($count);
}

it('deploys the frontend once when content changes', function (Closure $change) {
    $change->call($this);

    assertDeployments(1);
    Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->url() === 'https://cloud.test/deploy-hook');
})->with([
    'project created' => fn () => Project::create(['title' => 'Four']),
    'project edited' => fn () => $this->projects[0]->update(['url' => 'https://example.com']),
    'project deleted' => fn () => $this->projects[0]->delete(),
    'profile edited' => fn () => $this->profile->update(['bio' => 'New bio']),
    'projects reordered' => fn () => Livewire::test(ListProjects::class)
        ->call('reorderTable', $this->projects->reverse()->pluck('id')->map(strval(...))->all()),
    'projects bulk deleted' => fn () => Livewire::test(ListProjects::class)
        ->selectTableRecords($this->projects->pluck('id')->all())
        ->callAction([['name' => DeleteBulkAction::getDefaultName(), 'context' => ['table' => true, 'bulk' => true]]]),
]);

it('does not deploy when a save changes nothing', function () {
    $this->projects[0]->update(['title' => 'One']);

    assertDeployments(0);
});

it('does not deploy without a deploy hook', function (?string $url) {
    config(['services.frontend.deploy_hook_url' => $url]);

    $this->projects[0]->update(['title' => 'Changed']);

    expect(app(DeferredCallbackCollection::class))->toHaveCount(0);
})->with([null, '']);

it('deploys after the response, even when the request fails after the change', function () {
    Route::post('/change-and-fail', function () {
        $this->projects[0]->update(['title' => 'Changed']);
        Http::assertNothingSent();

        abort(500);
    });

    $this->post('/change-and-fail')->assertStatus(500);

    Http::assertSentCount(1);
});

it('logs a failed deployment without the secret url', function (Closure $hookResponse, string $failure) {
    $this->hookResponse = $hookResponse;
    $logs = collect();
    Event::listen(MessageLogged::class, fn (MessageLogged $log) => $logs->push([$log->message, $log->context]));

    $this->projects[0]->update(['title' => 'Changed']);

    app(DeferredCallbackCollection::class)->invoke();

    expect($logs->all())->toBe([["Frontend deploy hook failed: {$failure}", []]]);
})->with([
    'connection error' => [fn () => throw new ConnectionException('Timed out for https://cloud.test/deploy-hook'), ConnectionException::class],
    'error response' => [fn () => Http::response('No hook at https://cloud.test/deploy-hook', 404), 'status 404'],
    'redirect' => [fn () => Http::response(status: 302, headers: ['Location' => 'https://cloud.test/login']), 'status 302'],
]);
