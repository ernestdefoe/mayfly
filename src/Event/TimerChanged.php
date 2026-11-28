<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Event;

use ErnestDefoe\Xname\Model\TimerEvent;
use Flarum\Messages\Dialog;

class TimerChanged
{
    public function __construct(
        public Dialog $dialog,
        public TimerEvent $event
    ) {
    }
}
