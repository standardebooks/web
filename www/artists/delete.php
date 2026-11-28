<?
/**
 * GET		/artworks/:artist-url-name/delete
 */

use function Safe\session_start;
use function Safe\session_unset;

try{
	session_start();

	$artist = Artist::GetByUrlName(Http::$Request->QueryString->Get('artist-url-name'));

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->IsArtworkAdmin){
		throw new Exceptions\PermissionsInvalidException();
	}

	$exception = Http::$Request->Session->Get('artist/delete/exception', Exceptions\AppException::class);

	// We got here because an operation had errors and the user has to try again.
	if($exception){
		http_response_code(Enums\HttpCode::UnprocessableContent->value);
		session_unset();
	}
}
catch(Exceptions\ContributorNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
?><?= Template::Header(title: 'Delete ' . $artist->Name, css: ['/css/artwork.css']) ?>
<main>
	<section class="narrow">
		<nav class="breadcrumbs" aria-label="Breadcrumbs">
			<a href="/artworks">Artworks</a> → <a href="<?= $artist->Url ?>"><?= Formatter::EscapeHtml($artist->Name) ?></a> →
		</nav>
		<h1>Delete</h1>

		<?= Template::Error(exception: $exception) ?>

		<p>Are you sure you want to permanently delete <?= Formatter::EscapeHtml($artist->Name) ?>?</p>
		<form method="<?= Enums\HttpMethod::Post->value ?>" action="<?= $artist->Url ?>">
			<input type="hidden" name="_method" value="<?= Enums\HttpMethod::Delete->value ?>" />
			<label class="icon user">
				<span>Canonical artist</span>
				<span>Reassign artwork by <?= Formatter::EscapeHtml($artist->Name) ?> to this artist.</span>
				<datalist id="artist-names-except-this-artist">
					<? foreach(Artist::GetAll() as $a){ ?>
						<? if($a->ContributorId != $artist->ContributorId){ ?>
							<option value="<?= Formatter::EscapeHtml($a->Name) ?>"><?= Formatter::EscapeHtml($a->Name) ?>, d. <? if($a->DeathYear !== null){ ?><?= $a->DeathYear ?><? }else{ ?>unknown<? } ?></option>
							<? foreach($a->AlternateNames as $alternateName){ ?>
								<option value="<?= Formatter::EscapeHtml($alternateName) ?>"><?= Formatter::EscapeHtml($alternateName) ?>, d. <? if($a->DeathYear !== null){ ?><?= Formatter::EscapeHtml((string)$a->DeathYear) ?><? }else{ ?>unknown<? } ?></option>
							<? } ?>
						<? } ?>
					<? } ?>
				</datalist>
				<input
					type="text"
					name="canonical-artist-name"
					list="artist-names-except-this-artist"
					required="required"
				/>
			</label>

			<label>
				<input type="hidden" name="add-alternate-name" value="false" />
				<input
					type="checkbox"
					name="add-alternate-name" />
				<span>Add “<?= Formatter::EscapeHtml($artist->Name) ?>” as an alternate name of the canonical artist</span>
			</label>

			<div class="footer">
				<button class="delete">Delete artist</button>
			</div>
		</form>
	</section>
</main>
<?= Template::Footer() ?>
