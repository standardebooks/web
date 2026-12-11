<?
/** The artwork-specific view of a contributor and their alternate artist names. */
class Artist extends Contributor{
	use Traits\PropertyFromRequest;

	public string $Name = '';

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

	public string $Url{
		get{
			return '/artworks/' . $this->UrlName;
		}
	}

	public string $DeleteUrl{
		get{
			return '/artworks/' . $this->UrlName . '/delete';
		}
	}

	public string $AlternateNamesString{
		get{
			$alternateNamesString = '';

			$alternateNames = array_slice($this->AlternateNames, 0, -2);
			$lastTwoAlternateNames = array_slice($this->AlternateNames, -2);

			foreach($alternateNames as $alternateName){
				$alternateNamesString .= $alternateName . ', ';
			}

			$alternateNamesString = rtrim($alternateNamesString, ', ');

			if(sizeof($lastTwoAlternateNames) == 1){
				if(sizeof($alternateNames) > 0){
					$alternateNamesString .= ', and ';
				}

				$alternateNamesString .= $lastTwoAlternateNames[0];
			}

			if(sizeof($lastTwoAlternateNames) == 2){
				if(sizeof($alternateNames) > 0){
					$alternateNamesString .= ', ';
					$alternateNamesString .= $lastTwoAlternateNames[0] . ', and ' . $lastTwoAlternateNames[1];
				}
				else{
					$alternateNamesString .= $lastTwoAlternateNames[0] . ' and ' . $lastTwoAlternateNames[1];
				}
			}

			return $alternateNamesString;
		}
	}


	// *******
	// METHODS
	// *******

	/**
	 * Fill the artist metadata from the submitted artwork form.
	 */
	public function FillFromRequestBody(): void{
		$name = $this->Name;

		$this->PropertyFromRequest('Name');
		$this->PropertyFromRequest('DeathYear');

		if($this->Name != $name){
			$this->UrlName = '';
			if($this->Name != ''){
				$this->UrlName = Formatter::MakeUrlSafe($this->Name);
			}
		}
	}

	// ***********
	// ORM METHODS
	// ***********

	/**
	 * Create an artist after checking their death year.
	 *
	 * @throws Exceptions\ContributorInvalidException If the artist's metadata is invalid.
	 * @throws Exceptions\ContributorExistsException If the artist has a conflicting NACOAF URL.
	 */
	public function Create(bool $copyFromExistingName = false, bool $matchExisting = true, bool $matchByNameAfterUrls = false): void{
		$this->ValidateDeathYear();
		parent::Create($copyFromExistingName, $matchExisting, $matchByNameAfterUrls);
	}

	/**
	 * Save an artist's death year and research status.
	 *
	 * @throws Exceptions\ContributorInvalidException If the artist's metadata is invalid.
	 * @throws Exceptions\ContributorNotFoundException If the artist has not been created.
	 */
	public function Save(): void{
		$this->ValidateDeathYear();
		parent::Save();
	}

	/**
	 * Validate the artist's metadata, including the requirement for a positive death year when known.
	 *
	 * @throws Exceptions\ContributorInvalidException If the artist's metadata is invalid.
	 */
	public function Validate(): void{
		$this->ValidateDeathYear();
		parent::Validate();
	}

	/**
	 * Reject nonpositive death years for artists.
	 *
	 * @throws Exceptions\ContributorInvalidException If the death year is zero or negative.
	 */
	private function ValidateDeathYear(): void{
		if($this->DeathYear !== null && $this->DeathYear <= 0){
			$error = new Exceptions\ContributorInvalidException();
			$error->Add(new Exceptions\DeathYearInvalidException());
			throw $error;
		}
	}

