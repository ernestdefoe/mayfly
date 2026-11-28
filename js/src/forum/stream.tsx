import { extendLazy, overrideLazy } from './lazy';
import classList from 'flarum/common/utils/classList';
import type Model from 'flarum/common/Model';
import type Mithril from 'mithril';
import type ItemList from 'flarum/common/utils/ItemList';
import Chip from './components/Chip';
import Loop, { type StreamLike } from './Loop';
import { dialogEvents, eventRow, placeEvents, type TimerEvent } from './events';
import { gone, heights, leaving } from './leaving';

type Stream = StreamLike & {
  xnameLoop?: Loop;
  xnamePlaced?: { before: Map<string, TimerEvent[]>; after: TimerEvent[] };
  attrs: StreamLike['attrs'] & { dialog: Model & { messageRelationshipId(name: string): string | undefined }; state: { atNewestEnd(): boolean } };
};

const STREAM = 'ext:flarum/messages/forum/components/MessageStream';
const MESSAGE = 'ext:flarum/messages/forum/components/Message';

/**
 * Core's conversation view, with each disappearing message's clock, the fade-out, and the "Ana set
 * messages to disappear" notes in the stream where they happened.
 */
export default function applyStream() {
  extendLazy(STREAM, 'oncreate', function (this: Stream) {
    this.xnameLoop = new Loop(this);
    this.xnameLoop.start();
  });

  extendLazy(STREAM, 'onupdate', function (this: Stream) {
    this.xnameLoop?.nudge();
  });

  extendLazy(STREAM, 'onremove', function (this: Stream) {
    this.xnameLoop?.stop();
  });

  overrideLazy(STREAM, 'content', function (this: Stream, original: () => Mithril.Children[]) {
    const messages = this.attrs.state
      .getAllItems()
      .filter((message) => !gone.has(message.id()!))
      .sort((a, b) => (a.attribute<number>('number') ?? 0) - (b.attribute<number>('number') ?? 0));
    const first = this.attrs.dialog.messageRelationshipId('firstMessage');

    this.xnamePlaced = placeEvents(dialogEvents(this.attrs.dialog), messages, !first || messages[0]?.id() === first, this.attrs.state.atNewestEnd());

    const items = original();

    if (this.xnamePlaced.after.length) {
      const reply = items.findIndex((item) => (item as Mithril.Vnode)?.key === 'reply');
      const notes = (
        <div className="MessageStream-item Xname-events" key="xname-events">
          {this.xnamePlaced.after.map(eventRow)}
        </div>
      );

      items.splice(reply === -1 ? items.length : reply, 0, notes);
    }

    return items;
  });

  overrideLazy(STREAM, 'messageItem', function (this: Stream, original: (message: Model) => Mithril.Vnode<any, any>, message: Model) {
    const id = message.id()!;

    // A message that has gone keeps no place in the stream; holes are allowed in Mithril's keyed lists.
    if (gone.has(id)) return null;

    const vnode = original(message);
    const notes = this.xnamePlaced?.before.get(id);

    if (leaving.has(id)) {
      vnode.attrs.className = classList(vnode.attrs.className, 'Xname-leaving');
      vnode.attrs.style = `--xname-height: ${heights.get(id) || 0}px`;
    }

    if (notes && Array.isArray(vnode.children)) vnode.children.unshift(...notes.map(eventRow));

    return vnode;
  });

  extendLazy(MESSAGE, 'headerItems', function (this: { attrs: { message: Model } }, items: ItemList<Mithril.Children>) {
    items.add('xname', <Chip message={this.attrs.message} />, -10);
  });
}
