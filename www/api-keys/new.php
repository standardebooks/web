<?
/**
 * GET		/users/:user-identifier/api-keys/new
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
	$exception = Http::$Request->Session->Get('api-key/create/exception', Exceptions\AppException::class);
	$notes = Http::$Request->Session->Get('api-key/create/notes');

	if($exception !== null){
		http_response_code(Enums\HttpCode::UnprocessableContent->value);
		unset($_SESSION['api-key/create/exception'], $_SESSION['api-key/create/notes']);
	}
}
catch(Exceptions\UserNotFoundException){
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
	title: 'Add API key - ' . $user->DisplayName,
	canonicalUrl: $user->Url . '/api-keys/new',
	css: ['/css/user.css']
) ?>
<main>
	<section class="narrow">
		<nav class="breadcrumbs" aria-label="Breadcrumbs">
			<a href="/users">Users</a> → <a href="<?= $user->Url ?>"><?= Formatter::EscapeHtml($user->DisplayName) ?></a> →
		</nav>
		<h1>Add API key</h1>

		<?= Template::Error(exception: $exception) ?>

		<form method="<?= Enums\HttpMethod::Post->value ?>" action="<?= $user->Url ?>/api-keys" autocomplete="off">
			<label>
				<span>Notes</span>
				<input type="text" name="api-key-notes" maxlength="<?= ApiKey::NOTES_MAX_LENGTH ?>" value="<?= Formatter::EscapeHtml($notes) ?>" />
			</label>
			<div class="footer">
				<button>Create</button>
			</div>
		</form>
	</section>
</main>
<?= Template::Footer() ?>
