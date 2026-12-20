<?
namespace Exceptions;

class ApiKeyNotFoundException extends NotFoundException{
	protected $message = 'We couldn’t locate that API key.';
}
