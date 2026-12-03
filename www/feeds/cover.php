<?
/**
 * GET	/ebooks/:url-path/downloads/cover-thumbnail.jpg
 *
 * Allow cross-site embeds of thumbnails listed in the public Atom New Releases feed so that RSS readers can display inline/embedded covers for unauthenticated users.
 */

use Safe\Exceptions\FilesystemException;
use function Safe\file_get_contents;
use function Safe\preg_match;

try{
	$requestPath = Http::$Request->RelativeUri->getPath();
	if(!preg_match('~^/ebooks/[a-z0-9_-]+(?:/[a-z0-9_-]+)*/downloads/cover-thumbnail\.jpg$~D', $requestPath)){
		throw new Exceptions\FileInvalidException();
	}

	// Use the published feed to allow only thumbnails it currently lists.
	$feed = file_get_contents(WEB_ROOT . '/feeds/atom/new-releases.xml');
	if(!preg_match('~<media:thumbnail\s+[^>]*\burl="' . preg_quote(SITE_URL . $requestPath, '~') . '"~', $feed)){
		throw new Exceptions\PermissionsInvalidException();
	}

	$file = WEB_ROOT . $requestPath;
	if(!is_file($file)){
		throw new Exceptions\FileInvalidException();
	}

	header('content-type: image/jpeg');
	header('x-sendfile: ' . $file);
	exit();
}
catch(Exceptions\FileInvalidException | FilesystemException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
