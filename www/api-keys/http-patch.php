<?
/**
 * PATCH	/users/:user-identifier/api-keys/:key
 */

use function Safe\session_start;

try{
	/** @var User $user The user for this request, passed in from the router. */
	$user = $resource ?? throw new Exceptions\UserNotFoundException();

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->CanEditUsers){
		throw new Exceptions\PermissionsInvalidException();
	}

	$apiKey = ApiKey::Get($user->UserId, Http::$Request->QueryString->Get('api-key'));
	$apiKey->FillFromRequestBody();

	session_start();

	$apiKey->Save();

	$_SESSION['api-key/edit/is-enabled'] = $apiKey->IsEnabled;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $user->Url);
}
catch(Exceptions\UserNotFoundException | Exceptions\ApiKeyNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
catch(Exceptions\ApiKeyInvalidException $ex){
	Template::ExitWithCode(Enums\HttpCode::UnprocessableContent, $ex);
}
