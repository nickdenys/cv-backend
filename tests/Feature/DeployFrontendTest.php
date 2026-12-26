<?php

use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::fake();
    config(['services.frontend.deploy_hook_url' => 'https://cloud.test/deploy-hook']);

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

it('does not deploy without a deploy hook', function () {
    config(['services.frontend.deploy_hook_url' => null]);

    $this->projects[0]->update(['title' => 'Changed']);

    assertDeployments(0);
});
