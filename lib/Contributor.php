<?
use Safe\DateTimeImmutable;

use function Safe\preg_match;

/** A contributor's shared metadata and, when loaded for an ebook, their credit details. */
class Contributor{
	public int $ContributorId;
	public DateTimeImmutable $CreatedAt;
	public DateTimeImmutable $UpdatedAt;
	public string $Name;
	public string $UrlName;
	public ?string $SortName = null;
	public ?string $WikipediaUrl = null;
	public Enums\MarcRole $MarcRole;
	public ?string $MetadataXmlFragment = null;
	public ?string $NacoafUrl = null;
	public bool $IsPdContributor = false;
	public int $SortOrder;
	public bool $IsDisplayed = true;
	/** Negative numbers for B.C.; `null` to indicate unknown. */
	public ?int $DeathYear = null;
	public ?string $DeathYearReferenceUrl = null;
	public bool $IsDeathYearCirca = false;
	public bool $IsDeathYearResearched = false;

	/** @var array<string>|null The cached alternate names, or `null` if they have not been loaded. */
	protected ?array $_AlternateNames = null;

	/** @var array<string> $AlternateNames */
	public array $AlternateNames{
		get{
			if($this->_AlternateNames === null){
				$this->_AlternateNames = [];

				if(isset($this->ContributorId)){
					$result = Db::Query('
						select Name
						from ContributorAlternateNames
						where ContributorId = ?
						order by Name
					', [$this->ContributorId]);

					foreach($result as $row){
						$this->_AlternateNames[] = $row->Name;
					}
				}
			}

			return $this->_AlternateNames;
		}
		set{
			$this->_AlternateNames = $value;
		}
	}

	/** The contributor's URL when their MARC role is author. */
	public ?string $Url{
		get{
			if(isset($this->MarcRole) && $this->MarcRole == Enums\MarcRole::Author){
				return '/ebooks/' . $this->UrlName;
			}

			return null;
		}
	}

	/** The first alternate name from the ebook metadata, as used in the OPDS feed and ebook search. */
	public ?string $EbookAlternateName{
		get{
			if(preg_match('~<meta\b[^>]*\sproperty="schema:alternateName"[^>]*>([^<]*)</meta>~u', $this->MetadataXmlFragment ?? '', $matches)){
				$name = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_XML1, 'utf-8'));
				if($name !== ''){
					return $name;
				}
			}

			return null;
		}
	}

	/** The contributor's name, with a lifespan when the URL name includes one. */
	public ?string $DisplayName{
		get{
			$displayName = $this->Name;
			// Append a lifespan when it is encoded in the URL name to distinguish authors with identical names.
			if(preg_match('|-(\d{4})-(\d{4})$|u', $this->UrlName, $matches)){
				$displayName .= ' (' . $matches[1] . '–' . $matches[2] . ')';
			}

			return $displayName;
		}
	}

	// *******
	// METHODS
	// *******

	/**
	 * Get contributors credited with the given role, sorted by name.
	 *
	 * @return array<Contributor>
	 */
	public static function GetAllByMarcRole(Enums\MarcRole $marcRole): array{
		return Db::Query('
			select Contributors.*, MarcRole, SortOrder, IsDisplayed
			from Contributors
			inner join EbookContributors using (ContributorId)
			where MarcRole = ?
			and SortName is not null
			group by UrlName
			# Replace spaces in `SortName` because MariaDB sorts names like `Thomas a Kempis` before everything else, instead of sorting it like `ak`.
			order by replace(SortName, " " , "") asc', [$marcRole], Contributor::class);
	}

	/**
	 * Get distinct names credited with the given role.
	 *
	 * @return array<stdClass>
	 */
	public static function GetAllNamesByMarcRole(Enums\MarcRole $marcRole): array{
		return Db::Query('
			select
			distinct Name
			from Contributors
			inner join EbookContributors using (ContributorId)
			where MarcRole = ?
			order by Name asc', [$marcRole]);
	}

	/**
	 * Normalize and validate the contributor's shared metadata.
	 *
	 * @throws Exceptions\ContributorInvalidException If the contributor's shared metadata is invalid.
	 */
	public function Validate(): void{
		$error = new Exceptions\ContributorInvalidException();

		$this->Name = trim($this->Name ?? '');
		if($this->Name == ''){
			$error->Add(new Exceptions\ContributorNameRequiredException());
		}
		else{
			// Sometimes placeholders may have `'` in the name.
			$this->Name = str_replace('\'', '’', $this->Name);
		}

		if(mb_strlen($this->Name, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Contributor Name'));
		}

		if(isset($this->UrlName)){
			$this->UrlName = trim($this->UrlName);

			if($this->UrlName == ''){
				$error->Add(new Exceptions\ContributorUrlNameRequiredException());
			}
			elseif(mb_strlen($this->UrlName, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Contributor URL Name'));
			}
		}
		else{
			$error->Add(new Exceptions\ContributorUrlNameRequiredException());
		}

		$this->SortName = trim($this->SortName ?? '');
		if($this->SortName == ''){
			$this->SortName = null;
		}

		if($this->SortName !== null && mb_strlen($this->SortName, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Contributor Sort Name'));
		}

		foreach($this->AlternateNames as $alternateName){
			if(mb_strlen($alternateName, 'utf-8') > EBOOKS_MAX_STRING_LENGTH || strlen(Formatter::MakeUrlSafe($alternateName)) > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Contributor Alternate Name'));
				break;
			}
		}

		$this->WikipediaUrl = trim($this->WikipediaUrl ?? '');
		if($this->WikipediaUrl == ''){
			$this->WikipediaUrl = null;
		}

		if(isset($this->WikipediaUrl)){
			if(!preg_match('|^https://.*wiki.*|ius', $this->WikipediaUrl)){
				$error->Add(new Exceptions\ContributorWikipediaUrlInvalidException('Invalid Contributor WikipediaUrl: ' . $this->WikipediaUrl));
			}

			if(strlen($this->WikipediaUrl) > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Contributor WikipediaUrl'));
			}
		}

		$this->NacoafUrl = trim($this->NacoafUrl ?? '');
		if($this->NacoafUrl == ''){
			$this->NacoafUrl = null;
		}

		if(isset($this->NacoafUrl)){
			if(!preg_match('|^https?://id\.loc\.gov/.*|ius', $this->NacoafUrl)){
				$error->Add(new Exceptions\ContributorNacoafUrlInvalidException('Invalid Contributor NacoafUrl: ' . $this->NacoafUrl));
			}

			if(strlen($this->NacoafUrl) > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Contributor NacoafUrl'));
			}
		}

		if($this->Name == 'Anonymous'){
			$this->DeathYear = null;
		}

		$thisYear = intval(NOW->format('Y'));
		// Death years are stored in a signed SMALLINT. Negative years represent B.C.
		if($this->DeathYear !== null && ($this->DeathYear < -32768 || $this->DeathYear === 0 || $this->DeathYear > $thisYear + 50)){
			$error->Add(new Exceptions\DeathYearInvalidException());
		}

		if($error->HasExceptions){
			throw $error;
		}
	}

	/**
	 * Create the contributor, or update matching shared metadata when matching is enabled.
	 *
	 * @param bool $matchByNameAfterUrls Whether to try both identity URLs before falling back to an exact name match.
	 *
	 * @throws Exceptions\ContributorInvalidException If the contributor's shared metadata is invalid.
	 * @throws Exceptions\ContributorExistsException If another contributor already has the same NACOAF URL.
	 */
	public function Create(bool $copyFromExistingName = false, bool $matchExisting = true, bool $matchByNameAfterUrls = false): void{
		if($copyFromExistingName){
			try{
				// This is useful when adding new placeholders for authors who already exist with detailed metadata.
				$existingContributor = Contributor::GetByUrlName($this->UrlName);
				$this->SortName = $existingContributor->SortName;
				$this->WikipediaUrl = $existingContributor->WikipediaUrl;
				$this->AlternateNames = array_merge($this->AlternateNames, $existingContributor->AlternateNames);
				$this->MetadataXmlFragment = $existingContributor->MetadataXmlFragment;
				$this->NacoafUrl = $existingContributor->NacoafUrl;
				$this->DeathYear = $existingContributor->DeathYear;
				$this->IsDeathYearCirca = $existingContributor->IsDeathYearCirca;
			}
			catch(Exceptions\ContributorNotFoundException){
				// Not found, pass.
			}
		}

		$this->Validate();
		$alternateNames = $this->AlternateNames;
		Db::Transaction(function() use ($alternateNames, $matchExisting, $matchByNameAfterUrls): void{
			$contributorId = 0;
			if($matchExisting && $matchByNameAfterUrls){
				$contributorId = Db::QueryInt('
					select ContributorId
					from Contributors
					where NacoafUrl = ? or WikipediaUrl = ? or (Name = ? and binary Name = binary ?)
					order by coalesce(NacoafUrl = ?, 0) desc, coalesce(WikipediaUrl = ?, 0) desc, ContributorId
					limit 1 for update
				', [$this->NacoafUrl, $this->WikipediaUrl, $this->Name, $this->Name, $this->NacoafUrl, $this->WikipediaUrl]);
			}
			elseif($matchExisting){
				// Match the strongest available identity without merging distinct people who share a name.
				$condition = 'NacoafUrl is null and WikipediaUrl is null and Name = ?';
				$identity = $this->Name;
				if($this->NacoafUrl !== null){
					$condition = 'NacoafUrl = ?';
					$identity = $this->NacoafUrl;
				}
				elseif($this->WikipediaUrl !== null){
					$condition = 'NacoafUrl is null and WikipediaUrl = ?';
					$identity = $this->WikipediaUrl;
				}

				$contributorId = Db::QueryInt('select ContributorId from Contributors where ' . $condition . ' order by ContributorId limit 1 for update', [$identity]);
			}

			$parameters = [$this->Name, $this->UrlName, $this->SortName, $this->WikipediaUrl, $this->MetadataXmlFragment, $this->NacoafUrl];

			try{
				if($contributorId == 0){
					$contributorId = Db::QueryInt('insert into Contributors (Name, UrlName, SortName, WikipediaUrl, MetadataXmlFragment, NacoafUrl, IsPdContributor, DeathYear, IsDeathYearCirca, IsDeathYearResearched) values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) returning ContributorId', array_merge($parameters, [$this->IsPdContributor, $this->DeathYear, $this->IsDeathYearCirca, $this->IsDeathYearResearched]));
				}
				elseif($matchByNameAfterUrls){
					// Keep existing metadata when the ebook does not supply it.
					$parameters[] = $contributorId;
					Db::Query('
						update Contributors
						set Name = ?, UrlName = ?, SortName = coalesce(?, SortName), WikipediaUrl = coalesce(?, WikipediaUrl),
							MetadataXmlFragment = coalesce(?, MetadataXmlFragment), NacoafUrl = coalesce(?, NacoafUrl)
						where ContributorId = ?
					', $parameters);
				}
				else{
					$parameters[] = $contributorId;
					Db::Query('update Contributors set Name = ?, UrlName = ?, SortName = ?, WikipediaUrl = ?, MetadataXmlFragment = ?, NacoafUrl = ? where ContributorId = ?', $parameters);
				}
			}
			catch(Exceptions\DuplicateDatabaseKeyException $ex){
				throw new Exceptions\ContributorExistsException('A contributor already exists with NACOAF URL: ' . $this->NacoafUrl, 0, $ex);
			}

			$this->ContributorId = $contributorId;
			foreach($alternateNames as $alternateName){
				Db::Query('
					insert into ContributorAlternateNames (ContributorId, Name, UrlName)
					values (?, ?, ?)
					on duplicate key update Name = ContributorAlternateNames.Name
				', [$contributorId, $alternateName, Formatter::MakeUrlSafe($alternateName)]);
			}

			// Keep the complete name list available for search indexing and for retries of the enclosing ebook transaction.
			$this->_AlternateNames = null;
			$this->_AlternateNames = $this->AlternateNames;
		});
	}

	/**
	 * Save the contributor's death year and preserve any recorded research status.
	 *
	 * @throws Exceptions\ContributorInvalidException If the contributor's metadata is invalid.
	 * @throws Exceptions\ContributorNotFoundException If the contributor has not been created.
	 */
	public function Save(): void{
		$this->Validate();
		if(!isset($this->ContributorId)){
			throw new Exceptions\ContributorNotFoundException();
		}

		Db::Query('
			update Contributors
			set DeathYear = ?, IsDeathYearResearched = IsDeathYearResearched or ?
			where ContributorId = ?
		', [$this->DeathYear, $this->IsDeathYearResearched, $this->ContributorId]);
	}

	/**
	 * Add this contributor's credit to an ebook.
	 *
	 * @throws Exceptions\ContributorInvalidException If the ebook or credit details are missing.
	 */
	public function LinkToEbook(int $ebookId): void{
		$error = new Exceptions\ContributorInvalidException();
		
		if($ebookId <= 0){
			$error->Add(new Exceptions\ContributorEbookIdRequiredException());
		}
		
		if(!isset($this->ContributorId)){
			$error->Add(new Exceptions\ContributorNotFoundException());
		}
		
		if(!isset($this->MarcRole)){
			$error->Add(new Exceptions\FieldInvalidException('Contributor MARC role required.'));
		}

		if(!isset($this->SortOrder)){
			$error->Add(new Exceptions\ContributorSortOrderRequiredException());
		}

		if($error->HasExceptions){
			throw $error;
		}

		Db::Query('insert into EbookContributors (EbookId, ContributorId, MarcRole, SortOrder, IsDisplayed) values (?, ?, ?, ?, ?)', [$ebookId, $this->ContributorId, $this->MarcRole, $this->SortOrder, $this->IsDisplayed]);
	}

	/**
	 * Given a list of `Contributor`s, generate a string like `Leo Tolstoy, Ford Madox Ford, and Joseph Conrad`.
	 *
	 * @param array<Contributor> $contributors
	 * @param bool $includeHtml **`TRUE`** to include inline HTML for Wikipedia links, etc.
	 * @param bool $includeRdfa **`TRUE`** to include RDFa schemas if `$includeHtml` is also **`TRUE`**.
	 */
	public static function GenerateContributorsString(array $contributors, bool $includeHtml, bool $includeRdfa): string{
		$string = '';
		$i = 0;

		foreach($contributors as $contributor){
			$role = 'schema:contributor';
			switch($contributor->MarcRole){
				case Enums\MarcRole::Translator:
					$role = 'schema:translator';
					break;
				case Enums\MarcRole::Illustrator:
					$role = 'schema:illustrator';
					break;
				case Enums\MarcRole::Editor:
					$role = 'schema:editor';
					break;
			}

			if(!$includeHtml){
				$string .= $contributor->Name;
			}
			else{
				if($contributor->WikipediaUrl){
					if($includeRdfa){
						$string .= '<a property="' . $role . '" typeof="schema:Person" href="' . Formatter::EscapeHtml($contributor->WikipediaUrl) .'"><span property="schema:name">' . Formatter::EscapeHtml($contributor->Name) . '</span>';

						if($contributor->NacoafUrl){
							$string .= '<meta property="schema:sameAs" content="' . Formatter::EscapeHtml($contributor->NacoafUrl) . '"/>';
						}
					}
					else{
						$string .= '<a href="' . Formatter::EscapeHtml($contributor->WikipediaUrl) .'">' . Formatter::EscapeHtml($contributor->Name);
					}

					$string .= '</a>';
				}
				else{
					if($includeRdfa){
						$string .= '<span property="' . $role . '" typeof="schema:Person"><span property="schema:name">' . Formatter::EscapeHtml($contributor->Name) . '</span>';

						if($contributor->NacoafUrl){
							$string .= '<meta property="schema:sameAs" content="' . Formatter::EscapeHtml($contributor->NacoafUrl) . '"/>';
						}

						$string .= '</span>';
					}
					else{
						$string .= Formatter::EscapeHtml($contributor->Name);
					}
				}
			}

			if($i == sizeof($contributors) - 2 && sizeof($contributors) > 2){
				$string .= ', and ';
			}
			elseif($i == sizeof($contributors) - 2){
				$string .= ' and ';
			}
			elseif($i != sizeof($contributors) - 1){
				$string .= ', ';
			}

			$i++;
		}

		return $string;
	}

	// ***********
	// ORM METHODS
	// ***********

	/**
	 * Delete contributors with no ebook credits or artworks.
	 */
	public static function DeleteUnused(): void{
		Db::Query('
			delete c, an
			from Contributors c
				left join ContributorAlternateNames an using (ContributorId)
				left join EbookContributors ec using (ContributorId)
				left join Artworks a using (ContributorId)
			where ec.ContributorId is null and a.ContributorId is null
		');
	}

	/**
	 * Find an ebook contributor by internal ID, NACOAF URL, Wikipedia URL, canonical name, or alternate name, in that order.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no contributor matches the identifier.
	 * @throws Exceptions\AmbiguousContributorException If multiple contributors match the identifier.
	 */
	public static function GetByIdentifier(?string $identifier): Contributor{
		if($identifier === null || $identifier === ''){
			throw new Exceptions\ContributorNotFoundException();
		}

		$columns = ['NacoafUrl', 'WikipediaUrl', 'Name'];
		if(ctype_digit($identifier)){
			array_unshift($columns, 'ContributorId');
		}

		foreach($columns as $column){
			$contributors = Db::Query('
				select *
				from Contributors
				where ' . $column . ' = ?
					and exists (select 1 from EbookContributors ec where ec.ContributorId = Contributors.ContributorId)
				order by ContributorId
			', [$identifier], Contributor::class);
			if(sizeof($contributors) > 1){
				throw new Exceptions\AmbiguousContributorException($contributors);
			}
			if(sizeof($contributors) === 1){
				return $contributors[0];
			}
		}

		return self::GetByAlternateName($identifier);
	}

	/**
	 * Find a contributor by an alternate name.
	 * Only contributors with at least one ebook credit are searched.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no ebook contributor uses the alternate name.
	 * @throws Exceptions\AmbiguousContributorException If multiple ebook contributors use the alternate name.
	 */
	public static function GetByAlternateName(string $name): Contributor{
		return self::GetByAlternateNameColumn('Name', $name);
	}

	/**
	 * Find a contributor by the URL slug of an alternate name.
	 * Only contributors with at least one ebook credit are searched.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no ebook contributor uses the alternate URL name.
	 * @throws Exceptions\AmbiguousContributorException If multiple ebook contributors use the alternate URL name.
	 */
	public static function GetByAlternateUrlName(string $urlName): Contributor{
		return self::GetByAlternateNameColumn('UrlName', $urlName);
	}

	/**
	 * Resolve a unique ebook contributor using the given alternate-name column.
	 *
	 * @param 'Name'|'UrlName' $column
	 * @throws Exceptions\ContributorNotFoundException If no ebook contributor matches the value.
	 * @throws Exceptions\AmbiguousContributorException If multiple ebook contributors match the value.
	 */
	private static function GetByAlternateNameColumn(string $column, string $value): Contributor{
		$contributors = Db::Query('
			select *
			from Contributors
			where exists (
				select *
				from ContributorAlternateNames an
				where an.ContributorId = Contributors.ContributorId and an.' . $column . ' = ?
			)
				and exists (select * from EbookContributors ec where ec.ContributorId = Contributors.ContributorId)
			order by ContributorId
		', [$value], Contributor::class);

		if(sizeof($contributors) > 1){
			throw new Exceptions\AmbiguousContributorException($contributors);
		}

		return $contributors[0] ?? throw new Exceptions\ContributorNotFoundException();
	}

	/**
	 * Get distinct contributors credited with the given role.
	 *
	 * @return array<Contributor>
	 */
	public static function GetDistinctByMarcRole(Enums\MarcRole $marcRole): array{
		return Db::Query('select Contributors.*, MarcRole, SortOrder, IsDisplayed from Contributors inner join EbookContributors using (ContributorId) where MarcRole = ? group by UrlName', [$marcRole], Contributor::class);
	}

	/**
	 * Get contributors matching the URL names and credited with the given role.
	 *
	 * @param array<string> $urlNames
	 * @param Enums\MarcRole $marcRole
	 *
	 * @return array<Contributor>
	 */
	public static function GetAllByUrlNameAndMarcRole(array $urlNames, Enums\MarcRole $marcRole): array{
		return Db::Query('select Contributors.*, MarcRole, SortOrder, IsDisplayed from Contributors inner join EbookContributors using (ContributorId) where UrlName in ' . Db::CreateSetSql($urlNames) . ' and MarcRole = ? group by UrlName order by field(UrlName, ' . str_replace(['(', ')'], '', Db::CreateSetSql($urlNames)) . ')', array_merge($urlNames, [$marcRole], $urlNames), Contributor::class);
	}

	/**
	 * Look up an ebook contributor by URL name.
	 * @throws Exceptions\ContributorNotFoundException If the `Contributor` can't be found.
	 */
	public static function GetByUrlName(string $urlName): Contributor{
		return Db::Query('
			select *
			from Contributors
			where UrlName = ?
				and exists (select 1 from EbookContributors ec where ec.ContributorId = Contributors.ContributorId)
			limit 1
		', [$urlName], Contributor::class)[0] ?? throw new Exceptions\ContributorNotFoundException();
	}
}
