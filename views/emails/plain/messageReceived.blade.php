@php
/**
 * flarum/messages' own email, with one change: a disappearing message is never put in it.
 *
 * @var \Flarum\Messages\Notification\MessageReceivedBlueprint $blueprint
 */
$xnameTimed = $blueprint->message->getRelationValue('xnameExpiry') !== null;
$xnameUrl = $url->to('forum')->route('messages.dialog', ['id' => $blueprint->message->dialog_id, 'near' => $blueprint->message->id]);
$xnameSender = $blueprint->message->user->display_name ?? $translator->trans('core.lib.username.deleted_text');
@endphp

<x-mail::plain.notification>
<x-slot:body>
@if ($xnameTimed)
{!! $translator->trans('ernestdefoe-xname.email.plain_body', ['{user_display_name}' => $xnameSender, '{url}' => $xnameUrl]) !!}
@else
{!! $translator->trans('flarum-messages.email.message_received.plain.body', ['{user_display_name}' => $xnameSender, '{url}' => $xnameUrl, '{content}' => $blueprint->message->content]) !!}
@endif
</x-slot:body>
</x-mail::plain.notification>
