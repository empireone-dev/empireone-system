<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo 'subs=' . NotificationChannels\WebPush\PushSubscription::count() . PHP_EOL;
foreach (NotificationChannels\WebPush\PushSubscription::latest('id')->limit(8)->get() as $s) {
    echo $s->id . ' user' . $s->subscribable_id . ' ' . substr($s->endpoint, 0, 50) . ' ' . $s->created_at . PHP_EOL;
}
echo 'queue=' . config('queue.default')
    . ' subject=' . (config('webpush.vapid.subject') ? 'set' : 'MISSING')
    . ' pub=' . (config('webpush.vapid.public_key') ? 'set' : 'MISSING')
    . ' priv=' . (config('webpush.vapid.private_key') ? 'set' : 'MISSING')
    . ' env=' . config('app.env') . ' url=' . config('app.url') . PHP_EOL;

foreach (glob(__DIR__ . '/storage/logs/*.log') as $f) {
    foreach (array_slice(preg_grep('/Web push/', file($f)), -10) as $l) {
        echo substr($l, 0, 350);
    }
}
