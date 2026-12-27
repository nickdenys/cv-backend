<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Project extends Model implements Sortable
{
    use SortableTrait;

    public array $sortable = [
        'order_column_name' => 'order_column',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'title', 'description', 'url', 'project_image_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $project) {
            // Always ensure handle is a slug of the title on create/update
            if ($project->isDirty('title') || blank($project->handle)) {
                $project->handle = Str::slug((string) $project->title);
            }
        });

        static::updated(function (self $project) {
            if ($project->wasChanged('project_image_id')) {
                self::discardImage($project->getOriginal('project_image_id'));
            }
        });
        static::deleted(fn (self $project) => self::discardImage($project->project_image_id));

        // No scheduler runs in production, so images discarded earlier are deleted on the next change.
        static::saved(fn () => (new File)->pruneAll());
        static::deleted(fn () => (new File)->pruneAll());

        static::created(fn () => Frontend::deployAfterResponse());
        static::updated(fn () => Frontend::deployAfterResponse());
        static::deleted(fn () => Frontend::deployAfterResponse());
    }

    private static function discardImage(?string $id): void
    {
        File::whereKey($id)->whereDoesntHave('projects')->delete();
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(File::class, 'project_image_id');
    }
}
