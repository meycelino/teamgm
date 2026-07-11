<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shortcut extends Model
{
    use SoftDeletes;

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
        'is_active',
        'is_favorite',
    ];

    protected $casts = [
        'order' => 'integer',
        'is_active' => 'boolean',
        'is_favorite' => 'boolean',
    ];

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
