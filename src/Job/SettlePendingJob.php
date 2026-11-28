<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Job;

use ErnestDefoe\Xname\Countdown;
use Flarum\Queue\AbstractJob;

class SettlePendingJob extends AbstractJob
{
    public function handle(Countdown $countdown): void
    {
        $countdown->settle();
    }
}
