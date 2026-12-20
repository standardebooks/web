<?
/**
 * GET		/users/:user-identifier/api-keys/:key/edit
 */

use function Safe\session_start;

try{
	session_start();

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->CanEditUsers){
		throw new Exceptions\PermissionsInvalidException();
	}

	$identifier = Http::$Request->QueryString->Get('user-identifier');
	$user = User::GetByIdentifier($identifier);
	$apiKey = ApiKey::Get($user->UserId, Http::$Request->QueryString->Get('api-key'));
	$apiKeyUrl = $user->Url . '/api-keys/' . rawurlencode($apiKey->ApiKey);
	$returnToIndex = Http::$Request->UriQueryString->Get('redirect') === '/api-keys';

	$sessionKey = 'api-key/edit/' . $apiKey->ApiKey;
	$exception = Http::$Request->Session->Get($sessionKey . '/exception', Exceptions\AppException::class);
	$apiKey = Http::$Request->Session->Get($sessionKey . '/api-key', ApiKey::class) ?? $apiKey;

	if($exception !== null){
		http_response_code(Enums\HttpCode::UnprocessableContent->value);
		unset($_SESSION[$sessionKey . '/exception'], $_SESSION[$sessionKey . '/api-key']);
	}
}
catch(Exceptions\UserNotFoundException | Exceptions\ApiKeyNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\AmbiguousUserException){
	Template::RedirectToDisambiguation($identifier);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
?>
<?= Template::Header(
	title: 'Edit API key - ' . $user->DisplayName,
	canonicalUrl: $apiKeyUrl . '/edit',
	css: ['/css/user.css']
) ?>
<main>
	<section class="narrow">
		<nav class="breadcrumbs" aria-label="Breadcrumbs">
			<a href="/users">Users</a> → <a href="<?= $user->Url ?>"><?= Formatter::EscapeHtml($user->DisplayName) ?></a> →
		</nav>
		<h1>Edit API key</h1>

		<?= Template::Error(exception: $exception) ?>

		<form method="<?= Enums\HttpMethod::Post->value ?>" action="<?= $apiKeyUrl ?>" autocomplete="off">
			<input type="hidden" name="_method" value="<?= Enums\HttpMethod::Patch->value ?>" />
			<? if($returnToIndex){ ?>
				<input type="hidden" name="redirect" value="/api-keys" />
			<? } ?>
			<label>
				<span>Notes</span>
				<input type="text" name="api-key-notes" maxlength="<?= ApiKey::NOTES_MAX_LENGTH ?>" value="<?= Formatter::EscapeHtml($apiKey->Notes) ?>" />
			</label>
			<label>
				<input type="hidden" name="api-key-is-enabled" value="false" />
				<input type="checkbox" name="api-key-is-enabled" value="true"<? if($apiKey->IsEnabled){ ?> checked="checked"<? } ?> />
				Enabled
			</label>
			<div class="footer">
				<button>Save</button>
			</div>
		</form>
	</section>
</main>
<?= Template::Footer() ?>
