import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import type Model from 'flarum/common/Model';
import TimerModal from './TimerModal';
import { durationLabel, READ } from '../timer';

export interface BannerAttrs extends ComponentAttrs {
  dialog: Model;
}

/** "Messages disappear 1 day after they're read", at the top of a conversation with a timer. */
export default class Banner extends Component<BannerAttrs> {
  view() {
    const dialog = this.attrs.dialog;
    const seconds = dialog.attribute<number | null>('xnameSeconds');

    if (!seconds) return null;

    const mode = dialog.attribute<string>('xnameMode') === READ ? 'read' : 'sent';

    return (
      <div className="Xname-banner" role="status">
        <Icon name="fas fa-hourglass-half" className="Xname-banner-icon" />
        <div className="Xname-banner-text">
          <span>{app.translator.trans(`ernestdefoe-xname.forum.banner.${mode}`, { duration: durationLabel(seconds) })}</span>
          {dialog.attribute<boolean>('xnameForced') ? (
            <span className="Xname-banner-note">{app.translator.trans('ernestdefoe-xname.forum.banner.forced')}</span>
          ) : null}
        </div>
        {dialog.attribute<boolean>('xnameCanSet') ? (
          <Button className="Button Button--link Xname-banner-change" onclick={() => app.modal.show(TimerModal, { dialog })}>
            {app.translator.trans('ernestdefoe-xname.forum.banner.change_button')}
          </Button>
        ) : null}
      </div>
    );
  }
}
