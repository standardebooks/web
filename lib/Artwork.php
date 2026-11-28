<?
use Safe\DateTimeImmutable;

use function Safe\copy;
use function Safe\exec;
use function Safe\getimagesize;
use function Safe\glob;
use function Safe\mkdir;
use function Safe\parse_url;
use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\rmdir;
use function Safe\unlink;

final class Artwork{
	use Traits\PropertyFromRequest;

	public int $ArtworkId;
	public string $Name = '';
	public int $ContributorId;
	public ?int $CompletedYear = null;
	public bool $CompletedYearIsCirca = false;
	public DateTimeImmutable $CreatedAt;
	public DateTimeImmutable $UpdatedAt;
	public ?int $EbookId = null;
	public ?int $SubmitterUserId = null;
	public ?int $ReviewerUserId = null;
	public ?string $MuseumUrl = null;
	public ?int $PublicationYear = null;
	public ?string $PublicationYearPageUrl = null;
	public ?string $CopyrightPageUrl = null;
	public ?string $ArtworkPageUrl = null;
	public bool $IsPublishedInUs = false;
	public Enums\ImageMimeType $MimeType;
	public Enums\ArtworkStatusType $Status = Enums\ArtworkStatusType::Unverified;
	public bool $IsAutoReviewed = false;

	public string $UrlName{
		get{
			if(!isset($this->UrlName)){
				if($this->Name == ''){
					$this->UrlName = '';
				}
				else{
					$this->UrlName = Formatter::MakeUrlSafe($this->Name);
				}
			}

			return $this->UrlName;
		}
	}

	public Artist $Artist{
		/**
		 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
		 */
		get{
			if(!isset($this->Artist) && isset($this->ContributorId)){
				$this->Artist = Artist::Get($this->ContributorId);
			}
			elseif(!isset($this->ContributorId) && !isset($this->Artist)){
				$this->Artist = new Artist();
			}

			return $this->Artist;
		}
	}

	public string $Url{
		/**
		 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
		 */
		get{
			return '/artworks/' . $this->Artist->UrlName . '/' . $this->UrlName;
		}
	}

	public string $EditUrl{
		/**
		 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
		 */
		get{
			return $this->Url . '/edit';
		}
	}

