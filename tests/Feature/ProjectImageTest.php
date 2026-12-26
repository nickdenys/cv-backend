<?php

use App\Models\File;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::fake();
    Storage::fake('local');
});

function storeImage(string $key): File
{
    Storage::disk('local')->put($key, 'image');

    return File::create(['disk' => 'local', 'object_key' => $key, 'filename' => basename($key)]);
}

it('deletes an unused image a day later, on the next project change', function (Closure $change) {
    $project = Project::create(['title' => 'One', 'project_image_id' => storeImage('old.png')->id]);
    $other = Project::create(['title' => 'Two', 'project_image_id' => storeImage('other.png')->id]);

    $change($project);

    $this->travel(23)->hours();
    $other->update(['title' => 'Two, edited']);
    Storage::disk('local')->assertExists('old.png');

    $this->travel(2)->hours();
    $other->update(['title' => 'Two, edited again']);
    Storage::disk('local')->assertMissing('old.png');
    Storage::disk('local')->assertExists('other.png');
    expect(File::withTrashed()->where('object_key', 'old.png')->exists())->toBeFalse();
})->with([
    'project deleted' => fn (Project $project) => $project->delete(),
    'image replaced' => fn (Project $project) => $project->update(['project_image_id' => storeImage('new.png')->id]),
    'image removed' => fn (Project $project) => $project->update(['project_image_id' => null]),
]);

it('keeps an image that another project still uses', function () {
    $image = storeImage('shared.png');
    $project = Project::create(['title' => 'One', 'project_image_id' => $image->id]);
    $other = Project::create(['title' => 'Two', 'project_image_id' => $image->id]);

    $project->delete();
    $this->travel(2)->days();
    $other->update(['title' => 'Two, edited']);

    Storage::disk('local')->assertExists('shared.png');
    expect($other->fresh()->image)->not->toBeNull();
});
