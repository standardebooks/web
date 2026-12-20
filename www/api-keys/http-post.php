<?
/**
 * POST		/users/:user-identifier/api-keys
 */

use function Safe\session_start;

if(Http::$Request->QueryString->Get('api-key') !== null){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}

try{
	session_start();

	/** @var User $user The user for this request, passed in from the router. */
	$user = $resource ?? throw new Exceptions\UserNotFoundException();

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->CanEditUsers){
		throw new Exceptions\PermissionsInvalidException();
	}

	$apiKey = new ApiKey();
	$apiKey->UserId = $user->UserId;
	$apiKey->FillFromRequestBody();
	$apiKey->Create();

	$_SESSION['api-key/create/is-created'] = true;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $user->Url);
}
catch(Exceptions\UserNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
catch(Exceptions\ApiKeyInvalidException $ex){
	$_SESSION['api-key/create/exception'] = $ex;
	$_SESSION['api-key/create/notes'] = $apiKey->Notes;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $user->Url . '/api-keys/new');
}