	/**
	 * Get the contributor matching the artist identifier.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no artist matches the identifier.
	 */
	public static function Get(?int $contributorId): Artist{
		if($contributorId === null){
			throw new Exceptions\ContributorNotFoundException();
		}

		return Db::Query('
				select *
				from Contributors
				where ContributorId = ?
			', [$contributorId], Artist::class)[0] ?? throw new Exceptions\ContributorNotFoundException();
	}

	/**
	 * Get contributors available for artwork attribution, sorted by name.
	 *
	 * @return array<Artist>
	 */
	public static function GetAll(): array{
		return Db::Query('
			select *
			from Contributors
			order by Name asc', [], Artist::class);
	}

	/**
	 * Get the contributor matching the artist identifier.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no artist matches the identifier.
	 */
	public static function GetByName(?string $name): Artist{
		if($name === null){
			throw new Exceptions\ContributorNotFoundException();
		}

		return Db::Query('
				select a.*
					from Contributors a
					left outer join ContributorAlternateNames aan using (ContributorId)
					where a.Name = ?
					    or aan.Name = ?
					order by exists (select 1 from Artworks where ContributorId = a.ContributorId) desc, a.ContributorId
					limit 1
			', [$name, $name], Artist::class)[0] ?? throw new Exceptions\ContributorNotFoundException();
	}

	/**
	 * Get the contributor matching the artist identifier.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no artist matches the identifier.
	 */
	public static function GetByUrlName(?string $urlName): Artist{
		if($urlName === null){
			throw new Exceptions\ContributorNotFoundException();
		}

		return Db::Query('
				select *
					from Contributors
					where UrlName = ?
					order by exists (select 1 from Artworks where ContributorId = Contributors.ContributorId) desc, ContributorId
					limit 1
			', [$urlName], Artist::class)[0] ?? throw new Exceptions\ContributorNotFoundException();
	}

	/**
	 * Get the contributor matching the artist identifier.
	 *
	 * @throws Exceptions\ContributorNotFoundException If no artist matches the identifier.
	 */
	public static function GetByAlternateUrlName(?string $urlName): Artist{
		if($urlName === null){
			throw new Exceptions\ContributorNotFoundException();
		}

		return Db::Query('
				select a.*
					from Contributors a
					left outer join ContributorAlternateNames aan using (ContributorId)
					where aan.UrlName = ?
					order by exists (select 1 from Artworks where ContributorId = a.ContributorId) desc, a.ContributorId
					limit 1
			', [$urlName], Artist::class)[0] ?? throw new Exceptions\ContributorNotFoundException();
	}

	/**
	 * Add an alternate name for this artist.
	 *
	 * @throws Exceptions\ContributorExistsException If the alternate name already exists.
	 * @throws Exceptions\ContributorNotFoundException If an `Artwork`'s `Artist` can't be found while updating search data.
	 */
	public function AddAlternateName(string $name): void{
		try{
			Db::Query('
				insert into ContributorAlternateNames (ContributorId, Name, UrlName)
				values (?,
					?,
					?)
			', [$this->ContributorId, $name, Formatter::MakeUrlSafe($name)]);

			$this->_AlternateNames = null;
			$this->UpdateSearchRepresentation();
		}
		catch(Exceptions\DuplicateDatabaseKeyException){
			throw new Exceptions\ContributorExistsException('Artist already has that alternate name.');
		}
	}

	/**
	 * Reassigns all the artworks currently assigned to this artist to the given canonical artist.
	 *
	 * @param Artist $canonicalArtist
	 *
	 * @throws Exceptions\ContributorNotFoundException If an `Artwork`'s `Artist` can't be found while updating search data.
	 */
	public function ReassignArtworkTo(Artist $canonicalArtist): void{
		Db::Transaction(function() use ($canonicalArtist): void{
			Db::Query('
				update Artworks
				set ContributorId = ?
				where ContributorId = ?
			', [$canonicalArtist->ContributorId, $this->ContributorId]);

			Db::Query('
				insert into ContributorAlternateNames (ContributorId, Name, UrlName)
				select ?, source.Name, source.UrlName
				from ContributorAlternateNames source
				where source.ContributorId = ?
				on duplicate key update Name = ContributorAlternateNames.Name
			', [$canonicalArtist->ContributorId, $this->ContributorId]);
		});

		$canonicalArtist->UpdateSearchRepresentation();
	}

	/**
	 * Update the search database for this `Artist`.
	 *
	 * @throws Exceptions\ContributorNotFoundException If an `Artwork`'s `Artist` can't be found.
	 */
	public function UpdateSearchRepresentation(): void{
		$artworks = Db::Query('select * from Artworks where ContributorId = ?', [$this->ContributorId], Artwork::class);
		foreach($artworks as $artwork){
			$artwork->UpdateSearchRepresentation();
		}
	}

	/**
	 * Find an existing contributor by artist name or create one.
	 *
	 * @throws Exceptions\ContributorInvalidException If a new artist has invalid metadata.
	 * @throws Exceptions\ContributorExistsException If a new artist has a conflicting NACOAF URL.
	 */
	public static function GetOrCreate(Artist $artist): Artist{
		$result = Db::Query('
					select a.*
					from Contributors a
					left outer join ContributorAlternateNames aan using (ContributorId)
					where a.UrlName = ?
					    or aan.UrlName = ?
					order by exists (select 1 from Artworks where ContributorId = a.ContributorId) desc, a.ContributorId
					limit 1
		', [$artist->UrlName, $artist->UrlName], Artist::class);

		if(isset($result[0])){
			return $result[0];
		}
		else{
			// The artwork lookup already checked the canonical and alternate URL names.
			$artist->IsDeathYearResearched = $artist->DeathYear !== null && trim($artist->Name) !== 'Anonymous';
			$artist->Create(matchExisting: false);
			return $artist;
		}
	}

	/**
	 * Delete an artist without artworks, retaining their contributor record if it has ebook credits.
	 *
	 * @throws Exceptions\ArtistHasArtworkException If the artist still has artworks.
	 */
	public function Delete(): void{
		$hasArtwork = Db::QueryBool('
			select exists (
				select ArtworkId
				from Artworks
				where ContributorId = ?
			)', [$this->ContributorId]);

		if($hasArtwork){
			throw new Exceptions\ArtistHasArtworkException();
		}

		Db::Query('
			delete c, an
			from Contributors c
				left join ContributorAlternateNames an using (ContributorId)
				left join EbookContributors ec using (ContributorId)
				left join Artworks a using (ContributorId)
			where c.ContributorId = ? and ec.ContributorId is null and a.ContributorId is null
		', [$this->ContributorId]);
	}
}
