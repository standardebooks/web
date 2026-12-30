<?
/**
 * GET	/ebooks/:url-path/downloads/*
 *
 * Download an ebook file, i.e. an epub or azw3 file.
 *
 * Logged-in users are exempt from the download rate limit, as are requests with an email address or API key for an account with `CanAccessFeeds`.
 *
 * For an available file, a request that passes any applicable rate-limit checks skips the donation page if any of these conditions apply.
 * - The user is logged in.
 * - The user agent matches the feed allowlist.
 * - The signed `hide-donation-messages` cookie is valid and the HTTP referrer is on the site domain or one of its subdomains.
 * - The signed `download-count` cookie is greater than four and the HTTP referrer is on the site domain or one of its subdomains.
 * - The Basic Auth username or `identifier` query parameter matches an email address or API key for an account with `CanAccessFeeds`.
 * - The `download-token` is valid for the requested file.
 */

use Uri\Rfc3986\Uri;

$ebook = null;
$downloadUrl = null;

$identifier = Http::$Request->Username ?? Http::$Request->UriQueryString->Get('identifier');
$hasEligibleIdentifier = Feed::IdentifierCanAccessFeeds($identifier);

try{
	/** @var non-falsy-string $urlPath Contains the portion of the URL (without query string) that comes after `https://standardebooks.org/ebooks/`. */
	$urlPath = Http::$Request->QueryString->Get('url-path') ?? null;
	$ebookIdentifier = EBOOKS_IDENTIFIER_PREFIX . $urlPath;
	$ebook = Ebook::GetByIdentifier($ebookIdentifier);

	if($ebook->IsPlaceholder()){
		throw new Exceptions\FileInvalidException();
	}

	$filename = Http::$Request->QueryString->Get('filename');
	if(!isset($filename)){
		throw new Exceptions\FileInvalidException();
	}

	try{
		$format = Enums\EbookFormatType::FromFilename($filename);
	}
	catch(Exceptions\EbookFormatInvalidException){
		throw new Exceptions\FileInvalidException();
	}

	$downloadUrl = $ebook->GetDownloadUrl($format);

	if($downloadUrl === null){
		throw new Exceptions\FileInvalidException();
	}

	$downloadPath = WEB_ROOT . $downloadUrl;
	if(!is_file($downloadPath)){
		throw new Exceptions\FileInvalidException();
	}

	$ipAddress = Http::$Request->RemoteAddress;
	$userAgent = Http::$Request->Headers['user-agent'] ?? null;

	if(!isset(Session::$User) && !$hasEligibleIdentifier && $ipAddress !== null){
		$limitExceeded = false;

		// Check for excessive downloads.
		$shortDownloadCount = EbookDownload::GetCountByIpAddressSince($ipAddress, NOW->modify('-30 seconds'));
		if($shortDownloadCount > SHORT_DOWNLOAD_COUNT){
			$limitExceeded = true;
		}
		else{
			$longDownloadCount = EbookDownload::GetCountByIpAddressSince($ipAddress, NOW->modify('-6 hour'));
			if($longDownloadCount > LONG_DOWNLOAD_COUNT){
				$limitExceeded = true;
			}
		}

		if($limitExceeded){
			$rateLimitedIp = new RateLimitedIp();
			$rateLimitedIp->IpAddress = $ipAddress;
			$rateLimitedIp->Create();
			Template::ExitWithCode(Enums\HttpCode::TooManyRequests);
		}
	}

	// A valid continuation token lets the donation page start the download.
	$hasValidDownloadToken = EbookDownload::IsTokenValid(Http::$Request->QueryString->Get('download-token'), $downloadUrl);

	$hasCookieExemption = false;
	if(!isset(Session::$User) && !$hasEligibleIdentifier){
		$downloadCount = (int)Session::GetSignedCookie('download-count');
		$referrer = Http::$Request->Headers['referer'] ?? null;
		if($referrer !== null && ($downloadCount > 4 || Session::GetSignedCookie('hide-donation-messages') === '1')){
			$referrerUrl = Uri::parse($referrer);
			$referrerHost = $referrerUrl?->getHost() ?? '';
			$hasCookieExemption = $referrerHost === SITE_DOMAIN || str_ends_with($referrerHost, '.' . SITE_DOMAIN);
		}

		// Count the authorized file request only when the reader follows the thank-you page's download link.
		if($hasValidDownloadToken && Http::$Request->RawMethod === Enums\HttpMethod::Get){
			Session::SetSignedCookie('download-count', $downloadCount + 1, NOW->modify('+2 weeks'));
		}
	}

	if(isset(Session::$User) || $hasCookieExemption || $hasEligibleIdentifier || $hasValidDownloadToken || Feed::IsUserAgentAllowed($userAgent)){
		// Download the file directly, without showing the thank you page.
		$source = Enums\EbookDownloadSource::DownloadPage;
		if($hasEligibleIdentifier || (!$hasValidDownloadToken && Http::$Request->QueryString->Get('source') === Enums\EbookDownloadSource::Feed->value)){
			$source = Enums\EbookDownloadSource::Feed;
		}

		try{
			$ebook->AddDownload($ipAddress, $userAgent, $source);
		}
		catch(Exceptions\EbookDownloadInvalidException){
			// Pass. Allow the download to continue even if it isn't recorded.
		}

		// Everything OK, serve the file using Apache.
		// The `xsendfile` Apache module tells Apache to serve the file, including `not-modified` or `etag` headers.
		// Much more efficient than reading it in PHP and outputting it that way.
		header('x-sendfile: ' . $downloadPath);
		header('content-type: ' . $format->GetMimeType());
		header('content-disposition: attachment; filename="' . basename($downloadPath) . '"');
		exit();
	}

	// Verify the reader before issuing the thank-you page's short-lived download token.
	if(Session::GetSignedCookie('is-human') !== 'true'){
		header('location: /human-verifications/new?redirect=' . rawurlencode($downloadUrl));
		exit();
	}

	$downloadUrl .= '?download-token=' . EbookDownload::CreateToken($downloadUrl);
}
catch(Exceptions\FileInvalidException | Exceptions\EbookNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
?><?= Template::Header(title: 'Your Download Has Started!', downloadUrl: $downloadUrl, canonicalUrl: $ebook->Url . '/downloads/' . rawurlencode($filename)) ?>
<main class="donate">
	<h1>Your Download Has Started!</h1>
	<div class="thank-you-container">
		<picture>
			<? if($ebook->CoverImage2xAvifUrl !== null){ ?><source srcset="<?= $ebook->CoverImage2xAvifUrl ?> 2x, <?= $ebook->CoverImageAvifUrl ?> 1x" type="image/avif"/><? } ?>
			<source srcset="<?= $ebook->CoverImage2xUrl ?> 2x, <?= $ebook->CoverImageUrl ?> 1x" type="image/jpeg"/>
			<img class="ebook" src="<?= $ebook->CoverImage2xUrl ?>" alt="The cover for the Standard Ebooks edition of <?= Formatter::EscapeHtml(strip_tags($ebook->TitleWithCreditsHtml)) ?>" property="schema:image" height="335" width="224"/>
		</picture>
		<div>
			<?= Template::DonationDrive() ?>

			<p class="stinger">Before you go...</p>
			<p>Will you <a href="/donate">make a donation</a> to help us further our mission of creating beautiful, free ebooks?</p>
			<p>It takes a team of highly-skilled volunteers hours to create and proof each of our ebooks. We couldn’t do it without the financial support of literature lovers like you. Any amount helps further our mission!</p>
			<p class="button-row center">
				<a href="/donate" class="button">Make a donation towards free literature</a>
			</p>
			<p class="stinger">Join the Patrons Circle</p>
			<p><a href="/donations/new?join-patrons-circle">Joining our Patrons Circle</a> gives you access to some awesome book-lover benefits:</p>
			<ul>
				<li>
					<p>Your name <a href="/about#patrons-circle">listed on our masthead</a>. (You can also remain anonymous if you prefer.)</p>
				</li>
				<li>
					<p>Access to our various <a href="/feeds">ebook feeds</a>:</p>
					<ul>
						<li>
							<p>Browse and download from the entire Standard Ebooks catalog directly in your ereading app using our <a href="/feeds/opds">OPDS feed</a>.</p>
						</li>
						<li>
							<p>Get notified of new ebooks in your news client with our <a href="/feeds/atom">RSS/Atom feed</a>.</p>
						</li>
						<li>
							<p>Parse and process the feeds to use our ebooks in your personal software projects.</p>
						</li>
					</ul>
				</li>
				<li>
					<p>Access to <a href="/bulk-downloads">bulk ebook downloads</a> to easily download whole collections of ebooks at once.</p>
				</li>
				<li>
					<p>The ability to submit a book for inclusion on our <a href="/contribute/wanted-ebooks">Wanted Ebooks list</a>, once per quarter. (Submissions must conform to our <a href="/contribute/collections-policy">collections policy</a> and are subject to approval.)</p>
				</li>
				<li>
					<p>The right to periodically vote on a selection from our <a href="/contribute/wanted-ebooks">Wanted Ebooks list</a> to choose an ebook for immediate production. The resulting ebook will be a permanent addition to our <a href="/ebooks">online catalog of free digital literature</a>.</p>
				</li>
			</ul>
			<p class="button-row center">
				<a href="/donate#patrons-circle" class="button">Join the S.E. Patrons Circle</a>
			</p>
		</div>
	</div>
</main>
<?= Template::Footer() ?>
