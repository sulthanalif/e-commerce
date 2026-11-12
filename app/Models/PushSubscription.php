<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use NotificationChannels\WebPush\PushSubscription as BasePushSubscription;

class PushSubscription extends BasePushSubscription
{
    use HasUlids;

    protected $keyType = 'string';
    public $incrementing = false;
}
