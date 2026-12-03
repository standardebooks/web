<?
namespace Exceptions;

/** An exception representing a missing or invalid ebook download signing key. */
class EbookDownloadSigningKeyInvalidException extends AppException{
	/** @var string $message */
	protected $message = 'Configure se.secrets.ebook_download.signing_key with 64 lowercase hexadecimal characters.';
}
