import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import type Model from 'flarum/common/Model';
import { deadline, remaining } from '../time';
import { isTimed, timerAttrs } from '../timer';

export interface ChipAttrs extends ComponentAttrs {
  message: Model;
}

/** The ring's circumference: r = 8. */
const RING = 2 * Math.PI * 8;

/**
 * The small clock on a disappearing message: "starts when read" while it waits, the time left (rounded
 * to days, hours or minutes), then a ring and "0:42" ticking down in the last minute.
 */
export default class Chip extends Component<ChipAttrs> {
  view() {
    const message = this.attrs.message;

    if (!isTimed(message)) return null;

    const end = deadline(timerAttrs(message));

    if (end === null) {
      return (
        <span className="Xname-chip Xname-chip--waiting">
          <Icon name="fas fa-hourglass-start" />
          <span className="Xname-chip-text">{app.translator.trans('ernestdefoe-xname.forum.chip.starts_when_read')}</span>
        </span>
      );
    }

    const left = remaining(end - Date.now());

    if (left.unit !== 'seconds') {
      const short = app.translator.trans(`ernestdefoe-xname.forum.chip.${left.unit}`, { count: left.count });

      return (
        <span className="Xname-chip" title={app.translator.trans('ernestdefoe-xname.forum.chip.label', { time: short }, true)}>
          <Icon name="fas fa-hourglass-half" />
          <span className="Xname-chip-text">{short}</span>
        </span>
      );
    }

    return (
      <span
        className="Xname-chip Xname-chip--final"
        role="timer"
        aria-label={app.translator.trans('ernestdefoe-xname.forum.chip.label', { time: left.clock }, true)}
      >
        <svg className="Xname-ring" viewBox="0 0 20 20" aria-hidden="true">
          <circle className="Xname-ring-track" cx="10" cy="10" r="8" />
          <circle
            className="Xname-ring-fill"
            cx="10"
            cy="10"
            r="8"
            stroke-dasharray={RING.toFixed(2)}
            stroke-dashoffset={(RING * (1 - left.count / 60)).toFixed(2)}
          />
        </svg>
        <span className="Xname-chip-text">{left.clock}</span>
      </span>
    );
  }
}
