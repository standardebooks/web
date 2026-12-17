<?= Template::Header(title: 'Help', description: 'Help with Standard Ebooks.', canonicalUrl: '/help') ?>
<main>
	<section class="narrow">
		<h1>Help</h1>
		<ul>
			<li>
				<p>
					<a href="/help/how-to-use-our-ebooks">How to use our ebooks</a>
				</p>
			</li>
			<li>
				<p>
					<a href="/help/how-to-add-an-opds-feed-to-your-ereader">How to add an OPDS feed to your ereader</a>
				</p>
			</li>
			<li>
				<p>
					<a href="/donate">Make a donation in support of free, beautiful literature</a>
				</p>
			</li>
			<? if(Session::$User === null){ ?>
				<li>
					<p>
						<a href="/sessions/new">Log in to manage your recurring donation</a>
					</p>
				</li>
			<? }elseif(Session::$User->HasActiveSubscription){ ?>
				<li>
					<p>
						<a href="<?= Session::$User->Url ?>">Manage your recurring donation</a>
					</p>
				</li>
			<? } ?>
		</ul>
	</section>
</main>
<?= Template::Footer() ?>
