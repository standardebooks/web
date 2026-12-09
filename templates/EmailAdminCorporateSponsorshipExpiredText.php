<?
/**
 * @var Subscription $subscription
 */
?>
Sponsor: [<?= Formatter::EscapeMarkdown($subscription->User->DisplayName) ?>](<?= SITE_URL ?><?= $subscription->User->Url ?>)

Amount: <?= Formatter::FormatCurrency($subscription->Amount) ?>

Billing cycle: <?= ucfirst($subscription->CycleType->value) ?>

<? if($subscription->ProcessorUrl !== null){ ?>
Subscription ID: [<?= Formatter::EscapeMarkdown($subscription->ProcessorSubscriptionId) ?>](<?= $subscription->ProcessorUrl ?>)
<? } ?>
