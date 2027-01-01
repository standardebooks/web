<?
use Safe\DateTimeImmutable;

$pdYear = 2027;
$pdPublicationYear = $pdYear - 96;

// Condense getting all `Ebook`s into one DB query, and sort them at the PHP level, instead of doing so many separate queries to get each `Ebook`.
$identifiers = [
	'https://standardebooks.org/ebooks/virginia-woolf/the-waves',
	'https://standardebooks.org/ebooks/william-faulkner/sanctuary',
	'https://standardebooks.org/ebooks/pearl-s-buck/the-good-earth',
	'https://standardebooks.org/ebooks/dashiell-hammett/the-glass-key',
	'https://standardebooks.org/ebooks/erich-maria-remarque/the-road-back/a-w-wheen',
	'https://standardebooks.org/ebooks/arthur-ransome/swallowdale',
	'https://standardebooks.org/ebooks/kate-obrien/without-my-cloak',
	'https://standardebooks.org/ebooks/agatha-christie/the-sittaford-mystery',
	'https://standardebooks.org/ebooks/willa-cather/shadows-on-the-rock',
	'https://standardebooks.org/ebooks/dorothy-m-richardson/dawns-left-hand',
	'https://standardebooks.org/ebooks/dorothy-l-sayers/the-five-red-herrings',
	'https://standardebooks.org/ebooks/p-g-wodehouse/if-i-were-you',
	'https://standardebooks.org/ebooks/the-detection-club/the-floating-admiral',
	'https://standardebooks.org/ebooks/robert-raynolds/brothers-in-the-west',
	'https://standardebooks.org/ebooks/edgar-rice-burroughs/tarzan-the-invincible',
	'https://standardebooks.org/ebooks/carolyn-keene/the-secret-at-shadow-ranch',
	'https://standardebooks.org/ebooks/franklin-w-dixon/what-happened-at-midnight',
];

$ebooks = Db::Query('select e.* from Ebooks e left outer join EbookPlaceholders ep using (EbookId) where Identifier in ' . Db::CreateSetSql($identifiers), $identifiers, Ebook::class);

$ebooksWithDescriptions = [];

