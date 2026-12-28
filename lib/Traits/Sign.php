<?
namespace Traits;

use Exceptions\SigningKeyInvalidException as SigningKeyInvalidException;
use Safe\Exceptions\InfoException;
use function Safe\get_cfg_var;
use function Safe\preg_match;

trait Sign{
	/**
	 * Sign an ebook asset or cookie payload with the configured signing key.
	 *
	 * @throws SigningKeyInvalidException If the signing key is missing or invalid.
	 */
	private static function Sign(string $payload): string{
		try{
			$key = get_cfg_var('se.secrets.ebook_download.signing_key');
		}
		catch(InfoException){
			throw new SigningKeyInvalidException();
		}

		if(!is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)){
			throw new SigningKeyInvalidException();
		}

		return hash_hmac('sha256', $payload, $key);
	}
}
