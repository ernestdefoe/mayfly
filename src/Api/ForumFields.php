<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Api;

use ErnestDefoe\Xname\Timer;
use Flarum\Api\Schema;

/** The timers members may choose, for the timer dialog. */
class ForumFields
{
    public function __construct(
        protected Timer $timer
    ) {
    }

    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('xnameEnabled')
                ->get(fn () => $this->timer->enabled()),
            Schema\Arr::make('xnameOptions')
                ->get(fn () => $this->timer->options()),
            Schema\Boolean::make('xnameReadMode')
                ->get(fn () => $this->timer->readModeAllowed()),
        ];
    }
}
