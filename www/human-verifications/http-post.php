<?
/**
 * POST		/human-verifications
 */

use function Safe\session_start;

$redirect = Template::SanitizeRedirectUrl(Http::$Request->Body->Get('redirect'));

try{
	Captcha::Verify(Http::$Request->Body->Get('h-captcha-response') ?? '');
	Session::SetSignedCookie('is-human', 'true', NOW->modify('+3 hours'));
}
catch(Exceptions\CaptchaInvalidException $ex){
	session_start();
	$_SESSION['human-verification/create/exception'] = $ex;
	$redirect = '/human-verifications/new?redirect=' . rawurlencode($redirect);
}

http_response_code(Enums\HttpCode::SeeOther->value);
header('location: ' . $redirect);
