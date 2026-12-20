<?
use Safe\DateTimeImmutable;

use function Safe\preg_match;
use function Safe\preg_replace;

/**
 * @method static string ArtworkForm(Artwork $artwork, $isEditForm = false, $stagedImageToken = null)
 * @method static string ArtworkList(array<Artwork> $artworks)
 * @method static string AtomFeed(string $id, string $url, string $title, ?string $subtitle = null, DateTimeImmutable $updated, array<Ebook> $entries)
 * @method static string AtomFeedEntry(Ebook $entry)
 * @method static string BlogPostForm(BlogPost $blogPost, ?string $userIdentifier, ?string $ebookIdentifiers, bool $hasHeroImage, $isEditForm = false, $stagedImageToken = null)
 * @method static string ApiKeysTable(array<ApiKey> $apiKeys, bool $showDetails = false)
 * @method static string BulkDownloadTable(string $label, array<BulkDownloadCollection> $bulkDownloadCollections)
 * @method static string CollectionMembershipFieldset(int $index, ?CollectionMembership $collectionMembership)
 * @method static string ContributeAlert()
 * @method static string DonationAlert()
 * @method static string DonationDrive(bool $autoHide = true, bool $showCounterDonateButton = true)
 * @method static string EbookCarousel(array<Ebook> $ebooks, bool $isMultiSize = false)
 * @method static string EbookGrid(array<Ebook> $ebooks, ?Collection $collection = null, Enums\ViewType $view = Enums\ViewType::Grid)
 * @method static string EbookMetadata(Ebook $ebook, bool $showPlaceholderMetadata = false)
 * @method static string EbookPlaceholderForm(Ebook $ebook, bool $isEditForm = false, bool $showProjectForm = true)
 * @method static string EmailAdminCorporateSponsorshipExpired(Subscription $subscription)
 * @method static string EmailAdminCorporateSponsorshipExpiredText(Subscription $subscription)
 * @method static string EmailAdminNewPatron(Patron $patron, Payment $payment)
 * @method static string EmailAdminNewPatronText(Patron $patron, Payment $payment)
 * @method static string EmailAdminNewOneTimeDonation(Payment $payment)
 * @method static string EmailAdminNewOneTimeDonationText(Payment $payment)
 * @method static string EmailAdminNewPurchase(Payment $payment)
 * @method static string EmailAdminNewPurchaseText(Payment $payment)
 * @method static string EmailAdminNewRecurringDonation(Payment $payment, Enums\CycleType $cycleType)
 * @method static string EmailAdminNewRecurringDonationText(Payment $payment, Enums\CycleType $cycleType)
 * @method static string EmailAdminUnprocessedDonations()
 * @method static string EmailAdminUnprocessedDonationsText()
 * @method static string EmailDonationProcessingFailed(string $exception)
 * @method static string EmailDonationProcessingFailedText(string $exception)
 * @method static string EmailDonationThankYou(?DonationCounter $donationCounter = null)
 * @method static string EmailDonationThankYouText(?DonationCounter $donationCounter = null)
 * @method static string EmailFooter(bool $includeLinks = true)
 * @method static string EmailFooterText()
 * @method static string EmailHeader(?string $preheader = null, bool $hasLetterhead = false, bool $hasAdminTable = false)
 * @method static string EmailManagerNewProject(Project $project, string $role, User $user)
 * @method static string EmailManagerNewProjectText(Project $project, string $role, User $user)
 * @method static string EmailMarketingFooterHtml(Newsletter $newsletter)
 * @method static string EmailMarketingFooterText(Newsletter $newsletter)
 * @method static string EmailNewsletterConfirmation(User $user)
 * @method static string EmailNewsletterConfirmationText(User $user)
 * @method static string EmailPatronsCircleCompleted(int $ebooksThisYear)
 * @method static string EmailPatronsCircleCompletedText(int $ebooksThisYear)
 * @method static string EmailPatronsCircleRecurringCompleted()
 * @method static string EmailPatronsCircleRecurringCompletedText()
 * @method static string EmailPatronsCircleWelcome(bool $isAnonymous, bool $isReturning)
 * @method static string EmailPatronsCircleWelcomeText(bool $isAnonymous, bool $isReturning)
 * @method static string EmailProjectAbandoned()
 * @method static string EmailProjectAbandonedText()
 * @method static string EmailProjectStalled()
 * @method static string EmailProjectStalledText()
 * @method static string EmailReviewerProjectReady(Project $project, User $user)
 * @method static string EmailReviewerProjectReadyText(Project $project, User $user)
 * @method static string EmailSessionLoginCode(string $url)
 * @method static string EmailSessionLoginCodeText(string $url)
 * @method static string EmailYearlyRenewal(Subscription $subscription, int $ebookCount)
 * @method static string EmailYearlyRenewalText(Subscription $subscription, int $ebookCount)
 * @method static string Error(?Exception $exception)
 * @method static string FeedHowTo()
 * @method static string Footer()
 * @method static string Header(?string $title = null, ?string $highlight = null, ?string $description = null, bool $isManual = false, bool $isXslt = false, ?string $feedUrl = null, ?string $feedTitle = null, bool $isErrorPage = false, ?string $downloadUrl = null, ?string $canonicalUrl = null, ?string $coverUrl = null, string $ogType = 'website', array<string> $css = [])
 * @method static string ImageCopyrightNotice()
 * @method static string NewsletterMailingForm(NewsletterMailing $newsletterMailing, bool $addFooter = true, bool $isEditForm = false, bool $addEbooks = true)
 * @method static string NewsletterMailingHtml(string $bodyHtml, string $subject)
 * @method static string OpdsAcquisitionEntry(Ebook $entry)
 * @method static string OpdsAcquisitionFeed(string $id, string $url, string $parentUrl, string $title, ?string $subtitle, DateTimeImmutable $updated, array<Ebook> $entries, bool $isCrawlable = false)
 * @method static string OpdsNavigationFeed(string $id, string $url, ?string $parentUrl, string $title, ?string $subtitle, DateTimeImmutable $updated, array<OpdsNavigationEntry> $entries)
 * @method static string Pagination(ResultsPage<*> $result)
 * @method static string PollForm(Poll $poll, bool $isEditForm = false)
 * @method static string PollItemFieldset(int $index, bool $isRequired, PollItem $pollItem)
 * @method static string ProjectDetailsTable(Project $project)
 * @method static string ProjectForm(Project $project, $areFieldsRequired = true, $isEditForm = false)
 * @method static string ProjectsTable(array<Project> $projects, bool $includeTitle = true, bool $includeStatus = true, bool $showEditButton = false, bool $showContactInformation = false, bool $isAdminView = false)
 * @method static string RealisticEbook(Ebook $ebook)
 * @method static string SearchForm(string $query, array<string> $tags, Enums\EbookSortType $sort, Enums\ViewType $view, int $perPage)
 * @method static string SpreadsheetForm(Spreadsheet $spreadsheet, $isEditForm = false)
 * @method static string UserForm(User $user, bool $generateNewUuid = false, bool $isEditForm = false)
 * @method static string WantedEbooksList(array<Ebook> $ebooks, bool $showPlaceholderMetadata)
 */