foreach($ebooks as $ebook){
	$description = '';

	switch($ebook->Identifier){
		case 'https://standardebooks.org/ebooks/dashiell-hammett/the-glass-key':
			$description = '<p>Considered by many to be <a href="/ebooks/dashiell-hammett">Hammett’s</a> finest novel (alongside <i><a href="/ebooks/dashiell-hammett/the-maltese-falcon">The Maltese Falcon</a></i>), <i>The Glass Key</i> follows the devoted fixer of a crooked politician who uncovers the murder of a senator’s son. These two novels earned Hammett wide praise from aficionados across generations for his pioneering use of realism in detective fiction.</p>';
			break;
		case 'https://standardebooks.org/ebooks/pearl-s-buck/the-good-earth':
			$description = '<p><a href="/ebooks/pearl-s-buck">Pearl S. Buck’s</a> landmark novel tells the story of how a young farmer and a former slave begin married life and go on to build a successful family together in China at the turn of the twentieth century. The novel was hugely popular, and the sympathetic characters helped introduce Americans to China, a country then still largely a mystery to the general American public.</p>';
			break;
		case 'https://standardebooks.org/ebooks/kate-obrien/without-my-cloak':
			$description = '<p><a href="/ebooks/kate-obrien">Kate O’Brien’s</a> multiple-award-winning saga follows a family of middle-class forage merchants as they struggle against the pressure of societal expectations in Victorian Ireland. Can a family learn to be happy in the sometimes narrow roles society imposes, while keeping up with the fast technological changes brought on by the industrial revolution?</p>';
			break;
		case 'https://standardebooks.org/ebooks/agatha-christie/the-sittaford-mystery':
			$description = '<p>A séance in a sleepy village alerts of a murder. When Inspector Narracott goes to investigate, he butts heads with amateur sleuth Emily Trefusis, kicking off an adventure that touches all of the inhabitants of Sittaford and the mysteries they’re hiding.</p>';
			break;
		case 'https://standardebooks.org/ebooks/frank-w-dixon/what-happened-at-midnight':
			$description = '<p>The next entry in the <a href="/collections/the-hardy-boys">Hardy Boys</a> series, <i>What Happened at Midnight</i> follows the famous boy detectives as Joe Hardy himself disappears from a festive party. Has someone from their past come back for revenge, or is this a new foe who has finally outwitted the plucky boys?</p>';
			break;
		case 'https://standardebooks.org/ebooks/erich-maria-remarque/the-road-back/a-w-wheen':
			$description = '<p><a href="/ebooks/erich-maria-remarque">Erich Maria Remarque’s</a> sequel to his landmark novel <i><a href="/ebooks/erich-maria-remarque/all-quiet-on-the-western-front/a-w-wheen">All Quiet on the Western Front</a></i> follows German soldiers returning from the trenches and trying to re-integrate into civilian life. Local Germans have a romanticized view of the war that doesn’t match the reality of the horror of the trenches. Can a soldier ever escape their bloody past?</p>';
			break;
		case 'https://standardebooks.org/ebooks/dorothy-l-sayers/the-five-red-herrings':
			$description = '<p>An extremely abrasive artist is found dead after a night of merrymaking with colleagues. <a href="/collections/lord-peter-wimsey">Lord Peter Wimsey</a> suspects foul play—but with so many suspects, who could possibly be the murderer?</p>';
			break;
		case 'https://standardebooks.org/ebooks/p-g-wodehouse/if-i-were-you':
			$description = '<p>The Earl of Droitwich is engaged to the rich and beautiful Violet by arrangement. While visiting his country home, his childhood nurse Bella comes to visit with her son Syd, a barber, and manicurist Polly. Bella soon reveals a family secret that comedically upends the family’s entire class system.</p>';
			break;
		case 'https://standardebooks.org/ebooks/the-detection-club/the-floating-admiral':
			$description = '<p><i>The Floating Admiral</i> is remarkable for being the first chain-written novel by the <a href="/ebooks/the-detection-club">Detection Club</a>, in which its members, including <a href="/ebooks/agatha-christie">Agatha Christie</a>, <a href="/ebooks/dorothy-l-sayers">Dorothy L. Sayers</a>, <a href="/ebooks/ronald-a-knox">Ronald A. Knox</a>, <a href="/ebooks/freeman-wills-crofts">Freeman Wills Crofts</a>, <a href="/ebooks/g-k-chesterton">G. K. Chesterton</a>, and more, collaborated to write one chapter each until the mystery is solved. In it, Admiral Penistone is found floating down the river, in a boat owned by the vicar, stabbed through the heart. Can Inspector Rudge find his killer?</p>';
			break;
		case 'https://standardebooks.org/ebooks/virginia-woolf/the-waves':
			$description = '<p>Critics and scholars regard <i>The Waves</i> as the culmination of <a href="/ebooks/virginia-woolf">Virginia Woolf’s</a> experimental stream-of-consciousness style, perhaps made most famous by <i><a href="/ebooks/virginia-woolf/mrs-dalloway">Mrs. Dalloway</a></i>. In it we follow six characters from childhood to adulthood as their consiciousnesses seem to weave together. Many of them were inspired by writers Woolf personally knew, like <a href="/ebooks/e-m-forster">E. M. Forster</a>, <a href="/ebooks/t-s-eliot">T. S. Eliot</a>, and <a href="/ebooks/lytton-strachey">Lytton Strachey</a>.</p>';
			break;
		case 'https://standardebooks.org/ebooks/robert-raynolds/brothers-in-the-west':
			$description = '<p>David and Charles are free spirits who live in nature. When one day they meet a struggling French immigrant and the young woman under his care, they embark on an adventure to free her from a life chained to a bitter and paranoid man.</p>
				<p><a href="/ebooks/robert-raynolds">Raynolds’</a> first novel explores the different forms of passion that can exist between men and women across various stages in life, how survival in the wild depends on adaptability and past experiences, and how tragedy and good fortune can both bring together and separate people in unexpected ways.</p>';
			break;
		case 'https://standardebooks.org/ebooks/william-faulkner/sanctuary':
			$description = '<p>When her drunken date wrecks his car on a remote country road, the daughter of a powerful judge is stranded overnight at a decaying mansion controlled by violent bootleggers, plunging her into a waking nightmare.</p><p><i>Sanctuary</i> was <a href="/ebooks/william-faulkner">Faulkner’s</a> breakthrough novel, achieving both commercial and critical success. Its sordid subject matter and gritty and explicit sex and violence cemented Faulkner’s reputation as a master of the Southern Gothic.</p>';
			break;
		case 'https://standardebooks.org/ebooks/arthur-ransome/swallowdale':
			$description = '<p>The sequel to <a href="/ebooks/arthur-ransome">Arthur Ransome’s</a> beloved <i><a href="/ebooks/arthur-ransome/swallows-and-amazons">Swallows and Amazons</a></i>, <i>Swallowdale</i> finds the Walker and Beckett families returning to the Lake District for another summer of cozy adventure.</p>';
			break;
		case 'https://standardebooks.org/ebooks/edgar-rice-burroughs/tarzan-the-invincible':
			$description = '<p>Outsiders have arrived in Tarzan’s domain: An international cabal from Russia, America, and Arabia have gathered in Africa with the goal of plunging the West back into a worldwide war. When Tarzan discovers their dangerous aims, he and his friends must use cunning, strength, and more than a few well-aimed arrows to thwart them and save the lives of millions.</p>';
			break;
		case 'https://standardebooks.org/ebooks/carolyn-keene/the-secret-at-shadow-ranch':
			$description = '<p>Amateur sleuth <a href="/collections/nancy-drew-mystery-stories">Nancy Drew’s</a> friends George Fayne and Bess Marvin invite her to spend the summer at a ranch in Arizona. While there, they enjoy horseback riding and hikes in the mountain, but find themselves drawn to a young girl who appears to be mistreated by her guardian. Where did she come from—and was she kidnapped?</p>';
			break;
		case 'https://standardebooks.org/ebooks/franklin-w-dixon/what-happened-at-midnight':
			$description = '<p>The <a href="/collections/the-hardy-boys">Hardy boys</a> and their friends are enjoying themselves at a party at Chet Morton’s farm when Joe Hardy suddenly disappears without a trace. Eager to keep everyone calm, the guests decide it was a practical joke, but Frank Hardy isn’t so sure. Has someone from their past come back for revenge, or is this a new foe who has finally outwitted the famous amateur sleuths?</p>';
			break;
		case 'https://standardebooks.org/ebooks/willa-cather/shadows-on-the-rock':
			$description = '<p>Euclide Auclair and his young daughter Cecile are French colonists in Quebec at the end of the 17th century. The story traces a year in the lives of this father and daughter as they weave into and out of the orbits of historical figures like Louis de Buade de Frontenac, François de Laval, and Jean-Baptiste de La Croix de Chevrières de Saint-Vallier, all while struggling to build a new life in the harsh wilderness of the New World.</p>';
			break;
		case 'https://standardebooks.org/ebooks/dorothy-m-richardson/dawns-left-hand':
			$description = '<p>The tenth entry in <a href="/ebooks/dorothy-m-richardson">Richardson’s</a> epic <a href="collections/pilgrimage">Pilgrimage</a> series, <i>Dawn’s Left Hand</i> sees the series protagonist, Miriam, return home. She meets a socialist with whom she has an affair—whose character is based on <a href="/ebooks/h-g-wells">H. G. Wells</a>—and a young woman with whom she develops an impassioned relationship. Like the rest of the series, the novel is a vignette in a larger life, written in a stream-of-consciousness style.</p>';
			break;
	}

	$ebooksWithDescriptions[array_search($ebook->Identifier, $identifiers)] = ['ebook' => $ebook, 'description' => $description];
}

