<?
/**
 * GET		/human-verifications/new
 */

use function Safe\get_cfg_var;
use function Safe\session_start;

session_start();

$redirect = Template::SanitizeRedirectUrl(Http::$Request->QueryString->Get('redirect'));
$exception = Http::$Request->Session->Get('human-verification/create/exception', Exceptions\CaptchaInvalidException::class);

if($exception !== null){
	http_response_code(Enums\HttpCode::UnprocessableContent->value);
	unset($_SESSION['human-verification/create/exception']);
}

/** @var string $hCaptchaSiteKey */
$hCaptchaSiteKey = get_cfg_var('se.secrets.hcaptcha.site_key');

?><?= Template::Header(title: 'Human Verification', canonicalUrl: '/human-verifications/new') ?>
<main>
	<section class="narrow">
		<h1>Are You Human?</h1>
		<?= Template::Error(exception: $exception) ?>
		<form action="/human-verifications" method="<?= Enums\HttpMethod::Post->value ?>">
			<input type="hidden" name="redirect" value="<?= Formatter::EscapeHtml($redirect) ?>" />
			<div class="h-captcha" data-sitekey="<?= Formatter::EscapeHtml($hCaptchaSiteKey) ?>"></div>
			<script src="https://js.hcaptcha.com/1/api.js" async="async" defer="defer"></script>
			<noscript>Please enable JavaScript to complete the verification.</noscript>
			<button>Continue</button>
		</form>
	</section>
</main>
<?= Template::Footer() ?>
