<?
/**
 * GET		/api-keys
 */

try{
	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->CanEditUsers){
		throw new Exceptions\PermissionsInvalidException();
	}

	$apiKeys = ApiKey::GetAll();
	$isApiKeySaved = Http::$Request->Session->Get('api-key/edit/is-saved', 'bool') ?? false;
	unset($_SESSION['api-key/edit/is-saved']);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
?>
<?= Template::Header(title: 'API Keys', canonicalUrl: '/api-keys', css: ['/css/user.css']) ?>
<main>
	<section class="narrow">
		<h1>API Keys</h1>

		<? if($isApiKeySaved){ ?>
			<p class="message success">API key saved!</p>
		<? } ?>

		<? if(sizeof($apiKeys) === 0){ ?>
			<p class="empty-notice">None.</p>
		<? }else{ ?>
			<?= Template::ApiKeysTable(apiKeys: $apiKeys, showDetails: true) ?>
		<? } ?>
	</section>
</main>
<?= Template::Footer() ?>
