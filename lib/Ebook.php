<?
use Safe\DateTimeImmutable;

use function Safe\file_get_contents;
use function Safe\filesize;
use function Safe\glob;
use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\shell_exec;

final class Ebook{
	use Traits\FromRow;

	public int $EbookId;
	public string $Identifier;
	public ?string $WwwFilesystemPath = null;
	public ?string $RepoFilesystemPath = null;
	public ?string $KindleCoverUrl = null;
	public ?string $EpubUrl = null;
	public ?string $AdvancedEpubUrl = null;
	public ?string $KepubUrl = null;
	public ?string $Azw3Url = null;
	public ?string $DistCoverUrl = null;
	public ?string $CoverImageKey = null;
	public string $Title;
	public ?string $FullTitle = null;
	public ?string $AlternateTitle = null;
	public ?string $ShortTitle = null;
	public ?string $Abstract = null;
	public ?string $Description = null;
	public ?string $Language = null;
	public ?int $WordCount = null;
	public ?float $ReadingEase = null;
	public ?string $GitHubUrl = null;
	public ?string $WikipediaUrl = null;
	/** When the ebook was published. */
	public ?DateTimeImmutable $EbookCreatedAt = null;
	/** When the ebook was updated. */
	public ?DateTimeImmutable $EbookUpdatedAt = null;
	/** When the database row was created. */
	public DateTimeImmutable $CreatedAt;
	/** When the database row was updated. */
	public DateTimeImmutable $UpdatedAt;
	public ?int $TextSinglePageByteCount = null;
	/** The numer of non-bot downloads in the past 30 days. */
	public int $DownloadsPast30Days = 0;
	/** The numer of all-time non-bot downloads. */
	public int $DownloadsTotal = 0;
	public bool $IsPatronSelection = false;
	private bool $_AreContributorsLoading = false;

