<?
use Safe\Exceptions\InfoException;
use function Safe\get_cfg_var;
use function Safe\preg_match;

final class EbookDownloadToken{
	private const LIFETIME_SECONDS = 30;

	/**
	 * Create a short-lived token for the donation page's automatic ebook download.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	public static function Create(string $downloadUrl): string{
		$expiresAt = (string)(NOW->getTimestamp() + self::LIFETIME_SECONDS);
		return $expiresAt . '.' . self::Sign($downloadUrl, $expiresAt);
	}

	/**
	 * Check whether the token permits an immediate download of this ebook file.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If a current token needs verification and the signing key is missing or invalid.
	 */
	public static function IsValid(?string $token, string $downloadUrl): bool{
		if($token === null || !preg_match('/\A([0-9]{1,12})\.([a-f0-9]{64})\z/', $token, $matches)){
			return false;
		}

		$expiresAt = (int)$matches[1];
		$now = NOW->getTimestamp();
		return $expiresAt > $now && $expiresAt <= $now + self::LIFETIME_SECONDS && hash_equals(self::Sign($downloadUrl, $matches[1]), $matches[2]);
	}

	/**
	 * Sign the canonical ebook download URL and the expiration timestamp with the configured key.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	private static function Sign(string $downloadUrl, string $expiresAt): string{
		try{
			$key = get_cfg_var('se.secrets.ebook_download.signing_key');
		}
		catch(InfoException){
			throw new Exceptions\EbookDownloadSigningKeyInvalidException();
		}

		if(!is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)){
			throw new Exceptions\EbookDownloadSigningKeyInvalidException();
		}

		return hash_hmac('sha256', $expiresAt . '|' . $downloadUrl, $key);
	}
}
