<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Api;

use ErnestDefoe\Xname\Model\DialogTimer;
use ErnestDefoe\Xname\Model\TimerEvent;
use ErnestDefoe\Xname\Timer;
use Flarum\Api\Context;
use Flarum\Api\Endpoint\Show;
use Flarum\Api\Endpoint\Update;
use Flarum\Messages\Api\Resource\DialogResource;
use Flarum\Api\Schema;
use Flarum\Messages\Dialog;

/**
 * A conversation's timer, whether the reader may change it, and (on the conversation itself) the
 * "Ana set messages to disappear after 1 day" notes. Only where conversations are what was asked for:
 * a conversation included with each of its messages would look the timer up every time.
 */
class DialogFields
{
    public function __construct(
        protected Timer $timer,
        protected SetTimer $setTimer
    ) {
    }

    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        $primary = fn (Dialog $dialog, Context $context): bool => $context->collection instanceof DialogResource;

        return [
            Schema\Integer::make('xnameSeconds')
                ->nullable()
                ->visible($primary)
                ->get(fn (Dialog $dialog) => $this->current($dialog)[0] ?? null),
            Schema\Str::make('xnameMode')
                ->nullable()
                ->visible($primary)
                ->get(fn (Dialog $dialog) => $this->current($dialog)[1] ?? null),
            Schema\Boolean::make('xnameForced')
                ->visible($primary)
                ->get(fn () => $this->timer->enabled() && $this->timer->forced() !== null),
            Schema\Boolean::make('xnameCanSet')
                ->visible($primary)
                ->get(fn (Dialog $dialog, Context $context) => $this->setTimer->allowed($context->getActor())),
            Schema\Arr::make('xnameEvents')
                ->visible(fn (Dialog $dialog, Context $context) => $context->endpoint instanceof Show || $context->endpoint instanceof Update)
                ->get(fn (Dialog $dialog) => $this->events($dialog)),
            Schema\Arr::make('xnameTimer')
                ->writableOnUpdate()
                ->hidden()
                ->set(fn (Dialog $dialog, mixed $value, Context $context) => ($this->setTimer)($dialog, $value, $context->getActor())),
        ];
    }

    /** @return array{0: int, 1: string}|null */
    protected function current(Dialog $dialog): ?array
    {
        /** @var DialogTimer|null $row */
        $row = $dialog->getRelationValue('xnameTimer');

        return $this->timer->forDialog($row);
    }

    /** @return array<int, array<string, mixed>> */
    protected function events(Dialog $dialog): array
    {
        return TimerEvent::query()
            ->where('dialog_id', $dialog->id)
            ->with('user')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->map(fn (TimerEvent $event) => [
                'id' => (string) $event->id,
                'userId' => $event->user_id ? (string) $event->user_id : null,
                'name' => $event->user?->display_name,
                'seconds' => $event->seconds,
                'mode' => $event->mode,
                'at' => $event->created_at->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
