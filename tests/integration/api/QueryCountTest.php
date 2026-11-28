<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * flarum/testing fails any request that repeats a query shape more than five times; with twenty
 * disappearing messages, an N+1 in the timer fields would show here.
 */
class QueryCountTest extends MayflyTestCase
{
    #[Test]
    public function twenty_timed_messages_list_without_a_query_each(): void
    {
        $this->setTimer(2, 2, 3600, 'read');

        $last = 0;
        for ($i = 0; $i < 20; $i++) {
            $last = $this->sendMessage($i % 2 ? 3 : 2, 2, "Message $i");
        }

        $this->read(4, 2, $last);
        $this->read(3, 2, $last);

        $this->assertCount(20, $this->visible(4, 2));
        $this->assertCount(20, $this->visible(2, 2));

        [$status] = $this->call('GET', '/api/dialogs', 3);
        $this->assertSame(200, $status);

        [$status, $body] = $this->call('GET', '/api/mayfly-expiries', 2, null, ['filter' => ['messages' => implode(',', range($last - 19, $last))]]);
        $this->assertSame(200, $status);
        $this->assertCount(20, $body['data']);
    }
}