class Template extends TemplateBase{
	/**
	 * Return a safe redirect destination, allowing only site-relative paths.
	 */
	public static function SanitizeRedirectUrl(?string $url): string{
		// Reject invalid UTF-8 before running Unicode regular expressions.
		if(!mb_check_encoding($url ?? '', 'UTF-8')){
			return '/';
		}

		$url = preg_replace('|^' . preg_quote(SITE_URL, '|') . '|u', '', trim($url ?? ''));

		// Reject separators and control characters that browsers can normalize into an external destination.
		if($url == '' || !preg_match('|^/(?!/)|u', $url) || str_starts_with($url, '/\\') || preg_match('/[\x00-\x1f\x7f]/u', $url)){
			return '/';
		}

		return $url;
	}

	/**
	 * Redirect the user to the login page.
	 *
	 * @param bool $redirectToDestination After login, redirect the user to the page they came from.
	 * @param ?string $destinationUrl If `$redirectToDestination` is **`TRUE`**, redirect to this URL instead of the page they came from.
	 */
	public static function RedirectToLogin(bool $redirectToDestination = true, ?string $destinationUrl = null): never{
		if($redirectToDestination){
			if($destinationUrl === null){
				$destinationUrl = Http::$Request->RelativeUri->toString();
			}

			$destinationUrl = self::SanitizeRedirectUrl($destinationUrl);

			header('location: /sessions/new?redirect=' . urlencode($destinationUrl));
		}
		else{
			header('location: /sessions/new');
		}

		exit();
	}

	/**
	 * Redirect the user to a `User` disambiguation page.
	 *
	 * @param ?string $identifier The `User` identifier to use in the URL, typically the `Name`.
	 */
	public static function RedirectToDisambiguation(?string $identifier): never{
		http_response_code(Enums\HttpCode::Found->value);

		if($identifier === null){
			header('location: /users');
		}
		else{
			header('location: /users/' . rawurlencode($identifier) . '/disambiguation');
		}

		exit();
	}

	/**
	 * Redirect the current request to the given valid results page while preserving its other query parameters.
	 */
	public static function RedirectToResultsPage(int $page): never{
		$queryParams = Http::$Request->UriQueryString->Variables;
		$queryParams['page'] = $page;
		header('location: ' . Http::$Request->RelativeUri->getPath() . '?' . http_build_query($queryParams));
		exit();
	}

	public static function IsEreaderBrowser(): bool{
		$userAgent = Http::$Request->Headers['user-agent'] ?? '';
		return $userAgent != '' && (strpos($userAgent, "Kobo") !== false || strpos($userAgent, "Kindle") !== false);
	}
}