	public private(set) ?Artwork $Artwork{
		get{
			return $this->Artwork ??= Db::Query('
								select
								*
								from
								Artworks
								where
								EbookId = ?
							', [$this->EbookId], Artwork::class)[0] ?? null;
		}
	}

	/** @var array<Project> $Projects */
	public private(set) array $Projects{
		get{
			return $this->Projects ??= Db::MultiTableSelect('
								select *
								from Projects
								inner join Ebooks
								on Projects.EbookId = Ebooks.EbookId
								where Ebooks.EbookId = ?
								order by Projects.CreatedAt desc
							', [$this->EbookId], Project::class);
		}
	}

	public ?Project $ProjectInProgress{
		get{
			if(!isset($this->ProjectInProgress)){
				if(!isset($this->EbookId)){
					$this->ProjectInProgress = null;
				}
				else{
					$this->ProjectInProgress = Db::MultiTableSelect('
									select *
									from Projects
									inner join Ebooks
									on Projects.EbookId = Ebooks.EbookId
									where Ebooks.EbookId = ?
									and Status in (?, ?, ?, ?)
								', [$this->EbookId, Enums\ProjectStatusType::InProgress, Enums\ProjectStatusType::Stalled, Enums\ProjectStatusType::AwaitingReview, Enums\ProjectStatusType::Reviewed], Project::class)[0] ?? null;
				}
			}

			return $this->ProjectInProgress;
		}
	}

	/** @var array<Project> $PastProjects */
	public private(set) array $PastProjects{
		get{
			if(!isset($this->PastProjects)){
				if(!isset($this->EbookId)){
					$this->PastProjects = [];
				}
				else{
					$this->PastProjects = Db::MultiTableSelect('
									select *
									from Projects
									inner join Ebooks
									on Projects.EbookId = Ebooks.EbookId
									where Ebooks.EbookId = ?
									and Status in (?, ?)
								', [$this->EbookId, Enums\ProjectStatusType::Completed, Enums\ProjectStatusType::Abandoned], Project::class);
				}
			}

			return $this->PastProjects;
		}
	}

	/** @var array<GitCommit> $GitCommits */
	public array $GitCommits{
		get{
			return $this->GitCommits ??= Db::Query('
								select *
								from GitCommits
								where EbookId = ?
								order by CreatedAt desc
							', [$this->EbookId], GitCommit::class);
		}
	}

	/** @var array<EbookTag> $Tags */
	public array $Tags{
		get{
			return $this->Tags ??= Db::Query('
							select t.*
							from Tags t
							inner join EbookTags et using (TagId)
							where EbookId = ?
							order by SortOrder asc
						', [$this->EbookId], EbookTag::class);
		}
	}

	/** @var array<LocSubject> $LocSubjects */
	public array $LocSubjects{
		get{
			return $this->LocSubjects ??= Db::Query('
								select l.*
								from LocSubjects l
								inner join EbookLocSubjects el using (LocSubjectId)
								where EbookId = ?
								order by SortOrder asc
						', [$this->EbookId], LocSubject::class);
		}
	}

	/** @var array<CollectionMembership> $CollectionMemberships */
	public array $CollectionMemberships{
		get{
			if(!isset($this->CollectionMemberships)){
				if(isset($this->EbookId)){
					$this->CollectionMemberships = Db::Query('
										select *
										from CollectionEbooks
										where EbookId = ?
										order by SortOrder asc
									', [$this->EbookId], CollectionMembership::class);
				}
				else{
					$this->CollectionMemberships = [];
				}
			}

			return $this->CollectionMemberships;
		}
	}

	/** @var array<EbookSource> $Sources */
	public array $Sources{
		get{
			return $this->Sources ??= Db::Query('
							select *
							from EbookSources
							where EbookId = ?
							order by SortOrder asc
						', [$this->EbookId], EbookSource::class);
		}
	}

	/**
	 * Fill all contributor properties for this ebook, e.g. authors, translators, etc.
	 *
	 * We do this in a single database query to prevent 4+ queries for each ebook.
	 */
	protected function GetAllContributors(): void{
		// Since we inspect specific contributor properties like `$this->Authors`, which also call this function, setting this guard prevents a recursive loop.
		$this->_AreContributorsLoading = true;

		$authors = $this->Authors;
		$translators = $this->Translators;
		$illustrators = $this->Illustrators;
		$editors = $this->Editors;
		$otherContributors = $this->Contributors;

		if(isset($this->EbookId)){
			$contributors = Db::Query('
						select Contributors.*, MarcRole, SortOrder, IsDisplayed
						from EbookContributors
						inner join Contributors using (ContributorId)
						where EbookId = ?
						order by MarcRole asc, SortOrder asc
				', [$this->EbookId], Contributor::class);

			$this->AllContributors = $contributors;
			foreach($contributors as $contributor){
				if(!$contributor->IsDisplayed){
					continue;
				}

				switch($contributor->MarcRole){
					case Enums\MarcRole::Author:
						$authors[] = $contributor;
						break;

					case Enums\MarcRole::Translator:
						$translators[] = $contributor;
						break;

					case Enums\MarcRole::Illustrator:
						$illustrators[] = $contributor;
						break;

					case Enums\MarcRole::Editor:
						$editors[] = $contributor;
						break;

					case Enums\MarcRole::Contributor:
						$otherContributors[] = $contributor;
						break;
				}
			}
		}

		$this->Authors = $authors;
		$this->Translators = $translators;
		$this->Illustrators = $illustrators;
		$this->Editors = $editors;
		$this->Contributors = $otherContributors;
		$this->_AreContributorsLoading = false;
	}

	/** @var array<Contributor> $AllContributors All stored contributors, including those omitted from the credits. */
	public array $AllContributors{
		get{
			if(!isset($this->AllContributors)){
				$authors = $this->Authors;
				$this->AllContributors ??= array_merge($authors, $this->Illustrators, $this->Translators, $this->Editors, $this->Contributors);
			}

			return $this->AllContributors;
		}
	}

	/** @var array<Contributor> $Authors */
	public array $Authors{
		get{
			if(!isset($this->Authors)){
				if($this->_AreContributorsLoading){
					$this->Authors = [];
				}
				else{
					$this->GetAllContributors();
				}
			}

			return $this->Authors;
		}
	}

	/** @var array<Contributor> $Illustrators */
	public array $Illustrators{
		get{
			if(!isset($this->Illustrators)){
				if($this->_AreContributorsLoading){
					$this->Illustrators = [];
				}
				else{
					$this->GetAllContributors();
				}
			}

			return $this->Illustrators;
		}
	}

	/** @var array<Contributor> $Translators */
	public array $Translators{
		get{
			if(!isset($this->Translators)){
				if($this->_AreContributorsLoading){
					$this->Translators = [];
				}
				else{
					$this->GetAllContributors();
				}
			}

			return $this->Translators;
		}
	}

	/** @var array<Contributor> $Editors */
	public array $Editors{
		get{
			if(!isset($this->Editors)){
				if($this->_AreContributorsLoading){
					$this->Editors = [];
				}
				else{
					$this->GetAllContributors();
				}
			}

			return $this->Editors;
		}
	}

	/** @var array<Contributor> $Contributors */
	public array $Contributors{
		get{
			if(!isset($this->Contributors)){
				if($this->_AreContributorsLoading){
					$this->Contributors = [];
				}
				else{
					$this->GetAllContributors();
				}
			}

			return $this->Contributors;
		}
	}

	/** @var ?array<string> $TocEntries Non-Roman table of contents entries for a collection ebook, or `null` otherwise. */
	public ?array $TocEntries = null{
		get{
			if(!isset($this->TocEntries)){
				$tocEntries = [];

				if(isset($this->EbookId)){
					$result = Db::Query('
							select *
							from TocEntries
							where EbookId = ?
							order by SortOrder asc
						', [$this->EbookId]);

					foreach($result as $row){
						$tocEntries[] = $row->TocEntry;
					}

					$this->TocEntries = sizeof($tocEntries) > 0 ? $tocEntries : null;
				}
				else{
					$this->TocEntries = null;
				}
			}

			return $this->TocEntries;
		}
	}

	/** The relative URL of this ebook. */
	public string $Url{
		get{
			return str_replace(EBOOKS_IDENTIFIER_ROOT, '', $this->Identifier);
		}
	}

	/** The absolute URL of this ebook. */
	public private(set) string $FullUrl{
		get{
			return $this->FullUrl ??= $this->Identifier;
		}
	}

	public private(set) string $EditUrl{
		get{
			return $this->EditUrl ??= $this->Url . '/edit';
		}
	}

	public private(set) string $DeleteUrl{
		get{
			return $this->DeleteUrl ??= $this->Url . '/delete';
		}
	}

	public private(set) bool $HasDownloads{
		get{
			return $this->HasDownloads ??= $this->EpubUrl || $this->AdvancedEpubUrl || $this->KepubUrl || $this->Azw3Url;
		}
	}

	public private(set) string $UrlSafeIdentifier{
		get{
			return $this->UrlSafeIdentifier ??= str_replace(['https://standardebooks.org/ebooks/', '/'], ['', '_'], $this->Identifier);
		}
	}

	/**
	 * Get the URL directory for the current set of generated cover images.
	 */
	public private(set) ?string $CoverImageDirectoryUrl{
		get{
			if(!isset($this->CoverImageDirectoryUrl)){
				if(isset($this->CoverImageKey)){
					$this->CoverImageDirectoryUrl = '/images/covers/' . $this->UrlSafeIdentifier . '/' . $this->CoverImageKey;
				}
				else{
					$this->CoverImageDirectoryUrl = null;
				}
			}

			return $this->CoverImageDirectoryUrl;
		}
	}

	/**
	 * Get the URL for the ebook page hero image.
	 */
	public private(set) ?string $HeroImageUrl{
		get{
			if(!isset($this->HeroImageUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->HeroImageUrl = $this->CoverImageDirectoryUrl . '/hero.jpg';
				}
				else{
					$this->HeroImageUrl = null;
				}
			}

			return $this->HeroImageUrl;
		}
	}

	/**
	 * Get the AVIF URL for the ebook page hero image.
	 */
	public private(set) ?string $HeroImageAvifUrl{
		get{
			if(!isset($this->HeroImageAvifUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->HeroImageAvifUrl = $this->CoverImageDirectoryUrl . '/hero.avif';
				}
				else{
					$this->HeroImageAvifUrl = null;
				}
			}

			return $this->HeroImageAvifUrl;
		}
	}

	/**
	 * Get the URL for the high-resolution ebook page hero image.
	 */
	public private(set) ?string $HeroImage2xUrl{
		get{
			if(!isset($this->HeroImage2xUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->HeroImage2xUrl = $this->CoverImageDirectoryUrl . '/hero@2x.jpg';
				}
				else{
					$this->HeroImage2xUrl = null;
				}
			}

			return $this->HeroImage2xUrl;
		}
	}

	/**
	 * Get the AVIF URL for the high-resolution ebook page hero image.
	 */
	public private(set) ?string $HeroImage2xAvifUrl{
		get{
			if(!isset($this->HeroImage2xAvifUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->HeroImage2xAvifUrl = $this->CoverImageDirectoryUrl . '/hero@2x.avif';
				}
				else{
					$this->HeroImage2xAvifUrl = null;
				}
			}

			return $this->HeroImage2xAvifUrl;
		}
	}

	/**
	 * Get the URL for the ebook cover image.
	 */
	public private(set) ?string $CoverImageUrl{
		get{
			if(!isset($this->CoverImageUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->CoverImageUrl = $this->CoverImageDirectoryUrl . '/cover.jpg';
				}
				else{
					$this->CoverImageUrl = null;
				}
			}

			return $this->CoverImageUrl;
		}
	}

	/**
	 * Get the AVIF URL for the ebook cover image.
	 */
	public private(set) ?string $CoverImageAvifUrl{
		get{
			if(!isset($this->CoverImageAvifUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->CoverImageAvifUrl = $this->CoverImageDirectoryUrl . '/cover.avif';
				}
				else{
					$this->CoverImageAvifUrl = null;
				}
			}

			return $this->CoverImageAvifUrl;
		}
	}

	/**
	 * Get the URL for the high-resolution ebook cover image.
	 */
	public private(set) ?string $CoverImage2xUrl{
		get{
			if(!isset($this->CoverImage2xUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->CoverImage2xUrl = $this->CoverImageDirectoryUrl . '/cover@2x.jpg';
				}
				else{
					$this->CoverImage2xUrl = null;
				}
			}

			return $this->CoverImage2xUrl;
		}
	}

	/**
	 * Get the AVIF URL for the high-resolution ebook cover image.
	 */
	public private(set) ?string $CoverImage2xAvifUrl{
		get{
			if(!isset($this->CoverImage2xAvifUrl)){
				if(isset($this->CoverImageDirectoryUrl)){
					$this->CoverImage2xAvifUrl = $this->CoverImageDirectoryUrl . '/cover@2x.avif';
				}
				else{
					$this->CoverImage2xAvifUrl = null;
				}
			}

			return $this->CoverImage2xAvifUrl;
		}
	}

	public private(set) string $ReadingEaseDescription{
		get{
			if(!isset($this->ReadingEaseDescription)){
				if($this->ReadingEase > 89){
					$this->ReadingEaseDescription = 'very easy';
				}
				elseif($this->ReadingEase >= 79 && $this->ReadingEase <= 89){
					$this->ReadingEaseDescription = 'easy';
				}
				elseif($this->ReadingEase > 69 && $this->ReadingEase <= 79){
					$this->ReadingEaseDescription = 'fairly easy';
				}
				elseif($this->ReadingEase > 59 && $this->ReadingEase <= 69){
					$this->ReadingEaseDescription = 'average difficulty';
				}
				elseif($this->ReadingEase > 49 && $this->ReadingEase <= 59){
					$this->ReadingEaseDescription = 'fairly difficult';
				}
				elseif($this->ReadingEase > 39 && $this->ReadingEase <= 49){
					$this->ReadingEaseDescription = 'difficult';
				}
				else{
					$this->ReadingEaseDescription = 'very difficult';
				}
			}

			return $this->ReadingEaseDescription;
		}
	}

	public private(set) string $ReadingTime{
		get{
			if(!isset($this->ReadingTime)){
				$readingTime = ceil(($this->WordCount ?? 0) / AVERAGE_READING_WORDS_PER_MINUTE);
				$this->ReadingTime = (string)$readingTime;

				if($readingTime < 60){
					$this->ReadingTime .= ' minute';
					if($readingTime != 1){
						$this->ReadingTime .= 's';
					}
				}
				else{
					$readingTimeHours = floor($readingTime / 60);
					$readingTimeMinutes = ceil($readingTime % 60);
					$this->ReadingTime = $readingTimeHours . ' hour';
					if($readingTimeHours != 1){
						$this->ReadingTime .= 's';
					}

					if($readingTimeMinutes != 0){
						$this->ReadingTime .= ' ' . $readingTimeMinutes . ' minute';
						if($readingTimeMinutes != 1){
							$this->ReadingTime .= 's';
						}
					}
				}
			}

			return $this->ReadingTime;
		}
	}

	public private(set) HtmlFragment $AuthorsHtml{
		get{
			return $this->AuthorsHtml ??= new HtmlFragment(Contributor::GenerateContributorsString($this->Authors, true, true));
		}
	}

	/** A single author URL, even when this ebook has multiple authors. */
	public private(set) string $AuthorsUrl{
		get{
			return $this->AuthorsUrl ??= preg_replace('|https://standardebooks.org/ebooks/([^/]+)/.*|ius', '/ebooks/\1', $this->Identifier);
		}
	}

	public private(set) string $AuthorsString{
		get{
			return $this->AuthorsString ??= Contributor::GenerateContributorsString($this->Authors, false, false);
		}
	}

	public private(set) HtmlFragment $ContributorsHtml{
		get{
			if(!isset($this->ContributorsHtml)){
				$html = '';
				if(sizeof($this->Contributors) > 0){
					$html .= ' with ' . Contributor::GenerateContributorsString($this->Contributors, true, false) . ';';
				}

				if(sizeof($this->Editors) > 0){
					$html .= ' edited by ' . Contributor::GenerateContributorsString($this->Editors, true, false) . ';';
				}

				if(sizeof($this->Translators) > 0){
					$html .= ' translated by ' . Contributor::GenerateContributorsString($this->Translators, true, false) . ';';
				}

				if(sizeof($this->Illustrators) > 0){
					$html .= ' illustrated by ' . Contributor::GenerateContributorsString($this->Illustrators, true, false) . ';';
				}

				if(!empty($html)){
					$html = mb_strtoupper(mb_substr(rtrim(trim($html), ';'), 0, 1, 'utf-8'), 'utf-8') . mb_substr(rtrim(trim($html), ';'), 1, null, 'utf-8');

					if(mb_substr(strip_tags($html), -1, null, 'utf-8') != '.'){
						$html .= '.';
					}
				}

				$this->ContributorsHtml = new HtmlFragment($html);
			}

			return $this->ContributorsHtml;
		}
	}

	public private(set) HtmlFragment $TitleWithCreditsHtml{
		get{
			if(!isset($this->TitleWithCreditsHtml)){
				$titleContributors = '';
				if(sizeof($this->Contributors) > 0){
					$titleContributors .= '. With ' . Contributor::GenerateContributorsString($this->Contributors, true, false);
				}

				if(sizeof($this->Translators) > 0){
					$titleContributors .= '. Translated by ' . Contributor::GenerateContributorsString($this->Translators, true, false);
				}

				if(sizeof($this->Illustrators) > 0){
					$titleContributors .= '. Illustrated by ' . Contributor::GenerateContributorsString($this->Illustrators, true, false);
				}

				$this->TitleWithCreditsHtml = new HtmlFragment(Formatter::EscapeHtml($this->Title) . ', by ' . str_replace('&amp;', '&', $this->AuthorsHtml . $titleContributors));
			}

			return $this->TitleWithCreditsHtml;
		}
	}

	public private(set) string $TextUrl{
		get{
			return $this->TextUrl ??= $this->Url . '/text';
		}
	}

	public private(set) string $TextSinglePageUrl{
		get{
			return $this->TextSinglePageUrl ??= $this->Url . '/text/single-page';
		}
	}

	public string $TextSinglePageSizeFormatted{
		get{
			if(!isset($this->TextSinglePageSizeFormatted)){
				$bytes = $this->TextSinglePageByteCount;
				$sizes = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

				$index = 0;
				while($bytes >= 1024 && $index < count($sizes) - 1){
					$bytes /= 1024;
					$index++;
				}

				if($index == 0){
					// No decimal point for smaller than a KB.
					$this->TextSinglePageSizeFormatted = sprintf("%d %s", $bytes, $sizes[$index]);
				}else{
					$this->TextSinglePageSizeFormatted = sprintf("%.1f %s", $bytes, $sizes[$index]);
				}
			}

			return $this->TextSinglePageSizeFormatted;
		}
	}

	public ?EbookPlaceholder $EbookPlaceholder = null{
		get{
			if(!isset($this->EbookPlaceholder)){
				if(!isset($this->EbookId)){
					$this->EbookPlaceholder = null;
				}
				else{
					$this->EbookPlaceholder = Db::Query('
									select *
									from EbookPlaceholders
									where EbookId = ?
								', [$this->EbookId], EbookPlaceholder::class)[0] ?? null;
				}
			}

			return $this->EbookPlaceholder;
		}
	}


	// ***********
	// ORM METHODS
	// ***********

	/**
	 * Construct an Ebook from a filesystem path.
	 *
	 * @param string $wwwFilesystemPath The valid readable filesytem path where the ebook is served on the web.
	 * @param ?string $repoFilesystemPath The valid readable filesystem path where the ebook source repository is stored.
	 *
	 * @return Ebook The populated Ebook object.
	 *
	 * @throws Exceptions\EbookNotFoundException
	 * @throws Exceptions\EbookParsingException
	 * @throws Exceptions\EbookWwwFilesystemPathInvalidException
	 * @throws Exceptions\GitCommitInvalidException
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 */
	public static function FromFilesystem(?string $wwwFilesystemPath = null, ?string $repoFilesystemPath = null): Ebook{
		if($wwwFilesystemPath === null){
			throw new Exceptions\EbookWwwFilesystemPathInvalidException($wwwFilesystemPath);
		}

		$ebook = new Ebook();

		// First, construct a source repo path from our WWW filesystem path.
		if(is_dir($wwwFilesystemPath . '/.git')){
			$wwwFilesystemPath = $wwwFilesystemPath . '/src/epub';
			$ebook->RepoFilesystemPath = $wwwFilesystemPath;
		}
		elseif($repoFilesystemPath !== null){
			$ebook->RepoFilesystemPath = $repoFilesystemPath;
		}
		else{
			$ebook->RepoFilesystemPath = str_replace(EBOOKS_DIST_PATH, '', $wwwFilesystemPath);
			$ebook->RepoFilesystemPath = SITE_ROOT . '/ebooks/' . str_replace('/', '_', $ebook->RepoFilesystemPath) . '.git';
		}

		if(!is_dir($ebook->RepoFilesystemPath)){ // On dev systems we might not have the bare repos, so make an adjustment.
			try{
				$ebook->RepoFilesystemPath = preg_replace('/\.git$/ius', '', $ebook->RepoFilesystemPath);
			}
			catch(\Exception){
				// We may get an exception from `preg_replace()` if the passed repo wwwFilesystemPath contains invalid UTF-8 characters, which is a common injection attack vector.
				throw new Exceptions\EbookNotFoundException('Invalid repo filesystem path: ' . $ebook->RepoFilesystemPath);
			}
		}

		if(!is_dir($wwwFilesystemPath)){
			throw new Exceptions\EbookNotFoundException('Invalid www filesystem path: ' . $wwwFilesystemPath);
		}

		if(!is_dir($ebook->RepoFilesystemPath)){
			throw new Exceptions\EbookNotFoundException('Invalid repo filesystem path: ' . $ebook->RepoFilesystemPath);
		}

		if(!is_file($wwwFilesystemPath . '/content.opf')){
			throw new Exceptions\EbookNotFoundException('Invalid content.opf file: ' . $wwwFilesystemPath . '/content.opf');
		}

		$ebook->WwwFilesystemPath = $wwwFilesystemPath;

		$rawMetadata = file_get_contents($wwwFilesystemPath . '/content.opf');

		// Get the SE identifier.
		preg_match('|<dc:identifier[^>]*?>(.+?)</dc:identifier>|ius', $rawMetadata, $matches);
		if(sizeof($matches) != 2){
			throw new Exceptions\EbookParsingException('Invalid <dc:identifier> element.');
		}
		$ebook->Identifier = (string)$matches[1];

		try{
			// PHP Safe throws an exception from filesize() if the file doesn't exist, but PHP still emits a warning. So, just silence the warning.
			$ebook->TextSinglePageByteCount = @filesize($ebook->WwwFilesystemPath . '/text/single-page.xhtml');
		}
		catch(\Exception){
			// Single page file doesn't exist, just pass.
		}

		// Generate the Kindle cover URL.
		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/*_EBOK_portrait.jpg');
		if(sizeof($tempPath) > 0){
			$ebook->KindleCoverUrl = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		// Generate the compatible epub URL.
		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/*.epub');
		if(sizeof($tempPath) > 0){
			$ebook->EpubUrl = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		// Generate the epub URL.
		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/*_advanced.epub');
		if(sizeof($tempPath) > 0){
			$ebook->AdvancedEpubUrl = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		// Generate the Kepub URL.
		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/*.kepub.epub');
		if(sizeof($tempPath) > 0){
			$ebook->KepubUrl = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		// Generate the azw3 URL.
		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/*.azw3');
		if(sizeof($tempPath) > 0){
			$ebook->Azw3Url = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		$tempPath = glob($ebook->WwwFilesystemPath . '/downloads/cover.jpg');
		if(sizeof($tempPath) > 0){
			$ebook->DistCoverUrl = $ebook->Url . '/downloads/' . basename($tempPath[0]);
		}

		// Fill in the short history of this repo.
		try{
			$historyEntries = explode("\n", shell_exec('cd ' . escapeshellarg($ebook->RepoFilesystemPath) . ' && git log -n5 --pretty=format:"%ct %H %s"') ?? '');

			$gitCommits = [];
			foreach($historyEntries as $logLine){
				if($logLine != ''){
					$gitCommits[] = GitCommit::FromLogLine($logLine);
				}
			}
			$ebook->GitCommits = $gitCommits;
		}
		catch(\Safe\Exceptions\ExecException){
			// Pass.
		}

		// Now do some heavy XML lifting!
		try{
			$xml = new SimpleXMLElement(str_replace('xmlns=', 'ns=', $rawMetadata));
		}
		catch(\Exception $ex){
			throw new Exceptions\EbookParsingException($ex->getMessage());
		}

		$xml->registerXPathNamespace('dc', 'http://purl.org/dc/elements/1.1/');

		$ebook->Title = trim(Ebook::NullIfEmpty($xml->xpath('/package/metadata/dc:title')) ?? '');
		if($ebook->Title == ''){
			throw new Exceptions\EbookParsingException('Invalid <dc:title> element.');
		}

		$ebook->Title = str_replace('\'', '’', $ebook->Title);

		$ebook->FullTitle = Ebook::NullIfEmpty($xml->xpath('/package/metadata/dc:title[@id="fulltitle"]'));

		$ebook->AlternateTitle = Ebook::NullIfEmpty($xml->xpath('/package/metadata/meta[@property="dcterms:alternative"][@refines="#title"]'));

		$ebook->ShortTitle = Ebook::NullIfEmpty($xml->xpath('/package/metadata/dc:title[@id=translate(/package/metadata/meta[@property="title-type" and text()="short"]/@refines, "#", "")]'));

		$date = $xml->xpath('/package/metadata/dc:date') ?: [];
		if(sizeof($date) > 0){
			/** @throws void */
			$ebook->EbookCreatedAt = new DateTimeImmutable((string)$date[0]);
		}

		$modifiedDate = $xml->xpath('/package/metadata/meta[@property="dcterms:modified"]') ?: [];
		if(sizeof($modifiedDate) > 0){
			/** @throws void */
			$ebook->EbookUpdatedAt = new DateTimeImmutable((string)$modifiedDate[0]);
		}

		// Get SE tags.
		$tags = [];
		foreach($xml->xpath('/package/metadata/meta[@property="schema:genre"]') ?: [] as $tag){
			$ebookTag = new EbookTag();
			$ebookTag->Name = $tag;
			$ebookTag->UrlName = Formatter::MakeUrlSafe($ebookTag->Name);
			$tags[] = $ebookTag;
		}
		$ebook->Tags = $tags;

		$includeToc = sizeof($xml->xpath('/package/metadata/meta[@property="schema:additionalType" and text()="http://schema.org/Collection"]') ?: []) > 0;

		// Fill the ToC if necessary.
		if($includeToc){
			$tocEntries = [];
			try{
				$tocDom = new SimpleXMLElement(str_replace('xmlns=', 'ns=', file_get_contents($wwwFilesystemPath . '/toc.xhtml')));
			}
			catch(\Exception $ex){
				throw new Exceptions\EbookParsingException($ex->getMessage());
			}
			$tocDom->registerXPathNamespace('epub', 'http://www.idpf.org/2007/ops');
			foreach($tocDom->xpath('/html/body//nav[@epub:type="toc"]//a[not(contains(@epub:type, "z3998:roman")) and not(text() = "Titlepage" or text() = "Imprint" or text() = "Colophon" or text() = "Endnotes" or text() = "Uncopyright") and not(contains(@href, "halftitle"))]') ?: [] as $item){
				$tocEntries[] = (string)$item;
			}
			$ebook->TocEntries = $tocEntries;
		}

		// Get SE collections.
		$collectionMemberships = [];
		foreach($xml->xpath('/package/metadata/meta[@property="belongs-to-collection"]') ?: [] as $collection){
			$cm = new CollectionMembership();
			$cm->Collection = Collection::FromName($collection);

			$id = $collection->attributes()->id ?? '';
			foreach($xml->xpath('/package/metadata/meta[@refines="#' . $id . '" and @property="group-position"]') ?: [] as $s){
				$cm->SequenceNumber = (int)$s;
			}
			foreach($xml->xpath('/package/metadata/meta[@refines="#' . $id . '" and @property="collection-type"]') ?: [] as $s){
				$cm->Collection->Type = Enums\CollectionType::tryFrom((string)$s) ?? Enums\CollectionType::Unknown;
			}
			foreach($xml->xpath('/package/metadata/meta[starts-with(@refines, "#' . $id . '-entry-") and @property="schema:name"]') ?: [] as $s){
				$cm->TitleInCollection = (string)$s;
			}
			$collectionMemberships[] = $cm;
		}
		$ebook->CollectionMemberships = $collectionMemberships;

		// Get LoC tags.
		$locSubjects = [];
		foreach($xml->xpath('/package/metadata/dc:subject') ?: [] as $subject){
			$locSubject = new LocSubject();
			$locSubject->Name = $subject;
			$locSubjects[] = $locSubject;
		}
		$ebook->LocSubjects = $locSubjects;

		// Figure out authors and contributors.
		$authors = [];
		foreach($xml->xpath('/package/metadata/dc:creator') ?: [] as $author){
			$id = '';

			if($author->attributes() !== null){
				$id = (string)$author->attributes()->id;
			}

			$fileAs = null;
			$fileAsElement = $xml->xpath('/package/metadata/meta[@property="file-as"][@refines="#' . $id . '"]') ?: [];
			if(sizeof($fileAsElement) > 0){
				$fileAs = (string)$fileAsElement[0];
			}
			else{
				$fileAs = (string)$author;
			}

			$contributor = new Contributor();
			$contributor->Name = (string)$author;
			$contributor->UrlName = Ebook::MatchContributorUrlNameToIdentifier(Formatter::MakeUrlSafe($contributor->Name), $ebook->Identifier);
			$contributor->SortName = $fileAs;
			$contributor->AlternateNames = Ebook::GetContributorAlternateNames($xml, $id);
			$contributor->MetadataXmlFragment = Ebook::GetContributorMetadataXmlFragment($author);
			$contributor->WikipediaUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:sameAs" and @refines="#' . $id . '" and starts-with(@href, "https://en.wikipedia.org/")]/@href'));
			$contributor->MarcRole = Enums\MarcRole::Author;
			$contributor->NacoafUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:sameAs" and @refines="#' . $id . '" and starts-with(@href, "https://id.loc.gov/authorities/names/")]/@href'));

			$authors[] = $contributor;
		}
		if(sizeof($authors) == 0){
			throw new Exceptions\EbookParsingException('Invalid <dc:creator> element.');
		}

		$ebook->Authors = $authors;

		$allContributors = $authors;
		$illustrators = [];
		$translators = [];
		$editors = [];
		$contributors = [];
		foreach($xml->xpath('/package/metadata/dc:contributor') ?: [] as $contributor){
			$id = '';
			if($contributor->attributes() !== null){
				$id = (string)$contributor->attributes()->id;
			}

			foreach($xml->xpath('/package/metadata/meta[@property="role" and @refines="#' . $id . '"]') ?: [] as $role){
				$marcRole = \Enums\MarcRole::tryFrom((string)$role);
				if($marcRole === null){
					continue;
				}

				$displaySequence = Ebook::NullIfEmpty($xml->xpath('/package/metadata/meta[@property="display-seq" and @refines="#' . $id . '"]'));

				if($displaySequence !== null){
					$displaySequence = intval($displaySequence);
				}

				$c = new Contributor();
				$c->Name = (string)$contributor;
				$c->UrlName = Ebook::MatchContributorUrlNameToIdentifier(Formatter::MakeUrlSafe($c->Name), $ebook->Identifier);
				$c->SortName = Ebook::NullIfEmpty($xml->xpath('/package/metadata/meta[@property="file-as" and @refines="#' . $id . '"]'));
				$c->AlternateNames = Ebook::GetContributorAlternateNames($xml, $id);
				$c->MetadataXmlFragment = Ebook::GetContributorMetadataXmlFragment($contributor);
				$c->WikipediaUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:sameAs" and @refines="#' . $id . '" and starts-with(@href, "https://en.wikipedia.org/")]/@href'));
				$c->MarcRole = $marcRole;
				$c->NacoafUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:sameAs" and @refines="#' . $id . '" and starts-with(@href, "https://id.loc.gov/authorities/names/")]/@href'));

				// Store every eligible contributor, independently of whether they appear in the credits.
				$c->IsDisplayed = false;
				$allContributors[] = $c;
				if($displaySequence === 0){
					continue;
				}

				if($marcRole == Enums\MarcRole::Translator){
					$c->IsDisplayed = true;
					$translators[] = $c;
				}

				// Add a contributor only if their `display-seq` is explicitly set to more than `0`.
				if($displaySequence !== null && $displaySequence > 0){
					if($marcRole == Enums\MarcRole::Illustrator){
						$c->IsDisplayed = true;
						$illustrators[] = $c;
					}

					if($marcRole == Enums\MarcRole::Editor){
						$c->IsDisplayed = true;
						$editors[] = $c;
					}

					if($marcRole == Enums\MarcRole::Contributor){
						$c->IsDisplayed = true;
						$contributors[] = $c;
					}
				}
			}

			// If we added an illustrator who is also the translator OR editor, remove the illustrator credit so the name doesn't appear twice.
			foreach($illustrators as $key => $illustrator){
				foreach($translators as $translator){
					if($translator->Name == $illustrator->Name){
						$illustrator->IsDisplayed = false;
						unset($illustrators[$key]);
						break;
					}
				}

				foreach($editors as $editor){
					if(isset($editor->MarcRole) && $editor->MarcRole == Enums\MarcRole::Editor && $editor->Name == $illustrator->Name){
						$illustrator->IsDisplayed = false;
						unset($illustrators[$key]);
						break;
					}
				}
			}

		}
		$ebook->Illustrators = $illustrators;
		$ebook->Translators = $translators;
		$ebook->Editors = $editors;
		$ebook->Contributors = $contributors;

		// Match proofreading credits by name across the ebook, including separate contributor IDs.
		$proofreaderNames = [];
		foreach($xml->xpath('/package/metadata/dc:creator | /package/metadata/dc:contributor') ?: [] as $credit){
			$id = (string)($credit->attributes()->id ?? '');
			if(sizeof($xml->xpath('/package/metadata/meta[@property="role" and @scheme="marc:relators" and @refines="#' . $id . '" and text()="pfr"]') ?: []) > 0){
				$proofreaderNames[] = (string)$credit;
			}
		}

		// Mark new contributors in these roles as public-domain contributors.
		$pdContributorRoles = [
			Enums\MarcRole::MarkupEditor,
			Enums\MarcRole::MusicCopyist,
			Enums\MarcRole::Proofreader,
			Enums\MarcRole::Transcriber,
			Enums\MarcRole::BookProducer,
			Enums\MarcRole::BlurbWriter,
			Enums\MarcRole::CoverDesigner,
			Enums\MarcRole::Typographer,
			Enums\MarcRole::WriterOfAddedText,
			Enums\MarcRole::Sponsor,
			Enums\MarcRole::TypeDesigner,
		];
		foreach($allContributors as $contributor){
			$contributor->IsPdContributor = in_array($contributor->MarcRole, $pdContributorRoles, true) || in_array($contributor->Name, $proofreaderNames, true);
		}

		$ebook->AllContributors = $allContributors;

		// Some basic data.
		$ebook->Abstract = Ebook::NullIfEmpty($xml->xpath('/package/metadata/meta[@property="schema:abstract"]')) ?? '';
		$ebook->Description = Ebook::NullIfEmpty($xml->xpath('/package/metadata/dc:description')) ?? '';
		$ebook->Language = Ebook::NullIfEmpty($xml->xpath('/package/metadata/dc:language')) ?? '';

		$wordCount = 0;
		$wordCountElement = $xml->xpath('/package/metadata/meta[@property="schema:wordCount"]') ?: [];
		if(sizeof($wordCountElement) > 0){
			$wordCount = (int)$wordCountElement[0];
		}
		$ebook->WordCount = $wordCount;

		$readingEase = 0;
		$readingEaseElement = $xml->xpath('/package/metadata/meta[@property="schema:educationalLevel"]') ?: [];
		if(sizeof($readingEaseElement) > 0){
			$readingEase = (float)$readingEaseElement[0];
		}
		$ebook->ReadingEase = $readingEase;

		// First the Wikipedia URLs.
		$ebook->WikipediaUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:sameAs" and not(@refines) and starts-with(@href, "https://en.wikipedia.org/")]/@href'));

		// Next the page scan source URLs.
		$sources = [];
		foreach($xml->xpath('/package/metadata/dc:source') ?: [] as $element){
			$ebookSource = new EbookSource();
			$ebookSource->Url = (string)$element;
			$ebookSource->Type = Enums\EbookSourceType::Other;

			if(mb_stripos($ebookSource->Url, 'gutenberg.org/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::ProjectGutenberg;
			}
			elseif(mb_stripos($ebookSource->Url, 'gutenberg.net.au/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::ProjectGutenbergAustralia;
			}
			elseif(mb_stripos($ebookSource->Url, 'gutenberg.ca/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::ProjectGutenbergCanada;
			}
			elseif(mb_stripos($ebookSource->Url, 'archive.org/details') !== false){
				// `/details` excludes Wayback Machine URLs which may sometimes occur, for example in Lyrical Ballads.
				$ebookSource->Type = Enums\EbookSourceType::InternetArchive;
			}
			elseif(mb_stripos($ebookSource->Url, 'hathitrust.org/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::HathiTrust;
			}
			elseif(mb_stripos($ebookSource->Url, 'wikisource.org/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::Wikisource;
			}
			elseif(mb_stripos($ebookSource->Url, 'books.google.com/') !== false || mb_stripos($ebookSource->Url, 'google.com/books/') !== false){
				$ebookSource->Type = Enums\EbookSourceType::GoogleBooks;
			}
			elseif(mb_stripos($ebookSource->Url, 'www.fadedpage.com') !== false){
				$ebookSource->Type = Enums\EbookSourceType::FadedPage;
			}

			$sources[] = $ebookSource;
		}
		$ebook->Sources = $sources;

		// Next, the GitHub URLs.
		$ebook->GitHubUrl = Ebook::NullIfEmpty($xml->xpath('/package/metadata/link[@rel="schema:codeRepository" and starts-with(@href, "https://github.com/")]/@href'));

		return $ebook;
	}

	/**
	 * Extract the contributor's alternate names from the OPF metadata.
	 * @return array<string>
	 */
	private static function GetContributorAlternateNames(SimpleXMLElement $xml, string $id): array{
		$names = [];
		foreach($xml->xpath('/package/metadata/meta[@property="schema:alternateName" and @refines="#' . $id . '"]') ?: [] as $element){
			$name = trim((string)$element);
			if($name !== ''){
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * Extract a contributor's OPF metadata block, excluding MARC roles and display sequences.
	 *
	 * @throws Exceptions\EbookParsingException If the contributor's XML cannot be read or serialized.
	 */
	private static function GetContributorMetadataXmlFragment(SimpleXMLElement $contributor): string{
		$node = dom_import_simplexml($contributor);
		if(!$node instanceof DOMElement){
			throw new Exceptions\EbookParsingException('Could not read contributor XML.');
		}
		$document = $node->ownerDocument;
		if($document === null){
			throw new Exceptions\EbookParsingException('Could not read contributor XML document.');
		}

		// Stay within the contributor's physical block so repeated IDs cannot select another person's metadata.
		$elements = [$node];
		for($refinement = $node->nextSibling; $refinement !== null; $refinement = $refinement->nextSibling){
			if(!$refinement instanceof DOMElement){
				continue;
			}
			if($refinement->namespaceURI === 'http://purl.org/dc/elements/1.1/' && in_array($refinement->localName, ['creator', 'contributor'])){
				break;
			}
			if(!in_array($refinement->localName, ['meta', 'link']) || $refinement->getAttribute('refines') !== '#' . $node->getAttribute('id')){
				continue;
			}
			if($refinement->localName === 'meta' && $refinement->getAttribute('property') === 'role' && $refinement->getAttribute('scheme') === 'marc:relators'){
				continue;
			}
			if($refinement->localName === 'meta' && $refinement->getAttribute('property') === 'display-seq'){
				continue;
			}
			$elements[] = $refinement;
		}

		$fragment = '';
		foreach($elements as $element){
			try{
				// Normalize credit-specific attributes on a copy so the OPF remains available for role lookups.
				$element = clone $element;
				if($element->hasAttribute('id')){
					$element->setAttribute('id', 'contributor');
				}
				if($element->hasAttribute('refines')){
					$element->setAttribute('refines', '#contributor');
				}
				$xml = $document->saveXML($element);
			}
			catch(DOMException $ex){
				throw new Exceptions\EbookParsingException($ex->getMessage());
			}
			if($xml === false){
				throw new Exceptions\EbookParsingException('Could not serialize contributor XML.');
			}
			$fragment .= $xml . "\n";
		}
		return $fragment;
	}

	/**
	 * @throws Exceptions\EbookNotFoundException If the `Ebook` can't be found.
	 */
	public static function Get(?int $ebookId): Ebook{
		if($ebookId === null){
			throw new Exceptions\EbookNotFoundException();
		}

		return Db::Query('select * from Ebooks where EbookId = ?', [$ebookId], Ebook::class)[0] ?? throw new Exceptions\EbookNotFoundException();
	}

	/**
	 * Find the matching URL name in the `Identifier` string. The `Identifier` has strings like `samuel-butler-1612-1680`, and should be the source of truth for a `Contributor` `UrlName`.
	 *
	 * Examples:
	 *
	 * 	$urlName = 'samuel-butler'
	 * 	$identifier = 'https://standardebooks.org/ebooks/samuel-butler-1612-1680/hudibras'
	 * 	returns: 'samuel-butler-1612-1680'
	 *
	 * 	$urlName = 'william-wordsworth'
	 * 	$identifier = 'https://standardebooks.org/ebooks/william-wordsworth_samuel-taylor-coleridge/lyrical-ballads'
	 * 	returns: 'william-wordsworth'
	 *
	 * 	$urlName = 'aylmer-maude'
	 * 	$identifier = 'https://standardebooks.org/ebooks/leo-tolstoy/the-power-of-darkness/louise-maude_aylmer-maude'
	 * 	returns: 'aylmer-maude'
	 *
	 * 	$urlName = 'leonard-welsted' // Elided from the Identifier with et-al.
	 * 	$identifier = 'https://standardebooks.org/ebooks/ovid/metamorphoses/john-dryden_joseph-addison_laurence-eusden_arthur-maynwaring_samuel-croxall_nahum-tate_william-stonestreet_thomas-vernon_john-gay_alexander-pope_stephen-harvey_william-congreve_et-al'
	 * 	returns: 'leonard-welsted' // Returns original input when there is no match.
	 *
	 */
	protected static function MatchContributorUrlNameToIdentifier(string $urlName, string $identifier): string{
		if(preg_match('/' . preg_quote($urlName, '/') . '[^\/_]*/ius', $identifier, $matches)){
			return $matches[0];
		}
		else{
			return $urlName;
		}
	}

	/**
	 * Joins the `Name` properites of `Contributor` objects as a URL slug, e.g.,
	 *
	 * 	```
	 * 	([0] => Contributor Object ([Name] => William Wordsworth), ([1] => Contributor Object ([Name] => Samuel Coleridge)))
	 * 	```
	 *
	 * returns `william-wordsworth_samuel-taylor-coleridge`.
	 *
	 * @param array<Contributor> $contributors
	 */
	protected static function GetContributorsUrlSlug(array $contributors): string{
		return implode('_', array_map('Formatter::MakeUrlSafe', array_column($contributors, 'Name')));
	}

	/**
	 * Populates the `Identifier` property based on the `Title`, `Authors`, `Translators`, and `Illustrators`. Used when creating ebook placeholders.
	 */
	protected function SetIdentifier(): void{
		$authorString = Ebook::GetContributorsUrlSlug($this->Authors);
		$titleString = Formatter::MakeUrlSafe($this->Title ?? '');
		$translatorString = '';
		$illustratorString = '';

		if(isset($this->Translators) && sizeof($this->Translators) > 0){
			$translatorString = Ebook::GetContributorsUrlSlug($this->Translators);
		}

		if(isset($this->Illustrators) && sizeof($this->Illustrators) > 0){
			$illustratorString = Ebook::GetContributorsUrlSlug($this->Illustrators);
		}

		$this->Identifier = EBOOKS_IDENTIFIER_PREFIX . $authorString . '/' . $titleString;

		if($translatorString != ''){
			$this->Identifier .= '/' . $translatorString;
		}

		if($illustratorString != ''){
			$this->Identifier .= '/' . $illustratorString;
		}
	}

	/**
	 * Populates `EbookPlaceholder` and other fields from `Template::EbookPlaceholderForm()`.
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 */
	public function FillFromEbookPlaceholderForm(): void{
		$title = Http::$Request->Body->Get('ebook-title');
		if(isset($title)){
			$this->Title = $title;
		}

		$authors = [];
		$authorFields = ['author-name-1', 'author-name-2', 'author-name-3'];
		foreach($authorFields as $authorField){
			$authorName = Http::$Request->Body->Get($authorField);
			if(!isset($authorName)){
				continue;
			}
			$author = new Contributor();
			$author->Name = $authorName;
			$author->UrlName = Formatter::MakeUrlSafe($author->Name);
			$author->MarcRole = Enums\MarcRole::Author;
			$authors[] = $author;
		}
		$this->Authors = $authors;

		$translators = [];
		$translatorFields = ['translator-name-1', 'translator-name-2'];
		foreach($translatorFields as $translatorField){
			$translatorName = Http::$Request->Body->Get($translatorField);
			if(!isset($translatorName)){
				continue;
			}
			$translator = new Contributor();
			$translator->Name = $translatorName;
			$translator->UrlName = Formatter::MakeUrlSafe($translator->Name);
			$translator->MarcRole = Enums\MarcRole::Translator;
			$translators[] = $translator;
		}
		$this->Translators = $translators;

		$collectionMemberships = [];
		foreach(Http::$Request->Body->Variables as $key => $value){
			preg_match('/^collection-name-([0-9]+)$/iu', $key, $matches);
			/** @var string $value */
			if(isset($matches[1]) && trim($value) != ''){
				$collectionIndex = intval($matches[1]);

				$collectionName = Http::$Request->Body->Get('collection-name-' . $collectionIndex);

				if($collectionName === null){
					continue;
				}

				$cm = new CollectionMembership();
				$cm->Collection = Collection::FromName($collectionName);
				$cm->Collection->Type = Enums\CollectionType::tryFrom(Http::$Request->Body->Get('collection-type-' . $collectionIndex) ?? '');
				$cm->SequenceNumber = Http::$Request->Body->Get('collection-membership-sequence-number-' . $collectionIndex, 'int');
				$cm->TitleInCollection = Http::$Request->Body->Get('collection-membership-title-in-collection-' . $collectionIndex);

				$collectionMemberships[] = $cm;
			}
		}

		$this->CollectionMemberships = $collectionMemberships;

		$this->IsPatronSelection = Http::$Request->Body->Get('ebook-is-patron-selection', 'bool') ?? false;

		$ebookPlaceholder = new EbookPlaceholder();
		$ebookPlaceholder->FillFromRequestBody();
		$this->EbookPlaceholder = $ebookPlaceholder;

		// These properties must be set before calling `Ebook::Create()` to prevent the getters from triggering DB queries or accessing `Ebook::$EbookId` before it is set.
		$this->Contributors = [];
		$this->Illustrators = [];
		$this->LocSubjects = [];
		$this->Tags = [];
		$this->TocEntries = [];

		$this->SetIdentifier();
	}

	public function GetDownloadUrl(Enums\EbookFormatType $format = Enums\EbookFormatType::Epub, ?Enums\EbookDownloadSource $source = null): ?string{
		switch($format){
			case Enums\EbookFormatType::Kepub:
				$downloadUrl = $this->KepubUrl;
				break;

			case Enums\EbookFormatType::Azw3:
				$downloadUrl = $this->Azw3Url;
				break;

			case Enums\EbookFormatType::AdvancedEpub:
				$downloadUrl = $this->AdvancedEpubUrl;
				break;

			case Enums\EbookFormatType::Epub:
			default:
				$downloadUrl = $this->EpubUrl;
				break;
		}

		if(isset($source)){
			$downloadUrl .= '?source=' . $source->value;

		}

		return $downloadUrl;
	}

	// *******
	// METHODS
	// *******

	/**
	 * @throws Exceptions\EbookInvalidException
	 */
	public function Validate(): void{
		$error = new Exceptions\EbookInvalidException();

		$this->Identifier = trim($this->Identifier ?? '');
		if($this->Identifier == ''){
			$error->Add(new Exceptions\EbookIdentifierRequiredException());
		}

		if(strlen($this->Identifier) > EBOOKS_MAX_LONG_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Ebook Identifier'));
		}

		$this->WwwFilesystemPath = trim($this->WwwFilesystemPath ?? '');
		if($this->WwwFilesystemPath == ''){
			$this->WwwFilesystemPath = null;
		}
		else{
			if(strlen($this->WwwFilesystemPath) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook WwwFilesystemPath'));
			}

			if(!is_readable($this->WwwFilesystemPath)){
				$error->Add(new Exceptions\EbookWwwFilesystemPathInvalidException($this->WwwFilesystemPath));
			}
		}

		$this->RepoFilesystemPath = trim($this->RepoFilesystemPath ?? '');
		if($this->RepoFilesystemPath == ''){
			$this->RepoFilesystemPath = null;
		}
		else{
			if(strlen($this->RepoFilesystemPath) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook RepoFilesystemPath'));
			}

			if(!is_readable($this->RepoFilesystemPath)){
				$error->Add(new Exceptions\EbookRepoFilesystemPathInvalidException($this->RepoFilesystemPath));
			}
		}

		$this->KindleCoverUrl = trim($this->KindleCoverUrl ?? '');
		if($this->KindleCoverUrl == ''){
			$this->KindleCoverUrl = null;
		}
		else{
			if(!preg_match('|/*_EBOK_portrait.jpg$|ius', $this->KindleCoverUrl)){
				$error->Add(new Exceptions\EbookKindleCoverUrlInvalidException('Invalid Ebook KindleCoverUrl: ' . $this->KindleCoverUrl));
			}

			if(strlen($this->KindleCoverUrl) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook KindleCoverUrl'));
			}
		}

		$this->EpubUrl = trim($this->EpubUrl ?? '');
		if($this->EpubUrl == ''){
			$this->EpubUrl = null;
		}
		else{
			if(!preg_match('|/*.epub$|ius', $this->EpubUrl)){
				$error->Add(new Exceptions\EbookEpubUrlInvalidException('Invalid Ebook EpubUrl: ' . $this->EpubUrl));
			}

			if(strlen($this->EpubUrl) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook EpubUrl'));
			}
		}

		$this->AdvancedEpubUrl = trim($this->AdvancedEpubUrl ?? '');
		if($this->AdvancedEpubUrl == ''){
			$this->AdvancedEpubUrl = null;
		}
		else{
			if(!preg_match('|/*_advanced.epub$|ius', $this->AdvancedEpubUrl)){
				$error->Add(new Exceptions\EbookAdvancedEpubUrlInvalidException('Invalid Ebook AdvancedEpubUrl: ' . $this->AdvancedEpubUrl));
			}

			if(strlen($this->AdvancedEpubUrl) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook AdvancedEpubUrl'));
			}
		}

		$this->KepubUrl = trim($this->KepubUrl ?? '');
		if($this->KepubUrl == ''){
			$this->KepubUrl = null;
		}
		else{
			if(!preg_match('|/*.kepub.epub$|ius', $this->KepubUrl)){
				$error->Add(new Exceptions\EbookKepubUrlInvalidException('Invalid Ebook KepubUrl: ' . $this->KepubUrl));
			}

			if(strlen($this->KepubUrl) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook KepubUrl'));
			}
		}

		$this->Azw3Url = trim($this->Azw3Url ?? '');
		if($this->Azw3Url == ''){
			$this->Azw3Url = null;
		}
		else{
			if(!preg_match('|/*.azw3$|ius', $this->Azw3Url)){
				$error->Add(new Exceptions\EbookAzw3UrlInvalidException('Invalid Ebook Azw3Url: ' . $this->Azw3Url));
			}

			if(strlen($this->Azw3Url) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook Azw3Url'));
			}
		}

		$this->DistCoverUrl = trim($this->DistCoverUrl ?? '');
		if($this->DistCoverUrl == ''){
			$this->DistCoverUrl = null;
		}
		else{
			if(!preg_match('|/*cover.jpg$|ius', $this->DistCoverUrl)){
				$error->Add(new Exceptions\EbookDistCoverUrlInvalidException('Invalid Ebook DistCoverUrl: ' . $this->DistCoverUrl));
			}

			if(strlen($this->DistCoverUrl) > EBOOKS_MAX_LONG_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook DistCoverUrl'));
			}
		}

		$this->CoverImageKey = trim($this->CoverImageKey ?? '');
		if($this->CoverImageKey == ''){
			$this->CoverImageKey = null;
		}
		elseif(!preg_match('/^[a-f0-9]{40}$/', $this->CoverImageKey)){
			$error->Add(new Exceptions\EbookCoverImageKeyInvalidException());
		}

		$this->Title = trim($this->Title ?? '');
		if($this->Title == ''){
			$error->Add(new Exceptions\EbookTitleRequiredException());
		}

		// Sometimes placeholders may have `'` in the title.
		$this->Title = str_replace('\'', '’', $this->Title);

		if(mb_strlen($this->Title, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Ebook Title'));
		}

		$this->FullTitle = trim($this->FullTitle ?? '');
		if($this->FullTitle == ''){
			$this->FullTitle = null;
		}
		elseif(mb_strlen($this->FullTitle, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Ebook FullTitle'));
		}

		$this->AlternateTitle = trim($this->AlternateTitle ?? '');
		if($this->AlternateTitle == ''){
			$this->AlternateTitle = null;
		}
		elseif(mb_strlen($this->AlternateTitle, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Ebook AlternateTitle'));
		}

		$this->ShortTitle = trim($this->ShortTitle ?? '');
		if($this->ShortTitle == ''){
			$this->ShortTitle = null;
		}
		elseif(mb_strlen($this->ShortTitle, 'utf-8') > EBOOKS_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Ebook ShortTitle'));
		}

		$this->Abstract = trim($this->Abstract ?? '');
		if($this->Abstract == ''){
			$this->Abstract = null;
		}

		$this->Description = trim($this->Description ?? '');
		if($this->Description == ''){
			$this->Description = null;
		}

		$this->Language = trim($this->Language ?? '');
		if($this->Language == ''){
			$this->Language = null;
		}
		elseif(strlen($this->Language) > 10){
			$error->Add(new Exceptions\StringTooLongException('Ebook Language: ' . $this->Language));
		}

		if(isset($this->WordCount) && $this->WordCount <= 0){
			$error->Add(new Exceptions\EbookWordCountInvalidException('Invalid Ebook WordCount: ' . $this->WordCount));
		}

		if(isset($this->ReadingEase) && $this->ReadingEase <= 0){
			// In theory, Flesch reading ease can be negative, but in practice it's positive.
			$error->Add(new Exceptions\EbookReadingEaseInvalidException('Invalid Ebook ReadingEase: ' . $this->ReadingEase));
		}

		$this->GitHubUrl = trim($this->GitHubUrl ?? '');
		if($this->GitHubUrl == ''){
			$this->GitHubUrl = null;
		}
		else{
			if(!preg_match('|^https://github\.com/standardebooks/\w+|ius', $this->GitHubUrl)){
				$error->Add(new Exceptions\EbookGitHubUrlInvalidException('Invalid Ebook GitHubUrl: ' . $this->GitHubUrl));
			}

			if(strlen($this->GitHubUrl) > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook GitHubUrl'));
			}
		}

		$this->WikipediaUrl = trim($this->WikipediaUrl ?? '');
		if($this->WikipediaUrl == ''){
			$this->WikipediaUrl = null;
		}
		else{
			if(!preg_match('|^https://.*wiki.*|ius', $this->WikipediaUrl)){
				$error->Add(new Exceptions\EbookWikipediaUrlInvalidException('Invalid Ebook WikipediaUrl: ' . $this->WikipediaUrl));
			}

			if(strlen($this->WikipediaUrl) > EBOOKS_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Ebook WikipediaUrl'));
			}
		}

		if(isset($this->EbookCreatedAt) && $this->EbookCreatedAt > NOW){
			$error->Add(new Exceptions\EbookCreatedAtDatetimeInvalidException($this->EbookCreatedAt));
		}

		if(isset($this->EbookUpdatedAt) && $this->EbookUpdatedAt > NOW){
			$error->Add(new Exceptions\EbookUpdatedAtDatetimeInvalidException($this->EbookUpdatedAt));
		}

		if(isset($this->TextSinglePageByteCount) && $this->TextSinglePageByteCount <= 0){
			$error->Add(new Exceptions\EbookTextSinglePageByteCountInvalidException('Invalid Ebook TextSinglePageByteCount: ' . $this->TextSinglePageByteCount));
		}

		if($this->DownloadsPast30Days < 0){
			$error->Add(new Exceptions\EbookDownloadCountInvalidException('Invalid Ebook DownloadsPast30Days: ' . $this->DownloadsPast30Days));
		}

		if($this->DownloadsTotal < 0){
			$error->Add(new Exceptions\EbookDownloadCountInvalidException('Invalid Ebook DownloadsTotal: ' . $this->DownloadsTotal));
		}

		if(sizeof($this->Authors) == 0){
			$error->Add(new Exceptions\EbookAuthorRequiredException());
		}

		if(isset($this->EbookPlaceholder)){
			try{
				$this->EbookPlaceholder->Validate();
			}
			catch(Exceptions\ValidationException $ex){
				$error->Add($ex);
			}
		}

		if($this->IsPlaceholder() && !isset($this->EbookPlaceholder)){
			$error->Add(new Exceptions\EbookMissingPlaceholderException());
		}

		if($error->HasExceptions){
			throw $error;
		}
	}

	/**
	 * @param bool $updateDownloads When updating, whether to update `DownloadsPast30Days` and `DownloadsTotal` with this object's values.
	 *
	 * @throws Exceptions\EbookInvalidException
	 * @throws Exceptions\EbookExistsException
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 * @throws Exceptions\ContributorExistsException If another contributor already has the same NACOAF URL.
	 */
	public function CreateOrUpdate(bool $updateDownloads = false): void{
		try{
			$existingEbook = Ebook::GetByIdentifier($this->Identifier);
			$this->EbookId = $existingEbook->EbookId;
			$this->Save($updateDownloads);
		}
		catch(Exceptions\EbookNotFoundException){
			$this->Create();
		}
	}

	/**
	 * @throws Exceptions\EbookTagInvalidException
	 */
	private function CreateTags(): void{
		$tags = [];
		foreach($this->Tags as $ebookTag){
			$tags[] = $ebookTag->GetByNameOrCreate($ebookTag->Name);
		}
		$this->Tags = $tags;
	}

	/**
	 * @throws Exceptions\LocSubjectInvalidException
	 */
	private function CreateLocSubjects(): void{
		$subjects = [];
		foreach($this->LocSubjects as $locSubject){
			$subjects[] = $locSubject->GetByNameOrCreate($locSubject->Name);
		}
		$this->LocSubjects = $subjects;
	}

	/**
	 * @throws Exceptions\CollectionInvalidException
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 */
	private function CreateCollections(): void{
		$collectionMemberships = [];
		foreach($this->CollectionMemberships as $collectionMembership){
			$collection = $collectionMembership->Collection;
			// The updated collection has the CollectionId set for newly-created Collection objects.
			$updatedCollection = $collection->GetByUrlNameOrCreate($collection->UrlName);
			if($collection->Type !== null && $updatedCollection->Type != $collection->Type){
				$updatedCollection->Type = $collection->Type;
				$updatedCollection->Save();
			}
			$collectionMembership->Collection = $updatedCollection;
			$collectionMemberships[] = $collectionMembership;
		}
		$this->CollectionMemberships = $collectionMemberships;
	}

	/**
	 * Get this ebook's position within a collection.
	 *
	 * @throws Exceptions\CollectionNotFoundException If the collection no longer exists.
	 */
	public function GetCollectionPosition(?Collection $collection): ?int{
		if($collection === null){
			return null;
		}

		foreach($this->CollectionMemberships as $cm){
			if($cm->Collection->Name == $collection->Name){
				return $cm->SequenceNumber;
			}
		}

		return null;
	}

	/**
	 * @param array<string> $usedTitles
	 * @throws Exceptions\CollectionNotFoundException If the collection no longer exists.
	 */
	public function GetTitleInCollection(?Collection $collection, array $usedTitles): string{
		if($collection === null){
			return $this->Title;
		}

		foreach($this->CollectionMemberships as $cm){
			if($cm->Collection->Name == $collection->Name){
				if($cm->TitleInCollection !== null){
					$title = $cm->TitleInCollection;
				}
				else{
					$title = $this->Title;
				}

				$isUsed = false;

				foreach($usedTitles as $usedTitle){
					if($title == $usedTitle){
						$isUsed = true;
						break;
					}
				}

				if($isUsed){
					continue;
				}

				$this->Title = $title;
				break;
			}
		}

		return $this->Title;
	}

	/**
	 * Generate RDFa metadata for this ebook's translators.
	 */
	public function GenerateContributorsRdfa(): string{
		$string = '';
		$i = 0;

		foreach($this->Translators as $contributor){
			$role = 'schema:contributor';
			switch($contributor->MarcRole){
				case Enums\MarcRole::Translator:
					$role = 'schema:translator';
					break;
				case Enums\MarcRole::Illustrator:
					$role = 'schema:illustrator';
					break;
			}

			if($contributor->WikipediaUrl){
				$string .= '<div property="' . $role . '" typeof="schema:Person" resource="/contributors/' . rawurlencode($contributor->UrlName) . '">' . "\n";
			}
			else{
				$string .= '<div property="' . $role . '" typeof="schema:Person">' . "\n";
			}

			$string .= '<meta property="schema:name" content="' . Formatter::EscapeHtml($contributor->Name) . '"/>' . "\n";

			if($contributor->WikipediaUrl){
				$string .= '<meta property="schema:sameAs" content="' . Formatter::EscapeHtml($contributor->WikipediaUrl) . '"/>' . "\n";
			}

			if($contributor->NacoafUrl){
				$string .= '<meta property="schema:sameAs" content="' . Formatter::EscapeHtml($contributor->NacoafUrl) . '"/>' . "\n";
			}

			$string .= '</div>';

			$i++;
		}

		return $string;
	}

	public function IsPlaceholder(): bool{
		return $this->WwwFilesystemPath === null;
	}

	/**
	 * If the given list of elements has an element that is not `''`, return that value; otherwise, return `null`.
	 *
	 * @param array<SimpleXMLElement>|false|null $elements
	 */
	private static function NullIfEmpty($elements): ?string{
		if($elements === false){
			return null;
		}

		if(isset($elements[0])){
			$str = (string)$elements[0];
			if($str !== ''){
				return $str;
			}
		}

		return null;
	}

	/**
	 * Get an array of HTML strings, with each item being a string representing this `Ebook`'s position in a `Collection`.
	 * `Collection`s are collapsed when there is more than one `TitleInCollection`, for example, `Part of the Encyclopædia Britannica’s Gateway to the Great Books set as “The Death of Ivan Ilyitch,” “The Three Hermits,” and “What Men Live By.”`.
	 * `Ebook`s can't have a position in a collection, and also multiple titles. In this case, the position number is lost when the titles are grouped into one line.
	 *
	 * @return array<HtmlFragment>
	 * @throws Exceptions\CollectionNotFoundException If a collection no longer exists.
	 */
	public function GetCollectionsHtml(bool $includeRdfa = true, bool $includeEndingPunctuation = true): array{
		$output = [];

		/** @var array<array{collectionMembership: CollectionMembership, titles: array<string>}> */
		$collectionGroups = [];

		// First iterate over our `CollectionMembership`s to decide if we have to group memberships with multiple titles.
		foreach($this->CollectionMemberships as $collectionMembership){
			if($collectionMembership->TitleInCollection !== null){
				if(isset($collectionGroups[$collectionMembership->CollectionId])){
					$collectionGroups[$collectionMembership->CollectionId]['titles'][] = $collectionMembership->TitleInCollection;
				}
				else{
					$collectionGroups[$collectionMembership->CollectionId] = ['collectionMembership' => $collectionMembership, 'titles' => [$collectionMembership->TitleInCollection]];
				}
			}
			else{
				$collectionGroups[$collectionMembership->CollectionId] = ['collectionMembership' => $collectionMembership, 'titles' => []];
			}
		}

		// Now iterate over our collapsed collections.
		foreach($collectionGroups as $collectionGroup){
			$line = '';
			$collectionMembership = $collectionGroup['collectionMembership'];
			$collection = $collectionMembership->Collection;
			$titles = $collectionGroup['titles'];

			if($collectionMembership->SequenceNumber !== null){
				$line .= '№ ' . number_format($collectionMembership->SequenceNumber) . ' in the ';
			}
			else{
				$line .= 'Part of the ';
			}

			$line .= '<a href="' . $collection->Url . '"';

			if($includeRdfa){
				$line .= ' property="schema:isPartOf"';
			}

			$line .= '>' . Formatter::EscapeHtml(preg_replace('/^The /ius', '', $collection->Name)) . '</a>';

			if($collection->Type !== null){
				if(mb_substr(mb_strtolower($collection->Name, 'utf-8'), -mb_strlen(mb_strtolower($collection->Type->value, 'utf-8'), 'utf-8'), null, 'utf-8') != mb_strtolower($collection->Type->value, 'utf-8')){
					$line .= ' ' . $collection->Type->value;
				}
			}
			else{
				$line .= ' collection';
			}

			if(sizeof($titles) > 0){
				$line .= ' as ';
			}

			for($i = 0; $i < sizeof($titles); $i++){
				$line .= '“' . Formatter::EscapeHtml($titles[$i]);

				if($i == 0 && sizeof($titles) == 2){
					$line .= '” and ';
				}
				elseif($i == sizeof($titles) - 2 && sizeof($titles) > 2){
					$line .= ',” and ';
				}
				elseif($i < sizeof($titles) - 1 && sizeof($titles) > 2){
					$line .= ',” ';
				}
				else{
					$line .= '”';
				}
			}

			if($includeEndingPunctuation){
				$line = preg_replace('/(\p{L})(”)?$/', '\1.\2', $line);
			}

			$output[] = new HtmlFragment($line);
		}

		return $output;
	}

	/**
	 * @throws Exceptions\EbookInvalidException
	 * @throws Exceptions\EbookExistsException If an `Ebook` with the given identifier already exists.
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 * @throws Exceptions\ContributorExistsException If another contributor already has the same NACOAF URL.
	 */
	public function Create(): void{
		$this->Validate();

		try{
			Ebook::GetByIdentifier($this->Identifier);
			throw new Exceptions\EbookExistsException($this->Identifier);
		}
		catch(Exceptions\EbookNotFoundException){
			// Pass.
		}

		try{
			$this->CreateTags();
			$this->CreateLocSubjects();
			$this->CreateCollections();
		}
		catch(Exceptions\ValidationException $ex){
			$error = new Exceptions\EbookInvalidException();
			$error->Add($ex);
			throw $error;
		}

		$this->EbookId = Db::QueryInt('
			insert into Ebooks (Identifier, WwwFilesystemPath, RepoFilesystemPath, KindleCoverUrl, EpubUrl,
				AdvancedEpubUrl, KepubUrl, Azw3Url, DistCoverUrl, CoverImageKey, Title, FullTitle, AlternateTitle,
				ShortTitle, Abstract, Description, Language, WordCount, ReadingEase, GitHubUrl, WikipediaUrl,
				EbookCreatedAt, EbookUpdatedAt, TextSinglePageByteCount, DownloadsPast30Days, DownloadsTotal, IsPatronSelection)
			values (?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?,
				?)
			returning EbookId
		', [$this->Identifier, $this->WwwFilesystemPath, $this->RepoFilesystemPath, $this->KindleCoverUrl, $this->EpubUrl,
				$this->AdvancedEpubUrl, $this->KepubUrl, $this->Azw3Url, $this->DistCoverUrl, $this->CoverImageKey,
				$this->Title, $this->FullTitle, $this->AlternateTitle, $this->ShortTitle, $this->Abstract,
				$this->Description, $this->Language, $this->WordCount, $this->ReadingEase, $this->GitHubUrl,
				$this->WikipediaUrl, $this->EbookCreatedAt, $this->EbookUpdatedAt, $this->TextSinglePageByteCount,
				$this->DownloadsPast30Days, $this->DownloadsTotal, $this->IsPatronSelection]);

		try{
			$this->AddTags();
			$this->AddLocSubjects();
			$this->AddCollectionMemberships();
			$this->AddGitCommits();
			$this->AddSources();
			$this->AddContributors();
			$this->AddTocEntries();
			$this->AddEbookPlaceholder();
			$this->UpdateSearchRepresentation();
		}
		catch(Exceptions\ValidationException $ex){
			$error = new Exceptions\EbookInvalidException();
			$error->Add($ex);
			throw $error;
		}
	}

	/**
	 * @param bool $updateDownloads Whether to update `DownloadsPast30Days` and `DownloadsTotal` with this object's values. This is useful because an `Ebook` can either be created from the filesystem (which doesn't have download statistics), or the database (which does). Saving an `Ebook` created from the filesystem might then overwrite the database's download statistics with zeros unless we explicitly tell it not to.
	 *
	 * @throws Exceptions\EbookInvalidException If the `Ebook` is invalid.
	 * @throws Exceptions\EbookExistsException If an `Ebook` with the same title and author already exists.
	 * @throws Exceptions\CollectionNotFoundException If a referenced collection no longer exists.
	 * @throws Exceptions\ContributorExistsException If another contributor already has the same NACOAF URL.
	 */
	public function Save(bool $updateDownloads = false): void{
		$this->Validate();

		try{
			$this->CreateTags();
			$this->CreateLocSubjects();
			$this->CreateCollections();
		}
		catch(Exceptions\ValidationException $ex){
			$error = new Exceptions\EbookInvalidException();
			$error->Add($ex);
			throw $error;
		}

		try{
			Db::Query('
				update Ebooks
				set
				Identifier = ?,
				WwwFilesystemPath = ?,
				RepoFilesystemPath = ?,
				KindleCoverUrl = ?,
				EpubUrl = ?,
				AdvancedEpubUrl = ?,
				KepubUrl = ?,
				Azw3Url = ?,
				DistCoverUrl = ?,
				CoverImageKey = ?,
				Title = ?,
				FullTitle = ?,
				AlternateTitle = ?,
				ShortTitle = ?,
				Abstract = ?,
				Description = ?,
				Language = ?,
				WordCount = ?,
				ReadingEase = ?,
				GitHubUrl = ?,
				WikipediaUrl = ?,
				EbookCreatedAt = ?,
				EbookUpdatedAt = ?,
				TextSinglePageByteCount = ?,
				DownloadsPast30Days = coalesce(?, DownloadsPast30Days),
				DownloadsTotal = coalesce(?, DownloadsTotal),
				IsPatronSelection = ?
				where
				EbookId = ?
			', [$this->Identifier, $this->WwwFilesystemPath, $this->RepoFilesystemPath, $this->KindleCoverUrl, $this->EpubUrl,
				$this->AdvancedEpubUrl, $this->KepubUrl, $this->Azw3Url, $this->DistCoverUrl, $this->CoverImageKey,
				$this->Title, $this->FullTitle, $this->AlternateTitle, $this->ShortTitle, $this->Abstract,
				$this->Description, $this->Language, $this->WordCount, $this->ReadingEase, $this->GitHubUrl,
				$this->WikipediaUrl, $this->EbookCreatedAt, $this->EbookUpdatedAt, $this->TextSinglePageByteCount,
				$updateDownloads ? $this->DownloadsPast30Days : null, // When the value is `null`, `coalesce` will keep the existing value.
				$updateDownloads ? $this->DownloadsTotal : null,
				$this->IsPatronSelection,
				$this->EbookId]);

		}
		catch(Exceptions\DuplicateDatabaseKeyException){
			throw new Exceptions\EbookExistsException($this->Identifier);
		}

		try{
			$this->RemoveTags();
			$this->AddTags();

			$this->RemoveLocSubjects();
			$this->AddLocSubjects();

			$this->RemoveCollectionMemberships();
			$this->AddCollectionMemberships();

			$this->RemoveGitCommits();
			$this->AddGitCommits();

			$this->RemoveSources();
			$this->AddSources();

			$this->RemoveContributors();
			$this->AddContributors();

			$this->RemoveTocEntries();
			$this->AddTocEntries();

			$this->RemoveEbookPlaceholder();
			$this->AddEbookPlaceholder();

			$this->UpdateSearchRepresentation();

			EbookTag::DeleteUnused();
			LocSubject::DeleteUnused();
			Collection::DeleteUnused();
		}
		catch(Exceptions\ValidationException $ex){
			$error = new Exceptions\EbookInvalidException();
			$error->Add($ex);
			throw $error;
		}

	}

	private function RemoveTags(): void{
		Db::Query('
			delete from EbookTags
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	private function AddTags(): void{
		$parameters = [];

		foreach($this->Tags as $sortOrder => $tag){
			$parameters[] = $this->EbookId;
			$parameters[] = $tag->TagId;
			$parameters[] = $sortOrder;
		}

		Db::MultiInsert('insert ignore into EbookTags (EbookId, TagId, SortOrder) values (?, ?, ?)', $parameters);
	}

	private function RemoveLocSubjects(): void{
		Db::Query('
			delete from EbookLocSubjects
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	private function AddLocSubjects(): void{
		$parameters = [];

		foreach($this->LocSubjects as $sortOrder => $locSubject){
			$parameters[] = $this->EbookId;
			$parameters[] = $locSubject->LocSubjectId;
			$parameters[] = $sortOrder;
		}

		Db::MultiInsert('insert ignore into EbookLocSubjects (EbookId, LocSubjectId, SortOrder) values (?, ?, ?)', $parameters);
	}

	private function RemoveCollectionMemberships(): void{
		Db::Query('
			delete from CollectionEbooks
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	/**
	 * Add this ebook's collection memberships to the database.
	 *
	 * @throws Exceptions\CollectionNotFoundException If a collection no longer exists.
	 */
	private function AddCollectionMemberships(): void{
		$parameters = [];

		foreach($this->CollectionMemberships as $sortOrder => $collectionMembership){
			$collectionMembership->EbookId = $this->EbookId;
			$collectionMembership->CollectionId = $collectionMembership->Collection->CollectionId;
			$collectionMembership->SortOrder = $sortOrder;

			$parameters[] = $collectionMembership->EbookId;
			$parameters[] = $collectionMembership->CollectionId;
			$parameters[] = $collectionMembership->SequenceNumber;
			$parameters[] = $collectionMembership->SortOrder;
			$parameters[] = $collectionMembership->TitleInCollection;
		}

		Db::MultiInsert('insert ignore into CollectionEbooks (EbookId, CollectionId, SequenceNumber, SortOrder, TitleInCollection) values (?, ?, ?, ?, ?)', $parameters);
	}

	private function RemoveGitCommits(): void{
		Db::Query('
			delete from GitCommits
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	/**
	 * @throws Exceptions\GitCommitInvalidException
	 */
	private function AddGitCommits(): void{
		foreach($this->GitCommits as $commit){
			$commit->EbookId = $this->EbookId;
			$commit->Create();
		}
	}

	private function RemoveSources(): void{
		Db::Query('
			delete from EbookSources
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	/**
	 * @throws Exceptions\SourceInvalidException
	 */
	private function AddSources(): void{
		foreach($this->Sources as $sortOrder => $source){
			$source->EbookId = $this->EbookId;
			$source->SortOrder = $sortOrder;
			$source->Create();
		}
	}

	/**
	 * Remove this ebook's credits while preserving shared contributors.
	 */
	private function RemoveContributors(): void{
		Db::Query('
			delete from EbookContributors
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	/**
	 * Save this ebook's contributors and associate their credits with it.
	 *
	 * @throws Exceptions\ContributorInvalidException If a contributor's metadata or credit is invalid.
	 * @throws Exceptions\ContributorExistsException If another contributor already has the same NACOAF URL.
	 */
	private function AddContributors(): void{
		foreach($this->AllContributors as $sortOrder => $contributor){
			$contributor->SortOrder = $sortOrder;
			$isPlaceholder = $this->IsPlaceholder();
			$contributor->Create(copyFromExistingName: $isPlaceholder, matchByNameAfterUrls: !$isPlaceholder && !$contributor->IsPdContributor);
			$contributor->LinkToEbook($this->EbookId);
		}
	}

	private function RemoveTocEntries(): void{
		Db::Query('
			delete from TocEntries
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	private function AddTocEntries(): void{
		if($this->TocEntries !== null){
			$parameters = [];

			foreach($this->TocEntries as $sortOrder => $tocEntry){
				$parameters[] = $this->EbookId;
				$parameters[] = $tocEntry;
				$parameters[] = $sortOrder;
			}

			Db::MultiInsert('insert into TocEntries (EbookId, TocEntry, SortOrder) values (?, ?, ?)', $parameters);
		}
	}

	private function RemoveEbookPlaceholder(): void{
		Db::Query('
			delete from EbookPlaceholders
			where EbookId = ?
		', [$this->EbookId]
		);
	}

	/**
	 * @throws Exceptions\EbookPlaceholderInvalidException
	 */
	private function AddEbookPlaceholder(): void{
		if(isset($this->EbookPlaceholder)){
			$this->EbookPlaceholder->EbookId = $this->EbookId;
			$this->EbookPlaceholder->Create();
		}
	}

	/**
	 * Create or update this `Ebook` in the search database.
	 * @throws Exceptions\CollectionNotFoundException If a collection no longer exists.
	 */
	public function UpdateSearchRepresentation(): void{
		// Get current download counts so that we don't accidentally zero out the count in Manticore if we haven't fetched it before.
		$downloadCounts = Db::Query('
			select DownloadsPast30Days
			from Ebooks
			where EbookId = ?
		', [$this->EbookId])[0] ?? null;

		$searchAuthors = '';
		$searchAuthorSortNames = '';

		foreach($this->Authors as $author){
			// Include the author's display name and the alternate name from ebook metadata.
			$searchAuthors .= $author->Name . ' ';

			if($author->EbookAlternateName !== null){
				$searchAuthors .= $author->EbookAlternateName . ' ';
			}

			$searchAuthorSortNames .= $author->SortName ?? $author->Name . ' ';
		}

		$searchCollections = '';

		foreach($this->CollectionMemberships as $collectionMembership){
			// Include collection names and the ebook's title in that collection so collection searches match either value.
			$searchCollections .= $collectionMembership->Collection->Name . ' ';

			if($collectionMembership->TitleInCollection !== null){
				$searchCollections .= $collectionMembership->TitleInCollection . ' ';
			}
		}

		$searchTocEntries = implode(' ', $this->TocEntries ?? []);

		$searchTags = '';
		$searchTagUrlNames = '';

		foreach($this->Tags as $tag){
			// Include tag names for general tag searches.
			$searchTags .= $tag->Name . ' ';

			// Include normalized tag URL names for exact tag filtering in the search index.
			$searchTagUrlNames .= str_replace('-', ' ', $tag->UrlName) . ' ';
		}

		SearchDb::Query('
			replace into ebooks (
				id,
				Title,
				FullTitle,
				AlternateTitle,
				Authors,
				AuthorSortName,
				Collections,
				TocEntries,
				Tags,
				TagUrlNames,
				IsPlaceholder,
				ReadingEase,
				WordCount,
				DownloadsPast30Days,
				EbookCreatedAt
			)
			values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
				$this->EbookId,
				$this->Title,
				$this->FullTitle ?? '',
				(($this->AlternateTitle ?? '') . ' ' . ($this->ShortTitle ?? '')),
				trim($searchAuthors),
				trim($searchAuthorSortNames),
				trim($searchCollections),
				trim($searchTocEntries),
				trim($searchTags),
				trim($searchTagUrlNames),
				$this->IsPlaceholder(),
				$this->ReadingEase ?? 0,
				$this->WordCount ?? 0,
				$downloadCounts->DownloadsPast30Days ?? $this->DownloadsPast30Days,
				$this->EbookCreatedAt ?? 0
			]);
	}

	/**
	 * Delete this `Ebook` from the search database.
	 */
	private function DeleteSearchRepresentation(): void{
		SearchDb::Query('
			delete from ebooks
			where id = ?', [$this->EbookId]);
	}

	/**
	 * @throws Exceptions\EbookDownloadInvalidException
	 */
	public function AddDownload(?string $ipAddress, ?string $userAgent, ?Enums\EbookDownloadSource $source): void{
		$ebookDownload = new EbookDownload();
		$ebookDownload->EbookId = $this->EbookId;
		$ebookDownload->IpAddress = $ipAddress;
		$ebookDownload->UserAgent = $userAgent;
		$ebookDownload->Source = $source;

		$ebookDownload->Create();
	}

	public function Delete(): void{
		$this->DeleteSearchRepresentation();

		$this->RemoveTags();
		$this->RemoveLocSubjects();
		$this->RemoveCollectionMemberships();
		$this->RemoveGitCommits();
		$this->RemoveSources();
		$this->RemoveContributors();
		$this->RemoveTocEntries();
		$this->RemoveEbookPlaceholder();

		EbookTag::DeleteUnused();
		LocSubject::DeleteUnused();
		Collection::DeleteUnused();

		foreach($this->Projects as $project){
			$project->Delete();
		}

		Db::Query('
			delete
			from Ebooks
			where EbookId = ?
		', [$this->EbookId]);
	}

	// ***********
	// ORM METHODS
	// ***********

	/**
	 * @throws Exceptions\EbookNotFoundException
	 */
	public static function GetByIdentifier(?string $identifier): Ebook{
		if($identifier === null){
			throw new Exceptions\EbookNotFoundException('Invalid identifier: ' . $identifier);
		}

		return Db::Query('
				select *
				from Ebooks
				where Identifier = ?
			', [$identifier], Ebook::class)[0] ?? throw new Exceptions\EbookNotFoundException('Invalid identifier: ' . $identifier);
	}

	/**
	 * @throws Exceptions\EbookNotFoundException
	 */
	public static function GetByIdentifierStartingWith(?string $identifier): Ebook{
		if($identifier === null){
			throw new Exceptions\EbookNotFoundException('Invalid identifier: ' . $identifier);
		}

		return Db::Query('
				select *
				from Ebooks
				where Identifier like concat(?, "%")
			', [$identifier], Ebook::class)[0] ?? throw new Exceptions\EbookNotFoundException('Invalid identifier: ' . $identifier);
	}

	/**
	 * @return array<Ebook>
	 */
	public static function GetAll(): array{
		// Get all ebooks, unsorted.
		return Db::Query('
				select *
				from Ebooks
			', [], Ebook::class);
	}

	/**
	 * @return array<Ebook>
	 */
	public static function GetAllByAuthor(string $urlPath): array{
		if(mb_strpos($urlPath, '_', 0, 'utf-8') === false){
			// Single author.
			return Db::Query('
					select e.*
					from Ebooks e
					inner join EbookContributors ec using (EbookId)
					inner join Contributors con using (ContributorId)
					where ec.MarcRole = "aut"
					    and con.UrlName = ?
					order by e.EbookCreatedAt desc
				', [$urlPath], Ebook::class);
		}
		else{
			// Multiple authors, e.g., `karl-marx_friedrich-engels`.
			$authors = explode('_', $urlPath);

			$params = $authors;
			$params[] = sizeof($authors); // The number of authors in the URL must match the number of `Contributor` records.

			return Db::Query('
					select e.*
					from Ebooks e
					inner join EbookContributors ec using (EbookId)
					inner join Contributors con using (ContributorId)
					where ec.MarcRole = "aut"
					    and con.UrlName in ' . Db::CreateSetSql($authors) . '
					group by e.EbookId
					having count(distinct con.UrlName) = ?
					order by e.EbookCreatedAt desc
				', $params, Ebook::class);
		}
	}

	/**
	 * Get `Ebook`s in a collection.
	 *
	 * Puts `Ebook`s without a `SequenceNumber` at the end of the list, which is more common in a collection with both published and placeholder ebooks.
	 *
	 * @return array<Ebook>
	 */
	public static function GetAllByCollection(int $collectionId): array{
		$ebooks = Db::Query('
				select e.*
				from Ebooks e
				inner join CollectionEbooks ce using (EbookId)
				where ce.CollectionId = ?
				order by ce.SequenceNumber is null, ce.SequenceNumber, isnull(e.EbookCreatedAt), e.EbookCreatedAt asc
				', [$collectionId], Ebook::class);

		return $ebooks;
	}

	/**
	 * Get related `Ebook`s, e.g., in a carousel.
	 *
	 * Does not include `EbookPlaceholder`s, because they're not useful for browsing.
	 *
	 * @return array<Ebook>
	 */
	public static function GetAllByRelated(Ebook $ebook, int $count, ?EbookTag $relatedTag): array{
		if($relatedTag !== null){
			$relatedEbooks = Db::Query('
						select e.*
						from Ebooks e
						inner join EbookTags et using (EbookId)
						where et.TagId = ?
						    and et.EbookId != ?
						    and e.WwwFilesystemPath is not null
						order by rand()
						limit ?
				', [$relatedTag->TagId, $ebook->EbookId, $count], Ebook::class);
		}
		else{
			$relatedEbooks = Db::Query('
						select *
						from Ebooks
						where EbookId != ?
						    and WwwFilesystemPath is not null
						order by rand()
						limit ?
				', [$ebook->EbookId, $count], Ebook::class);
		}

		return $relatedEbooks;
	}

	/**
	 * @return array<Ebook>
	 */
	public static function GetAllByReleaseStatusFilter(Enums\EbookReleaseStatusFilter $releaseStatusFilter): array{
		switch($releaseStatusFilter){
			case Enums\EbookReleaseStatusFilter::Released:
				return Db::Query('
						select *
						from Ebooks
						where WwwFilesystemPath is not null
					', [], Ebook::class);
			case Enums\EbookReleaseStatusFilter::Placeholder:
				return Db::Query('
						select *
						from Ebooks
						where WwwFilesystemPath is null
					', [], Ebook::class);
			case Enums\EbookReleaseStatusFilter::All:
			default:
				return Ebook::GetAll();
		}
	}

	/**
	 * @param array<string> $tags
	 *
	 * @return PaginatedResultsPage<Ebook>
	 *
	 * @throws Exceptions\PageOutOfBoundsException If `$page` is outside of the result bounds.
	 */
	public static function GetAllByFilter(?string $query = null, array $tags = [], ?Enums\EbookSortType $sort = null, int $page = 1, int $perPage = EBOOKS_PER_PAGE, Enums\EbookReleaseStatusFilter $releaseStatusFilter = Enums\EbookReleaseStatusFilter::All): PaginatedResultsPage{
		$query = trim($query ?? '');

		if($page <= 0){
			throw new Exceptions\PageOutOfBoundsException(realPageNumber: 1);
		}

		if($perPage <= 0 || $perPage > RESULTS_MAX_PER_PAGE){
			$perPage = EBOOKS_PER_PAGE;
		}

		if(mb_strlen($query, 'utf-8') > DATABASE_SEARCH_MAXIMUM_QUERY_LENGTH){
			$query = mb_substr($query, 0, DATABASE_SEARCH_MAXIMUM_QUERY_LENGTH, 'utf-8');
		}

		if($query == ''){
			$query = null;
		}

		$limit = $perPage;
		$offset = (($page - 1) * $perPage);
		$joinContributors = '';
		$joinTags = '';
		$params = [];
		$retval = [];

		switch($releaseStatusFilter){
			case Enums\EbookReleaseStatusFilter::Released:
				$whereCondition = 'where e.WwwFilesystemPath is not null';
				break;
			case Enums\EbookReleaseStatusFilter::Placeholder:
				$whereCondition = 'where e.WwwFilesystemPath is null';
				break;
			case Enums\EbookReleaseStatusFilter::All:
			default:
				if($query !== null){
					// If the query is present, show both released and placeholder ebooks.
					$whereCondition = 'where 1=1';
				}
				else{
					// If there is no query, hide placeholder ebooks.
					$whereCondition = 'where e.WwwFilesystemPath is not null';
				}
				break;
		}

		if($sort === null || $sort == Enums\EbookSortType::Default){
			if($query !== null){
				$sort = Enums\EbookSortType::Relevance;
			}
			else{
				$sort = Enums\EbookSortType::Newest;
			}
		}

		$orderBy = 'e.EbookCreatedAt desc';

		if($query === null){
			if($sort == Enums\EbookSortType::AuthorAlpha){
				$joinContributors = 'inner join EbookContributors ec using (EbookId)
					inner join Contributors con using (ContributorId)';
				$whereCondition .= ' and ec.MarcRole = "aut"';
				$orderBy = 'e.WwwFilesystemPath is null, con.SortName, e.EbookCreatedAt desc'; // Put placeholders at the end.
			}
			elseif($sort == Enums\EbookSortType::ReadingEase){
				$orderBy = 'e.ReadingEase desc';
			}
			elseif($sort == Enums\EbookSortType::Length){
				$orderBy = 'e.WwwFilesystemPath is null, e.WordCount'; // Put placeholders at the end.
			}
			elseif($sort == Enums\EbookSortType::Popularity){
				$orderBy = 'e.DownloadsPast30Days desc, e.EbookCreatedAt desc';
			}

			if(sizeof($tags) > 0 && !in_array('all', $tags)){ // 0 tags means "all ebooks".
				$joinTags = 'inner join EbookTags et using (EbookId)
						inner join Tags t using (TagId)';
				$whereCondition .= ' and t.UrlName in ' . Db::CreateSetSql($tags) . ' ';
				$params = $tags;
			}

			$ebooksCount = Db::QueryInt('
					select count(distinct e.EbookId)
					from Ebooks e
					' . $joinContributors . '
					' . $joinTags . '
					' . $whereCondition . '
					', $params);
			$totalPages = (int)ceil($ebooksCount / $perPage);

			if($totalPages > 0 && $page > $totalPages){
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: $totalPages);
			}

			$params[] = $limit;
			$params[] = $offset;

			$ebooks = Db::Query('
					select distinct e.*
					from Ebooks e
					' . $joinContributors . '
					' . $joinTags . '
					' . $whereCondition . '
					order by ' . $orderBy . '
					limit ?
					offset ?', $params, Ebook::class);

			$retval = new PaginatedResultsPage($ebooks, $page, $ebooksCount, $perPage);
		}
		else{
			$searchWhereCondition = '1=1';
			$searchParams = [];

			switch($releaseStatusFilter){
				case Enums\EbookReleaseStatusFilter::Released:
					$searchWhereCondition .= ' and IsPlaceholder = 0';
					break;
				case Enums\EbookReleaseStatusFilter::Placeholder:
					$searchWhereCondition .= ' and IsPlaceholder = 1';
					break;
				case Enums\EbookReleaseStatusFilter::All:
				default:
					// If sorting search results by release metadata, show only released ebooks.
					if(in_array($sort, [Enums\EbookSortType::Newest, Enums\EbookSortType::ReadingEase, Enums\EbookSortType::Length, Enums\EbookSortType::Popularity], true)){
						$searchWhereCondition .= ' and IsPlaceholder = 0';
					}
					break;
			}

			$searchWhereCondition .= ' and match(?)';
			$matchParamIndex = sizeof($searchParams);

			if(sizeof($tags) > 0 && !in_array('all', $tags)){
				$tagQueries = [];

				foreach($tags as $tag){
					$tag = trim(str_replace('-', ' ', $tag));
					$tagQueries[] = '"' . SearchDb::EscapeMatch($tag) . '"';
				}

				$query = '(' . implode(' | ', $tagQueries) . ') ' . $query;
			}

			$searchParams[] = $query;

			$searchOrderBy = 'EbookCreatedAt desc';

			if($sort == Enums\EbookSortType::Relevance){
				$searchOrderBy = 'weight() desc, EbookCreatedAt desc';
			}
			elseif($sort == Enums\EbookSortType::AuthorAlpha){
				$searchOrderBy = 'IsPlaceholder asc, AuthorSortName asc, EbookCreatedAt desc';
			}
			elseif($sort == Enums\EbookSortType::ReadingEase){
				$searchOrderBy = 'ReadingEase desc';
			}
			elseif($sort == Enums\EbookSortType::Length){
				$searchOrderBy = 'WordCount asc';
			}
			elseif($sort == Enums\EbookSortType::Popularity){
				// Placeholders sort at the end because their download count and publication timestamp are both `0`.
				$searchOrderBy = 'DownloadsPast30Days desc, EbookCreatedAt desc';
			}

			$searchParams[] = $limit;
			$searchParams[] = $offset;

			$maxMatches = $offset + $limit;

			if($maxMatches > DATABASE_SEARCH_MAXIMUM_MATCHES){
				// Determine the real last page without sending an unsupported `max_matches` value to Manticore.
				array_pop($searchParams);
				array_pop($searchParams);
				$ebooksCount = SearchDb::QueryMatch('select count(*) as Count from ebooks where ' . $searchWhereCondition, $searchParams, $matchParamIndex)[0]->count ?? 0;
				$totalPages = (int)ceil($ebooksCount / $perPage);
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: max(1, $totalPages));
			}

			$result = SearchDb::QueryMatch('select id from ebooks where ' . $searchWhereCondition . ' order by ' . $searchOrderBy . ' limit ? offset ? option max_matches=' . $maxMatches . ', field_weights=(Title=' . EBOOK_SEARCH_WEIGHT_TITLE . ',FullTitle=' . EBOOK_SEARCH_WEIGHT_TITLE . ',AlternateTitle=' . EBOOK_SEARCH_WEIGHT_TITLE . ',Authors=' . EBOOK_SEARCH_WEIGHT_AUTHORS . ',Collections=' . EBOOK_SEARCH_WEIGHT_COLLECTIONS . ',TocEntries=' . EBOOK_SEARCH_WEIGHT_TOC_ENTRIES . ')', $searchParams, $matchParamIndex);

			// Try to get the total matches from built-in metadata instead of running a second resource-intensive query.
			$ebooksCount = SearchDb::GetLastQueryTotalResultCount();

			if($ebooksCount === null){
				// Exact number of total matches not found, calculate it using a separate query.
				array_pop($searchParams);
				array_pop($searchParams);
				$ebooksCount = SearchDb::QueryMatch('select count(*) as Count from ebooks where ' . $searchWhereCondition, $searchParams, $matchParamIndex)[0]->count ?? 0;
			}

			$totalPages = (int)ceil($ebooksCount / $perPage);

			if($totalPages > 0 && $page > $totalPages){
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: $totalPages);
			}

			if($ebooksCount == 0){
				return new PaginatedResultsPage([], $page, 0, $perPage);
			}

			if(sizeof($result) == 0){
				return new PaginatedResultsPage([], $page, $ebooksCount, $perPage);
			}

			$ids = '';

			foreach($result as $row){
				$ids .= $row->id . ',';
			}

			$ids = rtrim($ids, ',');

			// `find_in_set()` allows us to order the resultset from MariaDB in the same order that it came from Manticore.
			$ebooks = Db::Query('
					select e.*
					from Ebooks e
					where e.EbookId in (' . $ids . ')
					order by find_in_set(e.EbookId, "' . $ids . '")'
				, [], Ebook::class);

			$retval = new PaginatedResultsPage($ebooks, $page, $ebooksCount, $perPage);
		}

		return $retval;
	}

	/**
	 * @return PaginatedResultsPage<Ebook>
	 *
	 * @throws Exceptions\PageOutOfBoundsException If `$page` is outside of the result bounds.
	 */
	public static function GetPlaceholdersPage(int $page, int $perPage): PaginatedResultsPage{
		if($page <= 0){
			throw new Exceptions\PageOutOfBoundsException(realPageNumber: 1);
		}

		if($perPage <= 0 || $perPage > RESULTS_MAX_PER_PAGE){
			$perPage = 50;
		}

		$offset = (($page - 1) * $perPage);

		$ebookPlaceholders = Db::Query('
				select sql_calc_found_rows Ebooks.*
				from Ebooks inner join EbookPlaceholders using (EbookId)
				order by Ebooks.CreatedAt desc
				limit ?
				offset ?
			', [$perPage, $offset], Ebook::class);

		$count = Db::QueryInt('select found_rows()');
		$totalPages = (int)ceil($count / $perPage);

		if($totalPages > 0 && $page > $totalPages){
			throw new Exceptions\PageOutOfBoundsException(realPageNumber: $totalPages);
		}

		return new PaginatedResultsPage($ebookPlaceholders, $page, $count, $perPage);
	}

	/**
	 * Queries for `Ebook`s on the wanted list for a given `EbookPlaceholderDifficulty`.
	 *
	 * @return array<Ebook>
	 */
	public static function GetByIsWantedAndDifficulty(Enums\EbookPlaceholderDifficulty $difficulty): array{
		return Db::Query('
				select Ebooks.*
				from Ebooks inner join EbookPlaceholders using (EbookId)
				where EbookPlaceholders.IsWanted = true and
					EbookPlaceholders.IsInProgress = false and
					EbookPlaceholders.Difficulty = ? and
					(
						EbookPlaceholders.YearPublished is null
						or
						EbookPlaceholders.YearPublished <= ?
					)
				order by Ebooks.CreatedAt asc
			', [$difficulty, PD_YEAR], Ebook::class);

	}

	/**
	 * @return array<string, int> An array with keys like `Y-m` and values of the total number of ebooks released on that month.
	 */
	public static function GetReleaseCountByMonth(DateTimeImmutable $from, DateTimeImmutable $to): array{
		if($from > $to){
			[$from, $to] = [$to, $from];
		}

		$ebookReleasedQueryFrom = $from->modify('first day of this month')->setTime(0, 0);
		$ebookReleasedQueryTo = $to->add(new DateInterval('P1D'))->setTime(0, 0);
		$ebookReleasedQueryToMonth = $to->modify('first day of this month')->setTime(0, 0);

		$result = Db::Query('
			with recursive Months as (
				select cast(? as date) as Month
				union all
				select cast(date_add(Month, interval 1 month) as date)
				from Months
				where Month < ?
			)
			select
				date_format(Months.Month, "%Y-%m") as Month,
				count(Ebooks.EbookId) as EbookCount
			from Months
			left join Ebooks on
				Ebooks.EbookCreatedAt >= Months.Month
				and Ebooks.EbookCreatedAt < date_add(Months.Month, interval 1 month)
				and Ebooks.EbookCreatedAt >= ?
				and Ebooks.EbookCreatedAt < ?
			group by Months.Month
			order by Months.Month
		', [$ebookReleasedQueryFrom, $ebookReleasedQueryToMonth, $from, $ebookReleasedQueryTo]);

		$output = [];
		foreach($result as $row){
			$output[$row->Month] = $row->EbookCount;
		}

		return $output;
	}

	public static function GetEbookCreatedAfterCount(DateTimeImmutable $timestamp): int{
		return Db::QueryInt('select count(*) from Ebooks where EbookCreatedAt >= ?', [$timestamp]);
	}
}
