<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Event;

/**
 * Messages that are gone, by conversation.
 */
class MessagesExpired
{
    /**
     * @param array<int, int[]> $byDialog dialog id => message ids
     */
    public function __construct(
        public array $byDialog
    ) {
    }
}
