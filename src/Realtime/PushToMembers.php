<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Realtime;

use ErnestDefoe\Xname\Event\CountdownsStarted;
use ErnestDefoe\Xname\Event\MessagesExpired;
use ErnestDefoe\Xname\Event\TimerChanged;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\Queue;

/**
 * With flarum/realtime, open conversations hear about it at once: a message gone (it fades out), a
 * countdown started (the sender's clock starts ticking) and a timer changed. Registered only while
 * flarum/realtime is enabled; otherwise the forum checks while a conversation with a timer is open.
 * The push itself is queued, never sent while a page is served.
 */
class PushToMembers
{
    public function __construct(
        protected Queue $queue
    ) {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(MessagesExpired::class, $this->expired(...));
        $events->listen(CountdownsStarted::class, $this->started(...));
        $events->listen(TimerChanged::class, $this->changed(...));
    }

    public function expired(MessagesExpired $event): void
    {
        $this->queue->push(new PushJob('xnameRemoved', array_map(fn (array $ids) => ['ids' => array_map('strval', $ids)], $event->byDialog)));
    }

    public function started(CountdownsStarted $event): void
    {
        $this->queue->push(new PushJob('xnameExpiry', array_map(fn (array $expiries) => ['expiries' => $expiries], $event->expiries)));
    }

    public function changed(TimerChanged $event): void
    {
        $this->queue->push(new PushJob('xnameTimer', [$event->dialog->id => ['eventId' => (string) $event->event->id]]));
    }
}
