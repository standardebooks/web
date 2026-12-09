<?
/**
 * @var Payment $payment
 */
$user = $payment->User;
$subscription = $payment->Subscription;
?><!DOCTYPE html>
<html>
<head>
	<title>New Stripe purchase</title>
	<style>
		table td{
			padding: .5em;
		}

		table td:first-child{
			text-align: right;
		}

		td.currency{
			font-variant-numeric: tabular-nums;
		}
	</style>
</head>
<body>
	<table>
		<tbody>
			<tr>
				<td>Purchaser:</td>
				<td><? if($user === null){ ?>Anonymous<? }else{ ?><a href="<?= SITE_URL ?><?= $user->Url ?>"><?= Formatter::EscapeHtml($user->DisplayName) ?></a> (#<?= $user->UserId ?>)<? } ?></td>
			</tr>
			<tr>
				<td>Amount paid:</td>
				<td class="currency"><?= Formatter::EscapeHtml(Formatter::FormatCurrency($payment->Amount)) ?></td>
			</tr>
			<? if($subscription !== null){ ?>
				<tr>
					<td>Billing cycle:</td>
					<td><?= ucfirst($subscription->CycleType->value) ?></td>
				</tr>
				<? if($subscription->ProcessorUrl !== null){ ?>
					<tr>
						<td>Subscription ID:</td>
						<td><a href="<?= Formatter::EscapeHtml($subscription->ProcessorUrl) ?>"><?= Formatter::EscapeHtml($subscription->ProcessorSubscriptionId) ?></a></td>
					</tr>
				<? } ?>
			<? } ?>
			<tr>
				<td>Transaction ID:</td>
				<td><a href="<?= Formatter::EscapeHtml($payment->ProcessorUrl) ?>"><?= Formatter::EscapeHtml($payment->TransactionId) ?></a></td>
			</tr>
		</tbody>
	</table>
</body>
</html>
