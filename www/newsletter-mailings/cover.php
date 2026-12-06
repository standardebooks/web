<?
/**
 * GET	/newsletter-mailings/covers/:signature/:cover-path
 *
 * Serve a signed cover image embedded in a newsletter.
 */

try{
	$file = WEB_ROOT . EbookCoverImage::ResolveImagePath(Http::$Request->RelativeUri->getPath());
	if(!is_file($file)){
		throw new Exceptions\FileInvalidException();
	}

	header('content-type: image/jpeg');
	header('x-sendfile: ' . $file);
	exit();
}
catch(Exceptions\FileInvalidException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
