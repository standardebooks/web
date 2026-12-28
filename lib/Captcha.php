<?
use function Safe\get_cfg_var;
use function Safe\json_decode;

final class Captcha{
	/**
	 * Verify the submitted CAPTCHA response against the configured site key.
	 *
	 * @throws Exceptions\CaptchaInvalidException If the response is missing, invalid, or cannot be verified.
	 */
	public static function Verify(string $receivedCaptcha): void{
		if($receivedCaptcha === '' || Http::$Request->RemoteAddress === null){
			throw new Exceptions\CaptchaInvalidException();
		}

		try{
			$response = HttpRequest::Execute(Enums\HttpMethod::Post, 'https://api.hcaptcha.com/siteverify', [
				'secret' => get_cfg_var('se.secrets.hcaptcha.secret_key'),
				'sitekey' => get_cfg_var('se.secrets.hcaptcha.site_key'),
				'response' => $receivedCaptcha,
				'remoteip' => (string)Http::$Request->RemoteAddress
			], followRedirects: false);
			$verification = json_decode($response->Body);
		}
		catch(Exceptions\HttpRequestException | Safe\Exceptions\JsonException){
			throw new Exceptions\CaptchaInvalidException();
		}

		if($response->HttpCode !== Enums\HttpCode::Ok || !$verification instanceof stdClass || ($verification->success ?? null) !== true){
			throw new Exceptions\CaptchaInvalidException();
		}
	}
}
