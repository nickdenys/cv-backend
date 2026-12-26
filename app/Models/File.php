<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class File extends Model
{
    use Prunable, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id','disk','bucket','object_key','filename','extension', 'uploaded_at'
    ];
    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $file) {
            if (blank($file->id)) {
                $file->id = (string) Str::uuid();
            }
        });
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'project_image_id');
    }

    /**
     * The live site loads images straight from storage until its next
     * deployment, so an unused image stays available for a day.
     */
    public function prunable(): Builder
    {
        return static::where('deleted_at', '<=', now()->subDay())->whereDoesntHave('projects');
    }

    protected function pruning(): void
    {
        Storage::disk($this->disk)->delete($this->object_key);
    }

    public function getUrl(): string
    {
        return Storage::disk($this->disk)->url($this->object_key);
    }
}
