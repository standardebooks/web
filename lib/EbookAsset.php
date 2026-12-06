<?
use Safe\Exceptions\InfoException;
use function Safe\get_cfg_var;
use function Safe\preg_match;

abstract class EbookAsset{
	/**
	 * Sign an ebook asset payload with the configured signing key.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	protected static function Sign(string $payload): string{
		try{
			$key = get_cfg_var('se.secrets.ebook_download.signing_key');
		}
		catch(InfoException){
			throw new Exceptions\EbookDownloadSigningKeyInvalidException();
		}

		if(!is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)){
			throw new Exceptions\EbookDownloadSigningKeyInvalidException();
		}

		return hash_hmac('sha256', $payload, $key);
	}
}
