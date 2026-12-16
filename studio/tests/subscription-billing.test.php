<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../_private/_core/subscription_billing.php';

function checkBilling(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
$now = 1800000000;
$end = $now + 86400;
$data = [
    'id'=>'sub_fixture', 'object'=>'subscription', 'status'=>'active',
    'collection_method'=>'charge_automatically', 'latest_invoice'=>['object'=>'invoice','status'=>'paid'],
    'metadata'=>[], 'items'=>['object'=>'list','data'=>[[
        'object'=>'subscription_item','current_period_start'=>$now-86400,'current_period_end'=>$end,
        'quantity'=>1,'price'=>['id'=>'price_fixture','object'=>'price','currency'=>'usd','unit_amount'=>1000,
        'recurring'=>['interval'=>'month','interval_count'=>1,'usage_type'=>'licensed']]
    ]]]
];
$sub = \Stripe\Subscription::constructFrom($data);
checkBilling(rss_billing_period($sub) === [$now-86400,$end], 'item period');
checkBilling(rss_billing_period((object)['current_period_start'=>1,'current_period_end'=>2]) === [1,2], 'legacy period');
$active = rss_billing_controls($sub,$now);
checkBilling($active['action']==='pause','eligible');
$pause = rss_billing_change($sub,$active,'pause',$active['version']);
checkBilling($pause['pause_collection']===['behavior'=>'void'],'no accrued charges');
checkBilling(rss_billing_change($sub,$active,'cancel',$active['version'])===['cancel_at_period_end'=>true],'cancel');
$paused = \Stripe\Subscription::constructFrom(array_replace($data,$pause));
$undo = rss_billing_controls($paused,$now);
checkBilling($undo['action']==='undo','schedule');
$undoParams = rss_billing_change($paused,$undo,'undo',$undo['version']);
checkBilling($undoParams['pause_collection']==='' && !isset($undoParams['billing_cycle_anchor']),'no immediate charge');
$paused->items->data[0]->current_period_end = $end + 2592000;
checkBilling(rss_billing_period($paused)[1]===$end,'no access extension on voided renewal');
$resume = rss_billing_controls($paused,$end+1);
checkBilling($resume['action']==='resume','restart');
$restart = rss_billing_change($paused,$resume,'resume',$resume['version']);
checkBilling($restart['billing_cycle_anchor']==='now' && $restart['proration_behavior']==='none' && $restart['payment_behavior']==='error_if_incomplete','new paid period');
foreach ([['undo',$undo['version']],['resume',$undo['version']],['cancel',''],['other',$resume['version']]] as [$action,$version]) {
    try {
        rss_billing_change($paused,$resume,$action,$version);
        throw new RuntimeException('Unexpected action accepted');
    } catch (DomainException $expected) {}
}
foreach ([['status'=>'trialing'],['cancel_at_period_end'=>true],['status'=>'past_due'],['schedule'=>'sub_sched_example'],['pause_collection'=>['behavior'=>'keep_as_draft']],['latest_invoice'=>['status'=>'open']]] as $change) {
    $test = \Stripe\Subscription::constructFrom(array_replace($data,$change));
    checkBilling(!isset(rss_billing_controls($test,$now)['action']),'ineligible plan');
}
echo "Billing lifecycle checks passed.\n";
