<?
/**
 * @var array<ApiKey> $apiKeys
 * @var ?bool $showDetails
 */
$showDetails ??= false;
?>
<table class="data-table api-keys">
	<thead>
		<tr>
			<? if($showDetails){ ?>
				<th class="user" scope="col">User</th>
			<? } ?>
			<th class="key" scope="col">API key</th>
			<th class="created" scope="col">Created</th>
			<th class="enabled" scope="col">Enabled?</th>
			<? if($showDetails){ ?>
				<th class="notes" scope="col">Notes</th>
			<? } ?>
			<th scope="col">Actions</th>
		</tr>
	</thead>
	<tbody>
		<? foreach($apiKeys as $apiKey){ ?>
			<tr>
				<? if($showDetails){ ?>
					<td class="user">
						<a href="<?= $apiKey->User->Url ?>"><?= Formatter::EscapeHtml($apiKey->User->DisplayName) ?></a>
					</td>
				<? } ?>
				<td class="key"><?= Formatter::EscapeHtml($apiKey->ApiKey) ?></td>
				<td class="created"><time datetime="<?= $apiKey->CreatedAt->format(Enums\DateTimeFormat::Html->value) ?>"><?= $apiKey->CreatedAt->format(Enums\DateTimeFormat::ShortDate->value) ?></time></td>
				<td class="enabled"><? if($apiKey->IsEnabled){ ?>☑<? }else{ ?>☐<? } ?></td>
				<? if($showDetails){ ?>
					<td class="notes"><?= Formatter::EscapeHtml($apiKey->Notes) ?></td>
				<? } ?>
				<td>
					<a href="/users/<?= $apiKey->UserId ?>/api-keys/<?= rawurlencode($apiKey->ApiKey) ?>/edit<? if($showDetails){ ?>?redirect=/api-keys<? } ?>">Edit</a>
				</td>
			</tr>
		<? } ?>
	</tbody>
</table>
