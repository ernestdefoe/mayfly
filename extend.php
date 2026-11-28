<?php

declare(strict_types=1);

/*
 * Xname: disappearing messages for flarum/messages. A conversation has a timer (ephemeral_dialogs); each
 * message sent under it gets an expiry row as it is saved (ephemeral_message_expiry), so no message sent
 * before a timer was on ever disappears. "From reading" mode starts each recipient's countdown from their
 * read state (ephemeral_reads). An expired message is hidden at once by its visibility scope and deleted,
 * with its notifications and every copy other extensions keep, by the scheduled xname:purge.
 *
 * 🚨 String literals only below, never one of our class constants read at load time: it would autoload
 * during boot and fatal every request while a deploy swaps composer's autoload map.
 */

use ErnestDefoe\Xname\Access;
use ErnestDefoe\Xname\Api;
use ErnestDefoe\Xname\Console\PurgeCommand;
use ErnestDefoe\Xname\Copies;
use ErnestDefoe\Xname\Listener;
use ErnestDefoe\Xname\Model\DialogTimer;
use ErnestDefoe\Xname\Model\MessageExpiry;
use ErnestDefoe\Xname\Model\ReadExpiry;
use ErnestDefoe\Xname\Realtime\PushToMembers;
use ErnestDefoe\Xname\Search;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\ForumResource;
use Flarum\Extend;
use Flarum\Messages\Api\Resource\DialogMessageResource;
use Flarum\Messages\Api\Resource\DialogResource;
use Flarum\Messages\Dialog;
use Flarum\Messages\Dialog\Event\UserRead;
use Flarum\Messages\DialogMessage;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\User\Event\Deleted as UserDeleted;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/locale'),

    // Core's notification email, with a disappearing message's text left out.
    (new Extend\View())
        ->extendNamespace('flarum-messages', __DIR__.'/views'),

    (new Extend\Settings())
        ->default('ernestdefoe-xname.enabled', true)
        ->default('ernestdefoe-xname.default_seconds', 0)
        ->default('ernestdefoe-xname.default_mode', 'sent')
        ->default('ernestdefoe-xname.max_seconds', 2419200)
        ->default('ernestdefoe-xname.read_mode', true)
        ->default('ernestdefoe-xname.forced_seconds', 0)
        ->default('ernestdefoe-xname.forced_mode', 'sent'),

    (new Extend\Model(Dialog::class))
        ->hasOne('xnameTimer', DialogTimer::class, 'dialog_id'),

    (new Extend\Model(DialogMessage::class))
        ->hasOne('xnameExpiry', MessageExpiry::class, 'message_id')
        ->hasMany('xnameReads', ReadExpiry::class, 'message_id'),

    (new Extend\ModelVisibility(DialogMessage::class))
        ->scope(Access\HideExpiredMessages::class),

    (new Extend\ApiResource(DialogMessageResource::class))
        ->fields(Api\MessageFields::class)
        ->endpoint([Endpoint\Index::class, Endpoint\Show::class], Api\LoadMessageExpiry::class),

    (new Extend\ApiResource(DialogResource::class))
        ->fields(Api\DialogFields::class)
        ->endpoint([Endpoint\Index::class, Endpoint\Show::class, Endpoint\Update::class], Api\LoadDialogTimer::class),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(Api\ForumFields::class),

    new Extend\ApiResource(Api\ExpiryResource::class),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addSearcher(MessageExpiry::class, Search\ExpirySearcher::class)
        ->addFilter(Search\ExpirySearcher::class, Search\MessagesFilter::class),

    (new Extend\Event())
        // Model events, so the rows exist before core's Created event reaches anything else.
        ->listen('eloquent.created: '.Dialog::class, Listener\GiveNewDialogTheDefault::class)
        ->listen('eloquent.created: '.DialogMessage::class, Listener\StampNewMessage::class)
        ->listen(UserRead::class, Listener\StartReadCountdowns::class)
        ->listen(UserDeleted::class, Listener\SettleAfterUserDeleted::class),

    (new Extend\Console())
        ->command(PurgeCommand::class)
        ->schedule(PurgeCommand::class, function (ScheduledEvent $event): void {
            $event->everyMinute()->withoutOverlapping();
        }),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-realtime', fn () => [
            (new Extend\Event())->subscribe(PushToMembers::class),
        ])
        ->whenExtensionEnabled('ernestdefoe-rosetta', fn () => [
            (new Extend\Event())->listen('ErnestDefoe\Xname\Event\MessagesExpiring', Copies\DeleteRosettaTranslations::class),
        ])
        ->whenExtensionEnabled('ernestdefoe-ai-helper', fn () => [
            (new Extend\Event())->listen('ErnestDefoe\Xname\Event\MessagesExpiring', Copies\DeleteAiHelperTriage::class),
        ]),
];
