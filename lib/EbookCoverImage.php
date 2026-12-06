<?
use function Safe\preg_match;
use function Safe\preg_replace_callback;

final class EbookCoverImage extends EbookAsset{
	private const IMAGE_PATH_PATTERN = '[a-z0-9_-]+/[a-f0-9]{40}/cover(?:@2x)?\.jpg';
	private const COVER_URL_PREFIX = '/newsletter-mailings/covers/';

	/**
	 * Replace local ebook cover image sources with signed URLs in the email HTML.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If a cover URL needs signing and the signing key is missing or invalid.
	 */
	public static function SignImageUrls(string $html): string{
		$origins = '(?:' . preg_quote(SITE_URL, '~') . '|' . preg_quote(EBOOKS_IDENTIFIER_ROOT, '~') . ')?';

		return preg_replace_callback('~(?i:(<img\b[^>]*?\ssrc\s*=\s*")' . $origins . ')/images/covers/(' . self::IMAGE_PATH_PATTERN . ')"~', static function(array $matches): string{
			return $matches[1] . SITE_URL . self::COVER_URL_PREFIX . self::SignNewsletterPath($matches[2]) . '/' . $matches[2] . '"';
		}, $html);
	}

	/**
	 * Resolve a valid signed newsletter cover URL to its original image path.
	 *
	 * @throws Exceptions\FileInvalidException If the URL does not identify a supported cover file.
	 * @throws Exceptions\PermissionsInvalidException If the signature does not match the cover.
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	public static function ResolveImagePath(string $urlPath): string{
		if(!preg_match('~\A' . self::COVER_URL_PREFIX . '([a-f0-9]{64})/(' . self::IMAGE_PATH_PATTERN . ')\z~', $urlPath, $matches)){
			throw new Exceptions\FileInvalidException();
		}

		if(!hash_equals(self::SignNewsletterPath($matches[2]), $matches[1])){
			throw new Exceptions\PermissionsInvalidException();
		}

		return '/images/covers/' . $matches[2];
	}

	/**
	 * Sign the versioned cover path for use in newsletters without an expiry.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	private static function SignNewsletterPath(string $path): string{
		return self::Sign('newsletter-cover|' . $path);
	}
}
