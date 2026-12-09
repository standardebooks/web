<?
/**
 * @var Subscription $subscription
 */
?><!DOCTYPE html>
<html>
<head>
	<title>Corporate sponsorship expired</title>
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
				<td>Sponsor:</td>
				<td><a href="<?= SITE_URL ?><?= $subscription->User->Url ?>"><?= Formatter::EscapeHtml($subscription->User->DisplayName) ?></a> (#<?= $subscription->User->UserId ?>)</td>
			</tr>
			<tr>
				<td>Amount:</td>
				<td class="currency"><?= Formatter::EscapeHtml(Formatter::FormatCurrency($subscription->Amount)) ?></td>
			</tr>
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
		</tbody>
	</table>
</body>
</html>