ksort($ebooksWithDescriptions);

?><?= Template::Header(title: 'Public Domain Day ' . $pdYear . ' in Literature - Blog', highlight: 'blog', description: 'Read about the new ebooks Standard Ebooks is releasing for Public Domain Day ' . $pdYear . '!', coverUrl: '/images/old-library@2x.jpg', css: ['/css/public-domain-day.css']) ?>
<main>
	<section class="narrow blog has-hero">
		<nav class="breadcrumbs" aria-label="Breadcrumbs"><a href="/blog">Blog</a> →</nav>
		<hgroup>
			<h1>Public Domain Day <?= $pdYear ?> in Literature</h1>
			<p>Read <?= number_format(sizeof($identifiers)) ?> of the best books entering the public domain in <?= $pdYear ?></p>
		</hgroup>
		<picture data-caption="Old Library. Stanisław Żukowski, 1916">
			<source srcset="/images/old-library@2x.avif 2x, /images/old-library.avif 1x" type="image/avif"/>
			<source srcset="/images/old-library@2x.jpg 2x, /images/old-library.jpg 1x" type="image/jpeg"/>
			<img src="/images/old-library@2x.jpg" alt="The library of a private home."/>
		</picture>
		<p>Happy Public Domain Day!</p>
		<p>Around the world, people celebrate Public Domain Day on January 1, the day in which copyright expires on some older works and they enter the public domain in many different countries.</p>
		<p>When the U.S. Constitution was drafted it was envisioned that copyright terms would be limited in order to “promote the Progress of Science and useful Arts,” initially up to twenty-eight years.</p>
		<p>Ever since then, powerful corporations have repeatedly extended the length of copyright terms to promote their profit and not society’s progress. Thanks to their tireless lobbying, work only enters the public domain in the U.S. ninety-five years after publication, keeping our cultural heritage locked away from us for nearly a hundred years.</p>
		<p>2019 was first year in almost a century in which a significant amount of art and literature once again entered the U.S. public domain, free for anyone in the U.S. to read, use, share, remix, build upon, and enjoy. Ever since then, January 1 has been celebrated as Public Domain Day. At Standard Ebooks, we’ve prepared some of the year’s biggest literary hits for you to read this January 1.</p>
		<hr class="fleuron"/>
		<p><strong>On January 1, <?= $pdYear ?>, books published in <?= $pdPublicationYear ?> enter the U.S. public domain.</strong></p>
		<p>This includes famous books by <a href="/ebooks/virginia-woolf">Virginia Woolf</a> and <a href="/ebooks/william-faulkner">William Faulkner</a>, along with <a href="/ebooks/pearl-s-buck">Pearl S. Buck’s</a> <a href="/collections/pulitzer-prize-for-fiction-winners">Pulitzer-winning</a> <i><a href="/ebooks/pearl-s-buck/the-good-earth">The Good Earth</a></i>, plus the novel considered by many to be <a href="/ebooks/dashiell-hammett/the-glass-key">Dashiell Hammett’s finest</a>, along with a <a href="/ebooks/the-detection-club/the-floating-admiral">mystery</a> written jointly by the top mystery writers of the era including <a href="/ebooks/agatha-christie">Agatha Christie</a>, <a href="/ebooks/dorothy-l-sayers">Dorothy L. Sayers</a>, <a href="/ebooks/g-k-chesterton">G. K. Chesterton</a>, and <a href="/ebooks/ronald-a-knox">Ronald A. Knox</a>. We also see books by <a href="/ebooks/erich-maria-remarque">Erich Maria Remarque</a>, <a href="/ebooks/arthur-ransome/swallowdale">Arthur Ransome</a>, <a href="/ebooks/willa-cather/shadows-on-the-rock">Willa Cather</a>, and <a href="/ebooks/dorothy-m-richardson/dawns-left-hand">Dorothy M. Richardson</a> enter the U.S. public domain, becoming free for anyone in the U.S. to read, use, and re-use.</p>
		<p>Our long-time friends at the Public Domain Review have written about some <a href="https://publicdomainreview.org/blog/2027/01/public-domain-day-2027/">other things that enter the public domain this year</a>, too, and <a href="https://blog.archive.org/2026/12/31/welcome-to-the-public-domain-in-2027/">so have our friends at the Internet Archive</a>.</p>
		<p>These past few months at Standard Ebooks, our volunteers have been working hard to prepare a selection of the books published in <?= $pdPublicationYear ?> in advance of Public Domain Day. We’re excited to finally be able to share these <strong><?= number_format(sizeof($identifiers)) ?> new free ebooks</strong> with you!</p>
		<? if(sizeof($ebooksWithDescriptions) == 0){ ?>
			<p class="empty">We’re still preparing these free ebooks for Public Domain Day. Check back on January 1!</p>
		<? }else{ ?>
			<? if(PD_NOW < new DateTimeImmutable('January 1, ' . $pdYear . ' 8:00 AM', SITE_TZ)){ ?>
				<aside class="alert">
					<p>It’s not Public Doman Day yet — these books will be revealed and available to download for free on January 1, <?= $pdYear ?>.</p>
				</aside>
			<? } ?>
			<ul class="public-domain-day">
				<? foreach($ebooksWithDescriptions as $ebookGroup){ ?>
					<li>
						<div>
							<a href="<?= $ebookGroup['ebook']->Url ?>">
								<?= Template::RealisticEbook(ebook: $ebookGroup['ebook']) ?>
							</a>
						</div>
						<div>
							<h2>
								<a href="<?= $ebookGroup['ebook']->Url ?>"><?= Formatter::EscapeHtml($ebookGroup['ebook']->Title) ?></a>
							</h2>
							<p class="byline">by <a href="<?= $ebookGroup['ebook']->AuthorsUrl ?>"><?= Formatter::EscapeHtml($ebookGroup['ebook']->Authors[0]->Name) ?></a></p>
							<? if(sizeof($ebookGroup['ebook']->CollectionMemberships) > 0){ ?>
								<div class="collections">
									<? foreach($ebookGroup['ebook']->GetCollectionsHtml(false) as $line){ ?>
										<p><?= $line ?></p>
									<? } ?>
								</div>
							<? } ?>
							<?= $ebookGroup['description'] ?>
							<? if(!$ebookGroup['ebook']->IsPlaceholder()){ ?>
								<p class="download-link">
									<a href="<?= $ebookGroup['ebook']->Url ?>">Download and read for free →</a>
								</p>
							<? } ?>
						</div>
					</li>
				<? } ?>
			</ul>
		<? } ?>
		<?= Template::DonationDrive() ?>
	</section>
</main>
<?= Template::Footer() ?>