	/** @var array<ArtworkTag> $Tags */
	public array $Tags{
		get{
			if(!isset($this->Tags)){
				if(isset($this->ArtworkId)){
					$this->Tags = Db::Query('
							select t.*
							from Tags t
							inner join ArtworkTags at using (TagId)
							where ArtworkId = ?
						', [$this->ArtworkId], ArtworkTag::class);
				}
				else{
					$this->Tags = [];
				}
			}

			return $this->Tags;
		}

		/** @param null|string|array<ArtworkTag> $value */
		set(null|string|array $value){
			if(is_array($value)){
				$this->Tags = $value;
			}
			else{
				$value = trim($value ?? '');

				if($value === ''){
					$this->Tags = [];
				}
				else{
					$tags = array_map('trim', explode(',', $value));
					$tags = array_values(array_filter($tags));
					$tags = array_unique($tags);

					$this->Tags = array_map(function (string $name): ArtworkTag{
						$tag = new ArtworkTag();
						$tag->Name = $name;
						return $tag;
					}, $tags);
				}
			}
		}
	}

	public ?Ebook $Ebook = null{
		/**
		 * Return the linked `Ebook`, or `null` if there isn't one.
		 */
		get{
			if(!isset($this->Ebook) && $this->EbookId !== null){
				try{
					$this->Ebook = Ebook::Get($this->EbookId);
				}
				catch(Exceptions\EbookNotFoundException){
					return null;
				}
			}

			return $this->Ebook;
		}
	}

	public ?Museum $Museum = null{
		get{
			if(!isset($this->Museum)){
				try{
					$this->Museum = Museum::GetByUrl($this->MuseumUrl);
				}
				catch(Exceptions\MuseumNotFoundException | Exceptions\UrlInvalidException){
					$this->Museum = null;
				}
			}

			return $this->Museum;
		}
	}

	public ?User $Submitter = null{
		get{
			if(!isset($this->Submitter)){
				try{
					$this->Submitter = User::Get($this->SubmitterUserId);
				}
				catch(Exceptions\UserNotFoundException){
					$this->Submitter = null;
				}
			}

			return $this->Submitter;
		}
	}

	public ?User $Reviewer = null{
		get{
			if(!isset($this->Reviewer)){
				try{
					$this->Reviewer = User::Get($this->ReviewerUserId);
				}
				catch(Exceptions\UserNotFoundException){
					$this->Reviewer = null;
				}
			}

			return $this->Reviewer;
		}
	}

	public string $ImageUrl{
		/** @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be resolved. */
		get{
			if(!isset($this->ArtworkId) || !isset($this->MimeType)){
				throw new Exceptions\ArtworkNotFoundException();
			}

			return ARTWORK_IMAGES_UPLOAD_PATH . '/' . $this->ArtworkId . $this->MimeType->GetFileExtension() . '?ts=' . $this->UpdatedAt->getTimestamp();
		}
	}

	public string $ThumbUrl{
		/** @throws Exceptions\ArtworkNotFoundException If the artwork has no ID. */
		get{
			if(!isset($this->ArtworkId)){
				throw new Exceptions\ArtworkNotFoundException();
			}

			return ARTWORK_IMAGES_UPLOAD_PATH . '/' . $this->ArtworkId . '-thumb.jpg' . '?ts=' . $this->UpdatedAt->getTimestamp();
		}
	}

	public string $Thumb2xUrl{
		/** @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be found. */
		get{
			if(!isset($this->ArtworkId)){
				throw new Exceptions\ArtworkNotFoundException();
			}

			return ARTWORK_IMAGES_UPLOAD_PATH . '/' . $this->ArtworkId . '-thumb@2x.jpg' . '?ts=' . $this->UpdatedAt->getTimestamp();
		}
	}

	public string $ImageFsPath{
		/** @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be found. */
		get{
			return WEB_ROOT . preg_replace('/\?[^\?]*$/ius', '', $this->ImageUrl);
		}
	}

	public string $ThumbFsPath{
		/** @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be found. */
		get{
			return WEB_ROOT . preg_replace('/\?[^\?]*$/ius', '', $this->ThumbUrl);
		}
	}

	public string $Thumb2xFsPath{
		/** @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be found. */
		get{
			return WEB_ROOT . preg_replace('/\?[^\?]*$/ius', '', $this->Thumb2xUrl);
		}
	}

	public private(set) string $Dimensions{
		get{
			if(!isset($this->Dimensions)){
				$this->Dimensions = '';
				try{
					list($imageWidth, $imageHeight) = (@getimagesize($this->ImageFsPath) ?? throw new \Exception());
					if($imageWidth && $imageHeight){
						$this->Dimensions = number_format($imageWidth) . ' × ' . number_format($imageHeight);
					}
				}
				catch(Exception){
					// Image doesn't exist, return a blank string.
				}
			}

			return $this->Dimensions;
		}
	}

	public ?Markdown $Exception = null{
		set(string|Markdown|null $value){
			$this->Exception = $value === null ? null : new Markdown($value);
		}
	}

	public ?Markdown $Notes = null{
		set(string|Markdown|null $value){
			$this->Notes = $value === null ? null : new Markdown($value);
		}
	}


	// *******
	// METHODS
	// *******

	public function CanBeEditedBy(?User $user): bool{
		if($user === null){
			return false;
		}

		if($user->Benefits->IsArtworkAdmin){
			// Admins can edit all artwork.
			return true;
		}

		if(($user->Benefits->CanReviewArtwork || $user->UserId == $this->SubmitterUserId) && ($this->Status == Enums\ArtworkStatusType::Unverified || $this->Status == Enums\ArtworkStatusType::Declined)){
			// Editors can edit an artwork, and submitters can edit their own artwork, if it's not yet approved.
			return true;
		}

		return false;
	}

	public function CanStatusBeChangedBy(?User $user): bool{
		if($user === null){
			return false;
		}

		if($user->Benefits->IsArtworkAdmin){
			// Admins can change the status of all artwork.
			return true;
		}

		if($user->Benefits->CanReviewArtwork && $user->UserId != $this->SubmitterUserId && ($this->Status == Enums\ArtworkStatusType::Unverified || $this->Status == Enums\ArtworkStatusType::Declined)){
			// Editors can change the status of artwork they did not submit themselves, and that is not yet approved.
			return true;
		}

		return false;
	}

	public function CanEbookUrlBeChangedBy(?User $user): bool{
		if($user === null){
			return false;
		}

		if($user->Benefits->CanReviewArtwork || $user->Benefits->IsArtworkAdmin){
			// Admins and editors can change the file system path of all artwork.
			return true;
		}

		return false;
	}

	/**
	 * @throws Exceptions\ArtworkInvalidException
	 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
	 */
	protected function Validate(?string $imagePath = null, bool $isImageRequired = true): void{
		$thisYear = intval(NOW->format('Y'));
		$error = new Exceptions\ArtworkInvalidException();

		try{
			$this->Artist->Validate();
		}
		catch(Exceptions\ValidationException $ex){
			$error->Add($ex);
		}

		if($this->Exception == ''){
			$this->Exception = null;
		}

		if($this->Notes == ''){
			$this->Notes = null;
		}

		$this->Name = trim($this->Name);

		if($this->Name == ''){
			$error->Add(new Exceptions\ArtworkNameRequiredException());
		}

		if(mb_strlen($this->Name, 'utf-8') > ARTWORK_MAX_STRING_LENGTH){
			$error->Add(new Exceptions\StringTooLongException('Artwork Name'));
		}

		if(isset($this->CompletedYear) && ($this->CompletedYear <= 0 || $this->CompletedYear > $thisYear)){
			$error->Add(new Exceptions\CompletedYearInvalidException());
		}

		if($this->CompletedYear === null && $this->CompletedYearIsCirca){
			$this->CompletedYearIsCirca = false;
		}

		if(isset($this->PublicationYear) && ($this->PublicationYear <= 0 || $this->PublicationYear > $thisYear)){
			$error->Add(new Exceptions\PublicationYearInvalidException());
		}

		if(sizeof($this->Tags) == 0){
			$error->Add(new Exceptions\TagsRequiredException());
		}

		if(sizeof($this->Tags) > ARTWORK_MAX_TAGS){
			$error->Add(new Exceptions\TooManyTagsException());
		}

		foreach($this->Tags as $tag){
			try{
				$tag->Validate();
			}
			catch(Exceptions\ValidationException $ex){
				$error->Add($ex);
			}
		}

		$this->MuseumUrl = trim($this->MuseumUrl ?? '');

		if($this->MuseumUrl != ''){
			if(strlen($this->MuseumUrl) > ARTWORK_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Link to an approved museum page'));
			}

			try{
				$this->Museum = Museum::GetByUrl($this->MuseumUrl);
				$this->MuseumUrl = Museum::NormalizeUrl($this->MuseumUrl);
			}
			catch(Exceptions\MuseumNotFoundException | Exceptions\UrlInvalidException $ex){
				$error->Add($ex);
			}
		}
		else{
			$this->MuseumUrl = null;
		}

		$this->PublicationYearPageUrl = trim($this->PublicationYearPageUrl ?? '');

		if($this->PublicationYearPageUrl != ''){
			if(strlen($this->PublicationYearPageUrl) > ARTWORK_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Link to page with year of publication'));
			}

			if(filter_var($this->PublicationYearPageUrl, FILTER_VALIDATE_URL) === false){
				$error->Add(new Exceptions\PublicationYearPageUrlInvalidException());
			}
			else{
				try{
					$this->PublicationYearPageUrl = Artwork::NormalizePageScanUrl($this->PublicationYearPageUrl);
				}
				catch(Exceptions\UrlInvalidException $ex){
					$error->Add($ex);
				}
			}
		}
		else{
			$this->PublicationYearPageUrl = null;
		}

		$this->CopyrightPageUrl = trim($this->CopyrightPageUrl ?? '');

		if($this->CopyrightPageUrl != ''){
			if(strlen($this->CopyrightPageUrl) > ARTWORK_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Link to page with copyright details'));
			}

			if(filter_var($this->CopyrightPageUrl, FILTER_VALIDATE_URL) === false){
				$error->Add(new Exceptions\CopyrightPageUrlInvalidException());
			}
			else{
				try{
					$this->CopyrightPageUrl = Artwork::NormalizePageScanUrl($this->CopyrightPageUrl);
				}
				catch(Exceptions\UrlInvalidException $ex){
					$error->Add($ex);
				}
			}
		}
		else{
			$this->CopyrightPageUrl = null;
		}

		$this->ArtworkPageUrl = trim($this->ArtworkPageUrl ?? '');

		if($this->ArtworkPageUrl != ''){
			if(strlen($this->ArtworkPageUrl) > ARTWORK_MAX_STRING_LENGTH){
				$error->Add(new Exceptions\StringTooLongException('Link to page with artwork'));
			}

			if(filter_var($this->ArtworkPageUrl, FILTER_VALIDATE_URL) === false){
				$error->Add(new Exceptions\ArtworkPageUrlInvalidException());
			}
			else{
				try{
					$this->ArtworkPageUrl = Artwork::NormalizePageScanUrl($this->ArtworkPageUrl);
				}
				catch(Exceptions\UrlInvalidException $ex){
					$error->Add($ex);
				}
			}
		}
		else{
			$this->ArtworkPageUrl = null;
		}

		$hasMuseumProof = $this->MuseumUrl !== null;
		$hasBookProof = $this->PublicationYear !== null && $this->PublicationYearPageUrl !== null && $this->ArtworkPageUrl !== null;

		if(!$hasMuseumProof && !$hasBookProof && $this->Exception === null){
			$error->Add(new Exceptions\MissingPdProofException());
		}

		if(isset($this->EbookId)){
			try{
				Ebook::Get($this->EbookId);

				// Ebook found, continue.

				// Is this `Ebook` URL already attached to a different `Artwork`?
				if(isset($this->ArtworkId)){
					$exists = Db::QueryBool('select exists (select * from Artworks where EbookId = ? and ArtworkId != ?)', [$this->EbookId, $this->ArtworkId]);
				}
				else{
					$exists = Db::QueryBool('select exists (select * from Artworks where EbookId = ?)', [$this->EbookId]);
				}

				if($exists){
					$error->Add(new Exceptions\ArtworkAssignedException());
				}
			}
			catch(Exceptions\EbookNotFoundException){
				// Ebook not found, error!
				$error->Add(new Exceptions\EbookNotFoundException('Couldn’t find ebook #' . $this->EbookId));
			}
		}

		// Check for existing `Artwork` objects with the same URL but different `ArtworkId`s.
		if(isset($this->ArtworkId)){
			try{
				$artwork = Artwork::GetByUrl($this->Artist->UrlName, $this->UrlName);
				if($artwork->ArtworkId != $this->ArtworkId){
					$error->Add(new Exceptions\ArtworkExistsException());
				}
			}
			catch(Exceptions\ArtworkNotFoundException){
				// Pass.
			}
		}

		if($isImageRequired || $imagePath !== null){
			if($imagePath === null){
				$error->Add(new Exceptions\ImageUploadInvalidException('An image is required.'));
			}
			else{
				$isImageMimeTypeValid = true;
				try{
					$this->MimeType = Enums\ImageMimeType::FromFile($imagePath) ?? throw new Exceptions\MimeTypeInvalidException();
				}
				catch(Exceptions\MimeTypeInvalidException $ex){
					$error->Add($ex);
					$isImageMimeTypeValid = false;
				}

				if(!is_writable(WEB_ROOT . ARTWORK_IMAGES_UPLOAD_PATH)){
					$error->Add(new Exceptions\ImageUploadInvalidException('Upload path not writable.'));
				}

				if($isImageMimeTypeValid){
					// Check for minimum dimensions.
					try{
						list($imageWidth, $imageHeight) = (@getimagesize($imagePath) ?? throw new \Exception());
						if(!$imageWidth || !$imageHeight || $imageWidth < ARTWORK_IMAGE_MINIMUM_WIDTH || $imageHeight < ARTWORK_IMAGE_MINIMUM_HEIGHT){
							$error->Add(new Exceptions\ArtworkImageDimensionsTooSmallException());
						}
					}
					catch(\Exception){
						$error->Add(new Exceptions\ImageUploadInvalidException());
					}
				}
			}
		}


		if($error->HasExceptions){
			throw $error;
		}
	}

	public function ImplodeTags(): string{
		$tags = $this->Tags;
		$tags = array_column($tags, 'Name');
		return trim(implode(', ', $tags));
	}

	/**
	 * Updates an artwork from `Unverified` status to `Approved` if the artwork has a valid `MuseumUrl` and the page contents of that URL contain the museum’s `LicenseXPath`.
	 */
	public function ApproveByMuseumUrl(): void{
		if($this->Status != Enums\ArtworkStatusType::Unverified){
			return;
		}

		if(!isset($this->MuseumUrl)){
			return;
		}

		try{
			$this->MuseumUrl = Museum::NormalizeUrl($this->MuseumUrl);
			$this->Museum = Museum::GetByUrl($this->MuseumUrl);
		}
		catch(Exceptions\MuseumNotFoundException | Exceptions\UrlInvalidException){
			return;
		}

		if(!isset($this->Museum->LicenseXPath)){
			return;
		}

		$curl = new HttpRequest();
		try{
			$response = $curl->Execute(Enums\HttpMethod::Get, $this->MuseumUrl, followRedirects: false);
		}
		catch(Exceptions\HttpRequestException){
			return;
		}

		if($response->HttpCode != Enums\HttpCode::Ok){
			return;
		}

		// Keep HTML elements outside the default namespace so license XPath expressions match them.
		$dom = @Dom\HTMLDocument::createFromString($response->Body, Dom\HTML_NO_DEFAULT_NS);
		$xpath = new Dom\XPath($dom);

		if($xpath->evaluate($this->Museum->LicenseXPath)){
			$this->Status = Enums\ArtworkStatusType::Approved;
			$this->ReviewerUserId = null;
			$this->Reviewer = null;
			$this->IsAutoReviewed = true;
		}
	}

	/**
	 * @throws Exceptions\UrlInvalidException
	 * @throws Exceptions\PageScanUrlInvalidException
	 */
	public static function NormalizePageScanUrl(string $url): string{
		$outputUrl = $url;

		// Before we start, replace global Google TLDs like `google.ca` with `google.com`.
		$url = preg_replace('|^(https://[^/]+?\.google)\.[^/]+/|ius', '\1.com/', $url);

		try{
			$parsedUrl = parse_url($url);
		}
		catch(Exception){
			throw new Exceptions\UrlInvalidException($url);
		}

		if(!is_array($parsedUrl)){
			throw new Exceptions\UrlInvalidException($url);
		}

		if(stripos($parsedUrl['host'], 'hathitrust.org') !== false){
			$exampleUrl = 'https://babel.hathitrust.org/cgi/pt?id=hvd.32044034383265&seq=13';

			if($parsedUrl['host'] != 'babel.hathitrust.org'){
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			if($parsedUrl['path'] != '/cgi/pt'){
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			parse_str($parsedUrl['query'] ?? '', $vars);

			if(!isset($vars['id']) || !isset($vars['seq']) || is_array($vars['id']) || is_array($vars['seq'])){
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			$outputUrl = 'https://' . $parsedUrl['host'] . $parsedUrl['path'] . '?id=' . $vars['id'] . '&view=1up&seq=' . $vars['seq'];

			return $outputUrl;
		}

		if(stripos($parsedUrl['host'], 'archive.org') !== false){
			$exampleUrl = 'https://archive.org/details/royalacademypict1902roya/page/n9/mode/1up';

			if($parsedUrl['host'] != 'archive.org'){
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			// If we're missing the view mode, append it.
			if(preg_match('|^/details/[^/]+?/page/[^/]+$|ius', $parsedUrl['path'])){
				$parsedUrl['path'] = $parsedUrl['path'] . '/mode/1up';
			}

			// Internet Archive URLs may have both a book ID and collection ID, like <https://archive.org/details/TheStrandMagazineAnIllustratedMonthly/TheStrandMagazine1914bVol.XlviiiJul-dec/page/n254/mode/1up>.
			// The `/page/<number>` portion of the URL may also be missing if we're on page 1 (like the cover).
			if(!preg_match('|^/details/[^/]+?(/[^/]+?)?(/page/[^/]+)?/mode/1up$|ius', $parsedUrl['path'])){
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			$outputUrl = 'https://' . $parsedUrl['host'] . $parsedUrl['path'];

			return $outputUrl;
		}

		if(stripos($parsedUrl['host'], 'google.com') !== false){
			// Old style: <https://books.google.com/books?id=mZpAAAAAYAAJ&pg=PA70-IA2>.
			// New style: <https://www.google.com/books/edition/_/mZpAAAAAYAAJ?gbpv=1&pg=PA70-IA2>.

			$exampleUrl = 'https://www.google.com/books/edition/_/mZpAAAAAYAAJ?gbpv=1&pg=PA70-IA2';

			if($parsedUrl['host'] == 'books.google.com'){
				// Old style, convert to new style.

				if($parsedUrl['path'] != '/books'){
					throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
				}

				parse_str($parsedUrl['query'] ?? '', $vars);

				if(!isset($vars['id']) || !isset($vars['pg']) || is_array($vars['id']) || is_array($vars['pg'])){
					throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
				}

				$outputUrl = 'https://www.google.com/books/edition/_/' . $vars['id'] . '?gbpv=1&pg=' . $vars['pg'];
			}
			elseif($parsedUrl['host'] == 'www.google.com'){
				// New style.

				if(!preg_match('|^/books/edition/[^/]+/[^/]+$|ius', $parsedUrl['path'])){
					throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
				}

				preg_match('|^/books/edition/[^/]+/([^/]+)$|ius', $parsedUrl['path'], $matches);
				$id = $matches[1] ?? '';

				parse_str($parsedUrl['query'] ?? '', $vars);

				if(!isset($vars['gbpv']) || $vars['gbpv'] !== '1' || !isset($vars['pg']) || is_array($vars['pg'])){
					throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
				}

				$outputUrl = 'https://' . $parsedUrl['host'] . '/books/edition/_/' . $id . '?gbpv=' . $vars['gbpv'] . '&pg=' . $vars['pg'];
			}
			else{
				throw new Exceptions\PageScanUrlInvalidException($url, $exampleUrl);
			}

			return $outputUrl;
		}

		return $outputUrl;
	}

	/**
	 * @throws Exceptions\ImageUploadInvalidException
	 * @throws Exceptions\ArtworkNotFoundException If the `Artwork` can't be found.
	 */
	private function WriteImageAndThumbnails(string $imagePath): void{
		try{
			$tempDirectory = UploadTempDirectory::GetPath() . '/' . uniqid('artwork-', true);
		}
		catch(Exceptions\TempDirectoryException){
			throw new Exceptions\ImageUploadInvalidException('Failed to generate thumbnail.');
		}

		$destinationPaths = [$this->ImageFsPath, $this->ThumbFsPath, $this->Thumb2xFsPath];
		$filesWereInstalled = false;

		try{
			mkdir($tempDirectory);
			$tempPaths = [
				$tempDirectory . '/image' . $this->MimeType->GetFileExtension(),
				$tempDirectory . '/thumbnail.jpg',
				$tempDirectory . '/thumbnail@2x.jpg',
			];

			copy($imagePath, $tempPaths[0]);
			exec('exiftool -quiet -overwrite_original -all= -tagsfromfile @ -orientation ' . escapeshellarg($tempPaths[0]));

			// Generate the thumbnails.
			$image = new Image($imagePath);
			$image->Resize($tempPaths[1], ARTWORK_THUMBNAIL_WIDTH, ARTWORK_THUMBNAIL_HEIGHT);
			$image->Resize($tempPaths[2], ARTWORK_THUMBNAIL_WIDTH * 2, ARTWORK_THUMBNAIL_HEIGHT * 2);

			// Preserve the existing files so that a failed save can restore them.
			foreach($destinationPaths as $key => $destinationPath){
				if(is_file($destinationPath)){
					copy($destinationPath, $tempDirectory . '/backup-' . $key);
				}
			}

			$filesWereInstalled = true;
			foreach($tempPaths as $key => $tempPath){
				copy($tempPath, $destinationPaths[$key]);
			}
		}
		catch(\Safe\Exceptions\ExecException | \Safe\Exceptions\FilesystemException | Exceptions\ImageOperationFailedException){
			if($filesWereInstalled){
				foreach($destinationPaths as $key => $destinationPath){
					try{
						$backupPath = $tempDirectory . '/backup-' . $key;
						if(is_file($backupPath)){
							copy($backupPath, $destinationPath);
						}
						elseif(is_file($destinationPath)){
							@unlink($destinationPath);
						}
					}
					catch(\Safe\Exceptions\FilesystemException){
						// Preserve the original exception.
					}
				}
			}

			throw new Exceptions\ImageUploadInvalidException('Failed to generate thumbnail.');
		}
		finally{
			try{
				$tempFiles = glob($tempDirectory . '/*');
			}
			catch(\Safe\Exceptions\FilesystemException){
				$tempFiles = [];
			}

			foreach($tempFiles as $tempFile){
				try{
					@unlink($tempFile);
				}
				catch(\Safe\Exceptions\FilesystemException){
					// Pass.
				}
			}

			if(is_dir($tempDirectory)){
				try{
					@rmdir($tempDirectory);
				}
				catch(\Safe\Exceptions\FilesystemException){
					// Pass.
				}
			}
		}
	}

	/**
	 * @throws Exceptions\ArtworkInvalidException
	 * @throws Exceptions\ArtworkTagInvalidException
	 * @throws Exceptions\ContributorInvalidException If the artist metadata is invalid.
	 * @throws Exceptions\ContributorExistsException If the artist has a conflicting NACOAF URL.
	 * @throws Exceptions\ImageUploadInvalidException
	 * @throws Exceptions\ArtworkExistsException
	 * @throws Exceptions\ContributorNotFoundException
	 */
	public function Create(?string $imagePath = null): void{
		$this->Validate($imagePath, true);

		// Do we already have an `Artwork` with the same URL?
		$doesArtworkExist = Db::QueryBool('select exists(
							select *
							from Artworks
							inner join Contributors using (ContributorId)
							where Artworks.UrlName = ? and Contributors.UrlName = ?
						)', [$this->UrlName, $this->Artist->UrlName]);

		if($doesArtworkExist){
			throw new Exceptions\ArtworkExistsException();
		}

		$this->CreatedAt = NOW;
		$this->UpdatedAt = NOW;

		$submittedArtist = clone $this->Artist;
		try{
			Db::Transaction(function() use ($imagePath, $submittedArtist): void{
				// Restore the submitted artist after any rolled-back attempt.
				$this->Artist = clone $submittedArtist;

				$tags = [];
				foreach($this->Tags as $artworkTag){
					$tags[] = ArtworkTag::GetOrCreate($artworkTag);
				}
				$this->Tags = $tags;

				$this->Artist = Artist::GetOrCreate($this->Artist);

				$this->ContributorId = $this->Artist->ContributorId;

				$this->ArtworkId = Db::QueryInt('
					insert into
					Artworks (ContributorId, Name, UrlName, CompletedYear, CompletedYearIsCirca, CreatedAt, UpdatedAt, Status, SubmitterUserId, ReviewerUserId, IsAutoReviewed, MuseumUrl,
					                      PublicationYear, PublicationYearPageUrl, CopyrightPageUrl, ArtworkPageUrl, IsPublishedInUs,
					                      EbookId, MimeType, Exception, Notes)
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
					        ?)
					returning ArtworkId
				', [$this->Artist->ContributorId, $this->Name, $this->UrlName, $this->CompletedYear, $this->CompletedYearIsCirca,
						$this->CreatedAt, $this->UpdatedAt, $this->Status, $this->SubmitterUserId, $this->ReviewerUserId, $this->IsAutoReviewed, $this->MuseumUrl, $this->PublicationYear, $this->PublicationYearPageUrl,
						$this->CopyrightPageUrl, $this->ArtworkPageUrl, $this->IsPublishedInUs, $this->EbookId, $this->MimeType, $this->Exception, $this->Notes]
				);

				$this->AddTags();

				if($imagePath !== null){
					// Installed image files cannot be rolled back with the database transaction.
					Db::SetTransactionRetriesEnabled(false);
					$this->WriteImageAndThumbnails($imagePath);
				}
			});
		}
		catch(\Throwable $ex){
			if(isset($this->ArtworkId)){
				/** @throws void We're sure the `Artwork` is set so these getters never `throw`. */
				foreach([$this->ImageFsPath, $this->ThumbFsPath, $this->Thumb2xFsPath] as $path){
					if(is_file($path)){
						try{
							@unlink($path);
						}
						catch(\Safe\Exceptions\FilesystemException){
							// Preserve the original exception.
						}
					}
				}
			}

			throw $ex;
		}

		$this->UpdateSearchRepresentation();
	}

	/**
	 * Save this artwork and its shared artist metadata.
	 *
	 * @throws Exceptions\ArtworkInvalidException
	 * @throws Exceptions\ContributorInvalidException If the artist metadata is invalid.
	 * @throws Exceptions\ContributorExistsException If the artist has a conflicting NACOAF URL.
	 * @throws Exceptions\ArtworkTagInvalidException
	 * @throws Exceptions\ImageUploadInvalidException
	 * @throws Exceptions\ContributorNotFoundException
	 */
	public function Save(?string $imagePath = null): void{
		$this->UrlName = '';
		if($this->Name != ''){
			$this->UrlName = Formatter::MakeUrlSafe($this->Name);
		}

		if($imagePath !== null){
			// Manually set the updated timestamp, because if we only update the image and nothing else, the row's updated timestamp won't change automatically.
			$this->UpdatedAt = NOW;
		}

		$this->Validate($imagePath, false);

		$submittedArtist = clone $this->Artist;
		Db::Transaction(function() use ($imagePath, $submittedArtist): void{
			// Restore the submitted artist if an earlier attempt replaced it with a canonical database object.
			$this->Artist = clone $submittedArtist;

			$tags = [];
			foreach($this->Tags as $artworkTag){
				$tags[] = ArtworkTag::GetOrCreate($artworkTag);
			}
			$this->Tags = $tags;

			$newDeathYear = $this->Artist->DeathYear;
			$hasSubmittedDeathYear = $newDeathYear !== null;
			$originalContributorId = $this->ContributorId;
			$this->Artist = Artist::GetOrCreate($this->Artist);

			// Selecting a different existing artist with a blank year preserves that artist's known year.
			if($this->Artist->ContributorId !== $originalContributorId && $newDeathYear === null){
				$newDeathYear = $this->Artist->DeathYear;
			}

			// A supplied year counts as research even when it matches the stored year.
			if($newDeathYear !== $this->Artist->DeathYear || ($hasSubmittedDeathYear && !$this->Artist->IsDeathYearResearched)){
				$this->Artist->DeathYear = $newDeathYear;
				$this->Artist->IsDeathYearResearched = $this->Artist->IsDeathYearResearched || $hasSubmittedDeathYear;
				$this->Artist->Save();
			}

			$this->UpdatedAt = NOW;

			// Save the artwork.
			Db::Query('
				update Artworks
				set
				ContributorId = ?,
				Name = ?,
				UrlName = ?,
				CompletedYear = ?,
				CompletedYearIsCirca = ?,
				UpdatedAt = ?,
				Status = ?,
				SubmitterUserId = ?,
				ReviewerUserId = ?,
				IsAutoReviewed = ?,
				MuseumUrl = ?,
				PublicationYear = ?,
				PublicationYearPageUrl = ?,
				CopyrightPageUrl = ?,
				ArtworkPageUrl = ?,
				IsPublishedInUs = ?,
				EbookId = ?,
				MimeType = ?,
				Exception = ?,
				Notes = ?
				where
				ArtworkId = ?
			', [$this->Artist->ContributorId, $this->Name, $this->UrlName, $this->CompletedYear, $this->CompletedYearIsCirca,
					$this->UpdatedAt, $this->Status, $this->SubmitterUserId, $this->ReviewerUserId, $this->IsAutoReviewed, $this->MuseumUrl, $this->PublicationYear, $this->PublicationYearPageUrl,
					$this->CopyrightPageUrl, $this->ArtworkPageUrl, $this->IsPublishedInUs, $this->EbookId, $this->MimeType, $this->Exception, $this->Notes,
					$this->ArtworkId]
			);

			// Delete contributors who are no longer attached to an ebook or artwork.
			Contributor::DeleteUnused();

			// Update tags for this artwork.
			Db::Query('
				delete from ArtworkTags
				where
				ArtworkId = ?
			', [$this->ArtworkId]
			);

			$this->AddTags();

			// Handle the uploaded file if the user provided one during the save.
			if($imagePath !== null){
				// Installed image files cannot be rolled back with the database transaction.
				Db::SetTransactionRetriesEnabled(false);
				$this->WriteImageAndThumbnails($imagePath);
			}

		});

		$this->ContributorId = $this->Artist->ContributorId;

		// The search index cannot be rolled back if an enclosing transaction fails.
		Db::SetTransactionRetriesEnabled(false);
		$this->UpdateSearchRepresentation();
	}

	/**
	 * Add the related `ArtworkTag`s for this `Artwork`.
	 */
	private function AddTags(): void{
		if(sizeof($this->Tags) == 0){
			return;
		}

		$parameters = [];

		foreach($this->Tags as $tag){
			$parameters[] = $this->ArtworkId;
			$parameters[] = $tag->TagId;
		}

		Db::MultiInsert('insert into ArtworkTags (ArtworkId, TagId) values (?, ?)', $parameters);
	}

	public function Delete(): void{
		Db::Query('
			delete
			from ArtworkTags
			where ArtworkId = ?
		', [$this->ArtworkId]);

		Db::Query('
			delete
			from Artworks
			where ArtworkId = ?
		', [$this->ArtworkId]);

		try{
			@unlink($this->ImageFsPath);
		}
		catch(\Safe\Exceptions\FilesystemException | Exceptions\ArtworkNotFoundException){
			// Pass.
		}

		try{
			@unlink($this->ThumbFsPath);
		}
		catch(\Safe\Exceptions\FilesystemException | Exceptions\ArtworkNotFoundException){
			// Pass.
		}

		try{
			@unlink($this->Thumb2xFsPath);
		}
		catch(\Safe\Exceptions\FilesystemException | Exceptions\ArtworkNotFoundException){
			// Pass.
		}

		$this->DeleteSearchRepresentation();
	}


	// ***********
	// ORM METHODS
	// ***********

	/**
	 * @throws Exceptions\ArtworkNotFoundException
	 */
	public static function Get(?int $artworkId): Artwork{
		if($artworkId === null){
			throw new Exceptions\ArtworkNotFoundException();
		}

		$result = Db::Query('
				select *
				from Artworks
				where ArtworkId = ?
			', [$artworkId], Artwork::class);

		return $result[0] ?? throw new Exceptions\ArtworkNotFoundException();
	}

	/**
	 * @throws Exceptions\ArtworkNotFoundException
	 */
	public static function GetByUrl(?string $artistUrlName, ?string $artworkUrlName): Artwork{
		if($artistUrlName === null || $artworkUrlName === null){
			throw new Exceptions\ArtworkNotFoundException();
		}

		$result = Db::Query('
				select Artworks.*
				from Artworks
				inner join Contributors using (ContributorId)
				where Contributors.UrlName = ? and Artworks.UrlName = ?
			', [$artistUrlName, $artworkUrlName], Artwork::class);

		return $result[0] ?? throw new Exceptions\ArtworkNotFoundException();
	}

	/**
	 * @return array<Artwork>
	 *
	 * @throws Exceptions\ContributorNotFoundException
	 */
	public static function GetAllByArtist(?string $artistUrlName, ?Enums\ArtworkFilterType $artworkFilterType, ?int $submitterUserId): array{
		if($artistUrlName === null){
			throw new Exceptions\ContributorNotFoundException();
		}

		if($artworkFilterType === null){
			$artworkFilterType = Enums\ArtworkFilterType::Approved;
		}

		$statusCondition = '';
		$params = [];

		if($artworkFilterType == Enums\ArtworkFilterType::Admin){
			$statusCondition = 'true';
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::ApprovedSubmitter && $submitterUserId !== null){
			$statusCondition = '(Status = ? or (Status = ? and SubmitterUserId = ?))';
			$params[] = Enums\ArtworkStatusType::Approved->value;
			$params[] = Enums\ArtworkStatusType::Unverified->value;
			$params[] = $submitterUserId;
		}
		else{
			// Default to the `Enums\ArtworkFilterType::Approved` view.
			$statusCondition = 'Status = ?';
			$params[] = Enums\ArtworkStatusType::Approved->value;
		}

		$params[] = $artistUrlName; // a.UrlName

		$artworks = Db::Query('
			select art.*
			from Artworks art
			  inner join Contributors a using (ContributorId)
			where ' . $statusCondition . '
			and a.UrlName = ?
			order by art.CreatedAt desc', $params, Artwork::class);

		return $artworks;
	}

	/**
	 * @return PaginatedResultsPage<Artwork>
	 *
	 * @throws Exceptions\PageOutOfBoundsException If `$page` is outside of the result bounds.
	 */
	public static function GetAllByFilter(?string $query = null, ?int $startYear = null, ?int $endYear = null, ?Enums\ArtworkFilterType $artworkFilterType = null, ?Enums\ArtworkSortType $sort = null, ?int $submitterUserId = null, int $page = 1, int $perPage = ARTWORK_PER_PAGE): PaginatedResultsPage{
		if($artworkFilterType === null){
			$artworkFilterType = Enums\ArtworkFilterType::Approved;
		}

		if($page <= 0){
			throw new Exceptions\PageOutOfBoundsException(realPageNumber: 1);
		}

		if($perPage <= 0 || $perPage > RESULTS_MAX_PER_PAGE){
			$perPage = ARTWORK_PER_PAGE;
		}

		$query = trim($query ?? '');

		if(mb_strlen($query, 'utf-8') > DATABASE_SEARCH_MAXIMUM_QUERY_LENGTH){
			$query = mb_substr($query, 0, DATABASE_SEARCH_MAXIMUM_QUERY_LENGTH, 'utf-8');
		}

		if($query == ''){
			$query = null;
		}

		$whereCondition = '';
		$params = [];

		if($artworkFilterType == Enums\ArtworkFilterType::Admin){
			$whereCondition = '1=1';
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::ApprovedSubmitter && $submitterUserId !== null){
			$whereCondition = '(Status = ? or (Status = ? and SubmitterUserId = ?))';
			$params[] = Enums\ArtworkStatusType::Approved->value;
			$params[] = Enums\ArtworkStatusType::Unverified->value;
			$params[] = $submitterUserId;
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::UnverifiedSubmitter && $submitterUserId !== null){
			$whereCondition = 'Status = ? and SubmitterUserId = ?';
			$params[] = Enums\ArtworkStatusType::Unverified->value;
			$params[] = $submitterUserId;
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::ApprovedInUse){
			if($query === null){
				$whereCondition = 'Status = ? and EbookId is not null';
			}
			else{
				// Manticore doesn't have nullable columns, use `0` instead.
				$whereCondition = 'Status = ? and EbookId != 0';
			}
			$params[] = Enums\ArtworkStatusType::Approved->value;
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::ApprovedNotInUse){
			if($query === null){
				$whereCondition = 'Status = ? and EbookId is null';
			}
			else{
				// Manticore doesn't have nullable columns, use `0` instead.
				$whereCondition = 'Status = ? and EbookId = 0';
			}
			$params[] = Enums\ArtworkStatusType::Approved->value;
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::Declined){
			$whereCondition = 'Status = ?';
			$params[] = Enums\ArtworkStatusType::Declined->value;
		}
		elseif($artworkFilterType == Enums\ArtworkFilterType::Unverified){
			$whereCondition = 'Status = ?';
			$params[] = Enums\ArtworkStatusType::Unverified->value;
		}
		else{
			// Default to the `Enums\ArtworkFilterType::Approved` view.
			$whereCondition = 'Status = ?';
			$params[] = Enums\ArtworkStatusType::Approved->value;
		}

		if($startYear !== null){
			$whereCondition .= ' and CompletedYear >= ?';
			$params[] = $startYear;
		}

		if($endYear !== null){
			if($query === null){
				$whereCondition .= ' and CompletedYear <= ?';
			}
			else{
				// `null` years are stored as `0` in Manticore, so exclude them explicitly when filtering by an upper bound.
				$whereCondition .= ' and CompletedYear > 0 and CompletedYear <= ?';
			}
			$params[] = $endYear;
		}

		if($query === null){
			$orderBy = 'art.CreatedAt desc';
			if($sort == Enums\ArtworkSortType::ArtistAlpha){
				$orderBy = 'a.Name asc';
			}
			elseif($sort == Enums\ArtworkSortType::CompletedNewest){
				$orderBy = 'art.CompletedYear desc';
			}
		}
		else{
			$orderBy = 'CreatedAt desc';
			if($sort == Enums\ArtworkSortType::ArtistAlpha){
				$orderBy = 'ArtistNameSort asc';
			}
			elseif($sort == Enums\ArtworkSortType::CompletedNewest){
				$orderBy = 'CompletedYear desc';
			}
		}

		$limit = $perPage;
		$offset = (($page - 1) * $perPage);

		if($query === null){
			$params[] = $limit;
			$params[] = $offset;

			$artworks = Db::Query('
				select sql_calc_found_rows art.*
				from Artworks art
				inner join Contributors a using(ContributorId)
				where ' . $whereCondition . '
				order by ' . $orderBy . '
				limit ?
				offset ?', $params, Artwork::class);

			$artworksCount = Db::QueryInt('select found_rows()');
			$totalPages = (int)ceil($artworksCount / $perPage);

			if($totalPages > 0 && $page > $totalPages){
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: $totalPages);
			}
		}
		else{
			$whereCondition .= ' and match(?)';
			$params[] = $query;

			$params[] = $limit;
			$params[] = $offset;

			$maxMatches = $offset + $limit;

			if($maxMatches > DATABASE_SEARCH_MAXIMUM_MATCHES){
				// Determine the real last page without sending an unsupported `max_matches` value to Manticore.
				array_pop($params);
				array_pop($params);
				$artworksCount = SearchDb::QueryMatch('select count(*) as Count from artworks where ' . $whereCondition, $params, sizeof($params) - 1)[0]->count ?? 0;
				$totalPages = (int)ceil($artworksCount / $perPage);
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: max(1, $totalPages));
			}

			$result = SearchDb::QueryMatch('select id from artworks where ' . $whereCondition . ' order by ' . $orderBy . ' limit ? offset ? option max_matches=' . $maxMatches, $params, sizeof($params) - 3);

			// Try to get the total matches from built-in metadata instead of running a second resource-intensive query.
			$artworksCount = SearchDb::GetLastQueryTotalResultCount();

			if($artworksCount === null){
				// Exact number of total matches not found, calculate it using a separate query.
				array_pop($params);
				array_pop($params);
				$artworksCount = SearchDb::QueryMatch('select count(*) as Count from artworks where ' . $whereCondition, $params, sizeof($params) - 1)[0]->count ?? 0;
			}

			$totalPages = (int)ceil($artworksCount / $perPage);

			if($totalPages > 0 && $page > $totalPages){
				throw new Exceptions\PageOutOfBoundsException(realPageNumber: $totalPages);
			}

			if($artworksCount == 0){
				return new PaginatedResultsPage([], $page, 0, $perPage);
			}

			if(sizeof($result) == 0){
				return new PaginatedResultsPage([], $page, $artworksCount, $perPage);
			}

			$ids = '';

			foreach($result as $row){
				$ids .= $row->id . ',';
			}

			$ids = rtrim($ids, ',');

			// `find_in_set()` allows us to order the resultset from MariaDB in the same order that it came from Manticore.
			$artworks = Db::Query('
				select art.*
				from Artworks art
				inner join Contributors a using(ContributorId)
				where art.ArtworkId in (' . $ids . ')
				order by find_in_set(art.ArtworkId, "' . $ids . '")'
				, [], Artwork::class);
		}

		return new PaginatedResultsPage($artworks, $page, $artworksCount, $perPage);
	}

	/**
	 * Create or update this `Artwork` in the search database.
	 *
	 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
	 */
	public function UpdateSearchRepresentation(): void{
		$tags = '';
		foreach($this->Tags as $tag){
			$tags .= $tag->Name . ' ';
		}

		$tags = trim($tags);
		if($this->EbookId !== null && $this->Ebook === null){
			return;
		}

		SearchDb::Query('
				replace into artworks (
				id,
				Name,
				UrlName,
				ArtistName,
				ArtistNameSort,
				ArtistUrlName,
				ArtistAlternateNames,
				Exception,
				Notes,
				EbookTitle,
				EbookAuthors,
				Tags,
				Status,
				SubmitterUserId,
				CompletedYear,
				EbookId,
				CreatedAt
			)
			values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
				$this->ArtworkId,
				$this->Name,
				$this->UrlName,
				$this->Artist->Name,
				$this->Artist->Name,
				$this->Artist->UrlName,
				$this->Artist->AlternateNamesString,
				$this->Exception ?? '',
				$this->Notes ?? '',
				$this->Ebook->Title ?? '',
				$this->Ebook->AuthorsString ?? '',
				$tags,
				$this->Status,
				$this->SubmitterUserId ?? 0,
				$this->CompletedYear ?? 0,
				$this->EbookId ?? 0,
				$this->CreatedAt
		]);
	}

	/**
	 * Delete this `Artwork` from the search database.
	 */
	private function DeleteSearchRepresentation(): void{
		SearchDb::Query('
			delete from artworks
			where id = ?', [$this->ArtworkId]);
	}

	/**
	 * @throws Exceptions\UrlInvalidException
	 * @throws Exceptions\ContributorNotFoundException If the `Artist` can't be found.
	 */
	public function FillFromRequestBody(): void{
		$this->Artist->FillFromRequestBody();

		$this->PropertyFromRequest('Name');
		$this->PropertyFromRequest('CompletedYear');
		$this->PropertyFromRequest('CompletedYearIsCirca');
		$this->PropertyFromRequest('Status');
		$this->PropertyFromRequest('IsPublishedInUs');
		$this->PropertyFromRequest('PublicationYear');
		$this->PropertyFromRequest('PublicationYearPageUrl');
		$this->PropertyFromRequest('CopyrightPageUrl');
		$this->PropertyFromRequest('ArtworkPageUrl');
		$this->PropertyFromRequest('MuseumUrl');

		if(isset(Http::$Request->Body->Variables['artwork-exception'])){
			$this->Exception = Http::$Request->Body->Get('artwork-exception');
		}

		if(isset(Http::$Request->Body->Variables['artwork-notes'])){
			$this->Notes = Http::$Request->Body->Get('artwork-notes');
		}

		$this->PropertyFromRequest('ArtworkStatus');

		$tags = Http::$Request->Body->Get('artwork-tags', 'empty-string');
		if($tags !== null){
			$this->Tags = $tags; // Converted from a string to an array via a setter.
		}

		$ebookUrl = Http::$Request->Body->Get('artwork-ebook-url');
		if(isset($ebookUrl)){
			try{
				$ebook = Ebook::GetByIdentifier($ebookUrl);
				$this->EbookId = $ebook->EbookId;
			}
			catch(Exceptions\EbookNotFoundException){
				throw new Exceptions\UrlInvalidException($ebookUrl);
			}
		}
		elseif(isset(Http::$Request->Body->Variables['artwork-ebook-url'])){
			$this->Ebook = null;
			$this->EbookId = null;
		}
	}
}
