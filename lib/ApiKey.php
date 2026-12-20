<?
use Safe\DateTimeImmutable;

final class ApiKey{
	use Traits\FromRow;
	use Traits\PropertyFromRequest;

	public const int NOTES_MAX_LENGTH = 255;

	public int $UserId;
	public string $ApiKey;
	public bool $IsEnabled;
	public ?string $Notes = null;
	public DateTimeImmutable $CreatedAt;
	public User $User{
		/** @throws Exceptions\UserNotFoundException If the user no longer exists. */
		get{
			return $this->User ??= User::Get($this->UserId);
		}
	}

	/**
	 * Fill the editable API key properties from the request body.
	 */
	public function FillFromRequestBody(): void{
		$this->PropertyFromRequest('Notes');
		$this->PropertyFromRequest('IsEnabled');
	}

	/**
	 * Validate the notes supplied for an API key.
	 *
	 * @throws Exceptions\ApiKeyInvalidException If the notes exceed the maximum length.
	 */
	public function Validate(): void{
		$error = new Exceptions\ApiKeyInvalidException();

		if($this->Notes !== null && mb_strlen($this->Notes) > self::NOTES_MAX_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Notes'));
		}

		if($error->HasExceptions){
			throw $error;
		}
	}

	/**
	 * Create an enabled API key for the user and load its generated values.
	 *
	 * @throws Exceptions\ApiKeyInvalidException If the notes exceed the maximum length.
	 */
	public function Create(): void{
		$this->Validate();

		$created = Db::Query('
			insert into ApiKeys (UserId, Notes)
			values (?, ?)
			returning ApiKey, IsEnabled, CreatedAt
		', [$this->UserId, $this->Notes], ApiKey::class)[0];

		$this->ApiKey = $created->ApiKey;
		$this->IsEnabled = $created->IsEnabled;
		$this->CreatedAt = $created->CreatedAt;
	}

	/**
	 * Save the enabled state and notes for the API key.
	 *
	 * @throws Exceptions\ApiKeyInvalidException If the notes exceed the maximum length.
	 */
	public function Save(): void{
		$this->Validate();

		Db::Query('
			update ApiKeys
			set IsEnabled = ?, Notes = ?
			where UserId = ? and ApiKey = ?
		', [$this->IsEnabled, $this->Notes, $this->UserId, $this->ApiKey]);
	}

	/**
	 * Get an API key belonging to the specified user.
	 *
	 * @throws Exceptions\ApiKeyNotFoundException If the key is missing or belongs to another user.
	 */
	public static function Get(int $userId, ?string $apiKey): ApiKey{
		if($apiKey === null){
			throw new Exceptions\ApiKeyNotFoundException();
		}

		return Db::Query('
			select *
			from ApiKeys
			where UserId = ? and ApiKey = ?
		', [$userId, $apiKey], ApiKey::class)[0] ?? throw new Exceptions\ApiKeyNotFoundException();
	}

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

	/**
	 * Get all API keys with their users, newest first.
	 *
	 * @return array<ApiKey>
	 */
	public static function GetAll(): array{
		return Db::MultiTableSelect('
			select ApiKeys.*, Users.*
			from ApiKeys
			inner join Users on ApiKeys.UserId = Users.UserId
			order by ApiKeys.CreatedAt desc, ApiKeys.ApiKey
		', [], ApiKey::class);
	}

	/**
	 * Create an API key and its user from a joined database row.
	 *
	 * @param array<string, stdClass> $row
	 */
	public static function FromMultiTableRow(array $row): ApiKey{
		$apiKey = self::FromRow($row['ApiKeys']);
		$apiKey->User = User::FromRow($row['Users']);

		return $apiKey;
	}
}
