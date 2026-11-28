<?
/**
 * DELETE	/artworks/:artist-url-name
 */

use function Safe\session_start;

try{
	session_start();

	/** @var Artist $artist The `Artist` for this request, passed in from the router. */
	$artist = $resource ?? throw new Exceptions\ContributorNotFoundException();

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->IsArtworkAdmin){
		throw new Exceptions\PermissionsInvalidException();
	}

	try{
		$canonicalArtist = Artist::GetByName(Http::$Request->Body->Get('canonical-artist-name') ?? '');
	}
	catch(Exceptions\ContributorNotFoundException $ex){
		throw new Exceptions\ContributorNotFoundException('We couldn’t locate that artist.', 0, $ex);
	}

	$addAlternateName = Http::$Request->Body->Get('add-alternate-name', 'bool');

	if($addAlternateName){
		$canonicalArtist->AddAlternateName($artist->Name);
	}

	$artist->ReassignArtworkTo($canonicalArtist);
	$artist->Delete();

	$_SESSION['artist/delete/is-deleted'] = true;
	$_SESSION['artist/delete/artist'] = $artist;
	if($addAlternateName){
		$_SESSION['artist/delete/is-alternate-name-added'] = true;
	}

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $canonicalArtist->Url);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
catch(Exceptions\ContributorNotFoundException | Exceptions\ArtistHasArtworkException | Exceptions\ContributorExistsException $ex){
	// Missing resources return 404; invalid merge targets return to the form.
	if(!isset($artist)){
		Template::ExitWithCode(Enums\HttpCode::NotFound);
	}

	$_SESSION['artist/delete/exception'] = $ex;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $artist->DeleteUrl);
}
