<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Model;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Ana set messages to disappear after 1 day" (`ephemeral_events`).
 *
 * @property int $id
 * @property int $dialog_id
 * @property int|null $user_id
 * @property int $seconds
 * @property string $mode
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class TimerEvent extends AbstractModel
{
    protected $table = 'ephemeral_events';

    public $timestamps = false;

    protected $fillable = ['dialog_id', 'user_id', 'seconds', 'mode', 'created_at'];

    protected $casts = [
        'dialog_id' => 'integer',
        'user_id' => 'integer',
        'seconds' => 'integer',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
