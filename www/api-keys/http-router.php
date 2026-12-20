<?
/**
 * POST		/users/:user-identifier/api-keys
 * PATCH	/users/:user-identifier/api-keys/:key
 */

$identifier = Http::$Request->QueryString->Get('user-identifier');

try{
	$user = User::GetByIdentifier($identifier);

	if(Http::$Request->QueryString->Get('api-key') === null){
		Http::$Request->Route(resource: $user, allowedHttpMethods: [Enums\HttpMethod::Post]);
	}
	else{
		Http::$Request->Route(resource: $user);
	}
}
catch(Exceptions\NotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\AmbiguousUserException){
	Template::RedirectToDisambiguation($identifier);
}
