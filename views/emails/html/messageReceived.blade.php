@php
/**
 * flarum/messages' own email, with one change: a disappearing message is never put in it. Once an email
 * has left the forum it can't be pulled back, so the email only says there is a message to read.
 *
 * @var \Flarum\Messages\Notification\MessageReceivedBlueprint $blueprint
 */
$xnameTimed = $blueprint->message->getRelationValue('xnameExpiry') !== null;
$xnameUrl = $url->to('forum')->route('messages.dialog', ['id' => $blueprint->message->dialog_id, 'near' => $blueprint->message->id]);
$xnameSender = $blueprint->message->user->display_name ?? $translator->trans('core.lib.username.deleted_text');
@endphp

<x-mail::html.notification>
    <x-slot:body>
        @if ($xnameTimed)
            {!! $formatter->convert($translator->trans('ernestdefoe-xname.email.html_body', ['{user_display_name}' => $xnameSender, '{url}' => $xnameUrl])) !!}
        @else
            {!! $formatter->convert($translator->trans('flarum-messages.email.message_received.html.body', ['{user_display_name}' => $xnameSender, '{url}' => $xnameUrl])) !!}
        @endif
    </x-slot:body>

    <x-slot:preview>
        @unless ($xnameTimed)
            {!! $blueprint->message->formatContent() !!}
        @endunless
    </x-slot:preview>
</x-mail::html.notification>
