<?
/**
 * @var Payment $payment
 */
$user = $payment->User;
$subscription = $payment->Subscription;
?>
Purchaser: <? if($user === null){ ?>Anonymous<? }else{ ?>[<?= Formatter::EscapeMarkdown($user->DisplayName) ?>](<?= SITE_URL ?><?= $user->Url ?>) (#<?= $user->UserId ?>)<? } ?>

Amount paid: <?= Formatter::FormatCurrency($payment->Amount) ?>

<? if($subscription !== null){ ?>
Billing cycle: <?= ucfirst($subscription->CycleType->value) ?>

<? if($subscription->ProcessorUrl !== null){ ?>
Subscription ID: [<?= Formatter::EscapeMarkdown($subscription->ProcessorSubscriptionId) ?>](<?= $subscription->ProcessorUrl ?>)

<? } ?>
<? } ?>
Transaction ID: [<?= Formatter::EscapeMarkdown($payment->TransactionId) ?>](<?= $payment->ProcessorUrl ?>)
