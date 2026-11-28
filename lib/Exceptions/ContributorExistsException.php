<?
namespace Exceptions;

/** A contributor's identity or alternate name conflicts with an existing record. */
class ContributorExistsException extends AppException{
	/** @var string $message */
	protected $message = 'A contributor already exists with this NACOAF URL.';
}
