<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Shortcut extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'workspace_id',
        'project_id',
        'user_id',
        'name',
        'description',
        'url',
        'icon',
        'color',
        'category',
        'type',
        'target',
        'scope',
        'order',
        'sort_order',
        'is_active',
        'show_on_dashboard',
        'is_favorite',
    ];

    protected $casts = [
        'order' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'show_on_dashboard' => 'boolean',
        'is_favorite' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
