<?
namespace Exceptions;

/**
 * Indicates that an operation needs a fresh database transaction to succeed.
 */
class DatabaseTransactionRetryException extends DatabaseQueryException{
}
