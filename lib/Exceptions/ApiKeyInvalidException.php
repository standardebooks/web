<?
namespace Exceptions;

class ApiKeyInvalidException extends ValidationException{
	/** @var string $message */
	protected $message = 'API key is invalid.';
}
