<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Api;

use ErnestDefoe\Xname\Model\MessageExpiry;
use ErnestDefoe\Xname\Model\ReadExpiry;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Messages\DialogMessage;

/**
 * A disappearing message's timer, for the reader: `xnameEndsAt` is when their own copy goes (null while it
 * waits to be read), `xnameMaxAt` the safety cap. Read from relations the endpoints eager load.
 */
class MessageFields
{
    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Integer::make('xnameSeconds')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->seconds),
            Schema\Str::make('xnameMode')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->mode),
            Schema\DateTime::make('xnameEndsAt')
                ->nullable()
                ->get(function (DialogMessage $message, Context $context) {
                    $actor = $context->getActor();
                    /** @var \Illuminate\Database\Eloquent\Collection<int, ReadExpiry> $reads */
                    $reads = $message->getRelationValue('xnameReads');

                    return $this->expiry($message)?->endsFor($actor, $reads->firstWhere('user_id', $actor->id));
                }),
            Schema\DateTime::make('xnameMaxAt')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->max_at),
        ];
    }

    protected function expiry(DialogMessage $message): ?MessageExpiry
    {
        return $message->getRelationValue('xnameExpiry');
    }
}
