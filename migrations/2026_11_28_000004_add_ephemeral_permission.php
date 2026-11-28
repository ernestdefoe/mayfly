<?php

use Flarum\Database\Migration;
use Flarum\Group\Group;

return Migration::addPermissions([
    'ernestdefoe-xname.setTimer' => Group::MEMBER_ID,
]);
