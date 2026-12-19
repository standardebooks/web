<?
use Safe\DateTimeImmutable;

class ApiKey{
	public int $UserId;
	public string $ApiKey;
	public bool $IsEnabled;
	public ?string $Notes;
	public DateTimeImmutable $CreatedAt;

	/**
	 * Get all API keys for a user, with the newest first.
	 *
	 * @return array<ApiKey>
	 */
	public static function GetAllByUserId(int $userId): array{
		return Db::Query('
			select *
			from ApiKeys
			where UserId = ?
			order by CreatedAt desc, ApiKey
		', [$userId], ApiKey::class);
	}
}
