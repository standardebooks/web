<?
/**
 * PATCH	/users/:user-identifier/api-keys/:key
 */

use function Safe\session_start;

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

	$apiKey = ApiKey::Get($user->UserId, Http::$Request->QueryString->Get('api-key'));
	$apiKey->FillFromRequestBody();

	$redirect = $user->Url;
	if(Http::$Request->Body->Get('redirect') === '/api-keys'){
		$redirect = '/api-keys';
	}

	$apiKey->Save();

	$_SESSION['api-key/edit/is-saved'] = true;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $redirect);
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
	$sessionKey = 'api-key/edit/' . $apiKey->ApiKey;
	$_SESSION[$sessionKey . '/exception'] = $ex;
	$_SESSION[$sessionKey . '/api-key'] = $apiKey;

	$editUrl = $user->Url . '/api-keys/' . rawurlencode($apiKey->ApiKey) . '/edit';
	if($redirect === '/api-keys'){
		$editUrl .= '?redirect=/api-keys';
	}

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $editUrl);
}
