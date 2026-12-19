<?
/**
 * GET		/feeds/:feed-format/:path
 */

use function Safe\preg_match;
use function Safe\preg_replace;

try{
	$path = '/feeds/' . (Http::$Request->QueryString->Get('path') ?? '');

	// Remove `./` and `../` from the path.
	$path = preg_replace('/\.\.?\//u', '', $path);
	$relativePath = $path;

	$targetMimeType = Feed::NegotiateMimeType($relativePath);
	$isOpds = preg_match('/^\/feeds\/opds\//iu', $relativePath) === 1;
	$isOnix = preg_match('/^\/feeds\/onix\//iu', $relativePath) === 1;

	if($isOpds){
		header('vary: Accept', false);
		$relativePath = OpdsFeed::GetPath($relativePath, $targetMimeType);
	}

	$path = WEB_ROOT . $relativePath;

	if(!is_file($path) || !preg_match('/^' . preg_quote(WEB_ROOT . '/feeds/', '/') . '.+\.(xml|json)$/iu', $path)){
		throw new Exceptions\FileInvalidException();
	}

	// Access to the RSS/Atom new releases feed is open to the public.
	$isNewReleasesFeed = false;
	if(preg_match('/^\/feeds\/(rss|atom)\/new-releases\.xml$/ius', $relativePath)){
		$isNewReleasesFeed = true;
	}

	$identifier = null;
	if(!$isNewReleasesFeed){
		// Certain user agents may bypass login entirely.
		$isUserAgentAllowed = Feed::IsUserAgentAllowed(Http::$Request->Headers['user-agent'] ?? null);

		if($isOpds || $isOnix || !$isUserAgentAllowed){
			$identifier = Http::$Request->Username ?? Http::$Request->UriQueryString->Get('identifier');
			if(!Feed::IdentifierCanAccessFeeds($identifier)){
				$identifier = null;
			}
		}

		if(!$isUserAgentAllowed){
			Feed::RequireAccess($identifier !== null);
		}
	}

	if($isOpds || $isOnix){
		Feed::ServeCatalog($path, $targetMimeType, $identifier, $isOnix);
	}

	// Everything OK, serve the file using Apache.
	// The `xsendfile` Apache module tells Apache to serve the file, including `not-modified` or `etag` headers.
	// Much more efficient than reading it in PHP and outputting it that way.
	header('x-sendfile: ' . $path);

	header('content-type: ' . $targetMimeType);

	exit();
}
catch(Exceptions\FileInvalidException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
