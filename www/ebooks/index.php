<?
use function Safe\preg_match;

$page = Http::$Request->QueryString->Get('page', 'int') ?? 1;
$perPage = Http::$Request->QueryString->Get('per-page', 'int') ?? EBOOKS_PER_PAGE;
$query = Http::$Request->QueryString->Get('query') ?? '';
$requestedTags = Http::$Request->QueryString->Get('tags', 'array') ?? [];
$tags = array_values(array_filter($requestedTags, 'is_string'));
$view = Enums\ViewType::tryFrom(Http::$Request->QueryString->Get('view') ?? '') ?? Enums\ViewType::Grid;
$sort = Enums\EbookSortType::tryFrom(Http::$Request->QueryString->Get('sort') ?? '') ?? Enums\EbookSortType::Default;
$queryString = '';
$queryStringParams = [];
$queryStringWithoutPage = '';
$pageUrl = '/ebooks';

try{
	if($perPage <= 0 || $perPage > RESULTS_MAX_PER_PAGE){
		$perPage = EBOOKS_PER_PAGE;
	}

	if($perPage > EBOOKS_MAX_PER_PAGE){
		$perPage = EBOOKS_MAX_PER_PAGE;
	}

	if($sort == Enums\EbookSortType::Default){
		if($query != ''){
			$sort = Enums\EbookSortType::Relevance;
		}
		else{
			$sort = Enums\EbookSortType::Newest;
		}
	}

	// Malformed query: Can't sort by `Relevance` if `$query` is empty.
	// This could happen if the user was looking at `Relevance` results, then deleted the query and hit the Filter button.
	if($sort == Enums\EbookSortType::Relevance && $query == ''){
		$sort = Enums\EbookSortType::Newest;
	}

	if(($sort == Enums\EbookSortType::Newest && $query == '') || $sort == Enums\EbookSortType::Relevance){
		$sort = Enums\EbookSortType::Default;
	}

	if(sizeof($tags) == 1 && mb_strtolower($tags[0], 'utf-8') == 'all'){
		$tags = [];
	}

	if($query != ''){
		$queryStringParams['query'] = $query;
	}

	if(sizeof($tags) > 0){
		$queryStringParams['tags'] = $tags;
	}

	// If we're passed string values that are the same as the defaults, don't include them in the query string so that we can have cleaner query strings in the navigation footer.
	if($view != Enums\ViewType::Grid){
		$queryStringParams['view'] = $view->value;
	}

	if($sort != Enums\EbookSortType::Default){
		$queryStringParams['sort'] = $sort->value;
	}

	if($perPage !== EBOOKS_PER_PAGE){
		$queryStringParams['per-page'] = $perPage;
	}

	if($page > 1){
		$queryStringParams['page'] = $page;
	}

	ksort($queryStringParams);

	// If all we did was select one tag, redirect the user to `/subjects/<TAG>` instead of `/ebooks?tag[0]=<TAG>`.
	if(sizeof($tags) == 1 && $query == '' && preg_match('|^/ebooks|iu', Http::$Request->RelativeUri->getPath())){
		unset($queryStringParams['tags']);
		$queryStringWithoutTags = http_build_query($queryStringParams);
		$url = '/subjects/' . $tags[0];
		if($queryStringWithoutTags != ''){
			$url .= '?' . $queryStringWithoutTags;
		}
		header('location: ' . $url);
		exit();
	}

	// We only have one tag, change the page URL used for back/next links to `/subjects/<TAG>`.
	if(sizeof($tags) == 1 && $query == ''){
		$pageUrl = '/subjects/' . $tags[0];
		unset($queryStringParams['tags']);
	}

	$queryString = http_build_query($queryStringParams);

	unset($queryStringParams['page']);
	$queryStringWithoutPage = http_build_query($queryStringParams);

	$canonicalUrl = SITE_URL . $pageUrl;

	if($queryString != ''){
		$canonicalUrl .= '?' . $queryString;
	}

	$result = Ebook::GetAllByFilter($query != '' ? $query : null, $tags, $sort, $page, $perPage, Enums\EbookReleaseStatusFilter::All);
	$pageDescription = 'Page ' . $result->Page . ' of the Standard Ebooks free ebook library';
	$pageTitle = 'Browse Standard Ebooks';
	$pageHeader = 'Browse Ebooks';

	if($result->Page > 1){
		$pageTitle .= ', page ' . $result->Page;
	}
}
catch(Exceptions\PageOutOfBoundsException $ex){
	Template::RedirectToResultsPage($ex->RealPageNumber);
}
?><?= Template::Header(title: $pageTitle, highlight: 'ebooks', description: $pageDescription, canonicalUrl: $canonicalUrl) ?>
<main class="ebooks" typeof="schema:SearchResultsPage" about="<?= Formatter::EscapeHtml($canonicalUrl) ?>">
	<h1><?= $pageHeader ?></h1>
	<nav class="ebooks-navigation">
		<ul>
			<li><a href="/collections">Browse by collection</a></li>
			<li><a href="/authors">Browse by author</a></li>
		</ul>
	</nav>
	<?= Template::DonationDrive() ?>

	<?= Template::DonationAlert() ?>

	<?= Template::SearchForm(query: $query, tags: $tags, sort: $sort, view: $view, perPage: $perPage) ?>

	<? if(sizeof($result->Results) == 0){ ?>
		<p class="no-results">No ebooks matched your filters. You can try different filters, or <a href="/ebooks">browse all of our ebooks</a>.</p>
	<? }else{ ?>
		<?= Template::EbookGrid(ebooks: $result->Results, view: $view) ?>
	<? } ?>
	<? if(sizeof($result->Results) > 0){ ?>
		<nav class="pagination" aria-label="Pagination">
			<a<? if($result->Page > 1){ ?> href="<?= $pageUrl ?>?page=<?= $result->Page - 1 ?><? if($queryStringWithoutPage != ''){ ?>&amp;<?= Formatter::EscapeHtml($queryStringWithoutPage) ?><? } ?>" rel="prev"<? }else{ ?> aria-disabled="true"<? } ?>>Back</a>
			<ol>
			<? for($i = 1; $i < $result->TotalPages + 1; $i++){ ?>
				<li>
					<a <? if($result->Page == $i){ ?>aria-current="page" href="#"<? }else{ ?>href="<?= $pageUrl ?>?page=<?= $i ?><? if($queryStringWithoutPage != ''){ ?>&amp;<?= Formatter::EscapeHtml($queryStringWithoutPage) ?><? } ?>"<? } ?>><?= $i ?></a>
				</li>
			<? } ?>
			</ol>
			<a<? if($result->Page < $result->TotalPages){ ?> href="<?= $pageUrl ?>?page=<?= $result->Page + 1 ?><? if($queryStringWithoutPage != ''){ ?>&amp;<?= Formatter::EscapeHtml($queryStringWithoutPage) ?><? } ?>" rel="next"<? }else{ ?> aria-disabled="true"<? } ?>>Next</a>
		</nav>
	<? } ?>

	<p class="feeds-alert">We also have <a href="/bulk-downloads">bulk ebook downloads</a> and a <a href="/collections">list of collections</a> available, as well as <a href="/feeds">ebook catalog feeds</a> for use directly in your ereader app or RSS reader.</p>
	<? if(sizeof($result->Results) > 0 && $query == '' && sizeof($tags) == 0 && $result->Page == 1){ ?>
		<?= Template::ContributeAlert() ?>
	<? } ?>
</main>
<?= Template::Footer() ?>
