<?

use Safe\DateTimeImmutable;
use function Safe\preg_match;

class EbookDownload extends EbookAsset{
	public int $EbookId;
	public DateTimeImmutable $CreatedAt;
	public ?string $IpAddress;
	public ?string $UserAgent;
	public ?Enums\EbookDownloadSource $Source;

	private const TOKEN_LIFETIME_SECONDS = 30;

	private const BOT_KEYWORDS = [
		'bot', 'crawl', 'spider', 'slurp', 'chatgpt', 'search',
		'python', 'java', 'curl', 'wget', 'scrape',
		'headless', 'phantom', 'selenium', 'puppeteer',
		'semrushbot', 'dotbot', 'ahrefsbot', 'seokicks', 'dataforseobot', 'proximic',
		'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'ClaudeBot', 'claude-web',
		'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended'
	];

	/** @var array<string, int> $RateLimitedIpHash */
	protected static array $RateLimitedIpHash;

	/**
	 * Create a short-lived token for the donation page's automatic ebook download.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If the signing key is missing or invalid.
	 */
	public static function CreateToken(string $downloadUrl): string{
		$expiresAt = (string)(NOW->getTimestamp() + self::TOKEN_LIFETIME_SECONDS);
		return $expiresAt . '.' . self::Sign($expiresAt . '|' . $downloadUrl);
	}

	/**
	 * Check whether the token permits an immediate download of this ebook file.
	 *
	 * @throws Exceptions\EbookDownloadSigningKeyInvalidException If a current token needs verification and the signing key is missing or invalid.
	 */
	public static function IsTokenValid(?string $token, string $downloadUrl): bool{
		if($token === null || !preg_match('/\A([0-9]{1,12})\.([a-f0-9]{64})\z/', $token, $matches)){
			return false;
		}

		$expiresAt = (int)$matches[1];
		$now = NOW->getTimestamp();
		return $expiresAt > $now && $expiresAt <= $now + self::TOKEN_LIFETIME_SECONDS && hash_equals(self::Sign($matches[1] . '|' . $downloadUrl), $matches[2]);
	}

	/**
	 * Returns a hash of IP addresses of the form:
	 *
	 *	'::ffff:1.2.3.4' => 0,
	 *	'::ffff:5.6.7.8' => 1,
	 *	'::ffff:4.3.2.1' => 2,
	 *
	 * for efficient lookup.
	 *
	 * @return array<string, int>
	 */
	private function GetRateLimitedIpHash(): array{
		if(!isset(EbookDownload::$RateLimitedIpHash)){
			$rateLimitedIps = [];

			$result = RateLimitedIp::GetAll();

			foreach($result as $row){
				$rateLimitedIps[] = $row->IpAddress;
			}

			EbookDownload::$RateLimitedIpHash = array_flip($rateLimitedIps);
		}

		return EbookDownload::$RateLimitedIpHash;
	}

	private function IsRateLimitedIp(): bool{
		if(!isset(EbookDownload::$RateLimitedIpHash)){
			EbookDownload::GetRateLimitedIpHash();
		}

		if(isset($this->IpAddress) && isset(EbookDownload::$RateLimitedIpHash[$this->IpAddress])){
			return true;
		}

		return false;
	}

	public function IsBot(): bool{
		if(empty($this->UserAgent) || strlen($this->UserAgent) < 13){
			return true;
		}

		foreach(EbookDownload::BOT_KEYWORDS as $keyword){
			if(stripos($this->UserAgent, $keyword) !== false){
				return true;
			}
		}

		if($this->IsRateLimitedIp()){
			return true;
		}

		return false;
	}

	/**
	 * @throws Exceptions\EbookDownloadInvalidException
	 */
	public function Validate(): void{
		$error = new Exceptions\EbookDownloadInvalidException();

		if(!isset($this->EbookId)){
			$error->Add(new Exceptions\EbookDownloadEbookIdRequiredException());
		}

		if($this->IpAddress == ''){
			$this->IpAddress = null;
		}

		if($this->UserAgent == ''){
			$this->UserAgent = null;
		}

		$this->IpAddress = Formatter::ToIpv6($this->IpAddress);

		if($error->HasExceptions){
			throw $error;
		}
	}

	/**
	 * @throws Exceptions\EbookDownloadInvalidException
	 */
	public function Create(): void{
		$this->Validate();

		$this->CreatedAt = NOW;

		Db::Query('
			insert into EbookDownloads (EbookId, CreatedAt, IpAddress, UserAgent, Source)
			values (?,
				?,
				?,
				?,
				?)
		', [$this->EbookId, $this->CreatedAt, $this->IpAddress, $this->UserAgent, $this->Source]);
	}

	/**
	 * @return array<EbookDownload>
	 */
	public static function GetAllByDate(DateTimeImmutable $date): array{
		$startDate = $date->setTime(0, 0, 0);
		$endDate = $date->setTime(0, 0, 0)->modify('+1 day');

		return Db::Query('
				select *
				from EbookDownloads
				where CreatedAt >= ?
					and CreatedAt < ?
			', [$startDate, $endDate], EbookDownload::class);
	}

	/**
	 * Gets the count of `EbookDownload` objects by the given IP address newer than the given created time.
	 *
	 * @param string $ipAddress The IP address to search for.
	 * @param DateTimeImmutable $startDateTime The minimum creation timestamp (inclusive).
	 * @return int The total number of `EbookDownload` objects matching the criteria.
	 */
	public static function GetCountByIpAddressSince(?string $ipAddress, DateTimeImmutable $startDateTime): int{
		if(!isset($ipAddress)){
			return 0;
		}

		$ipAddress = Formatter::ToIpv6($ipAddress);

		return Db::QueryInt('
				select count(*)
				from EbookDownloads
				where IpAddress = ?
					and CreatedAt >= ?
			', [$ipAddress, $startDateTime]);
	}
}
