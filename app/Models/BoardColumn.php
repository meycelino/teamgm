<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BoardColumn extends Model
{
    use SoftDeletes;

    protected $fillable = ['board_id', 'name', 'color', 'order', 'wip_limit', 'auto_complete'];

    protected $casts = [
        'order' => 'integer',
        'wip_limit' => 'integer',
        'auto_complete' => 'boolean',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('order');
    }
}
