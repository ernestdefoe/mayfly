<?php

declare(strict_types=1);

namespace ErnestDefoe\Xname\Console;

use ErnestDefoe\Xname\Purge;
use Illuminate\Console\Command;

/** Every minute: deletes the messages whose time has run out. */
class PurgeCommand extends Command
{
    protected $signature = 'xname:purge';

    protected $description = 'Delete disappearing messages whose time has run out.';

    public function handle(Purge $purge): int
    {
        $this->info($purge->run().' expired messages deleted.');

        return self::SUCCESS;
    }
}
