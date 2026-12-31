<?
$sponsors = [
	['url' => 'https://elevenreader.io/standard-ebooks', 'logo' => 'elevenreader.svg', 'alt' => 'ElevenReader: Turn ebooks into audio'],
	['url' => 'https://play.google.com/books', 'logo' => 'google-play-books.svg', 'alt' => 'Google Play Books: A global digital bookstore offering ebooks and audiobooks in more than 75 countries'],
];
shuffle($sponsors);
?>
	<footer>
		<p class="sponsor-header">
			<a href="/about#corporate-sponsors">Sponsored by</a>
		</p>
		<ul>
			<? foreach($sponsors as $sponsor){ ?>
				<li>
					<a href="<?= $sponsor['url'] ?>">
						<img src="/images/masthead/sponsors/<?= $sponsor['logo'] ?>" alt="<?= $sponsor['alt'] ?>" />
					</a>
				</li>
			<? } ?>
		</ul>
		<ul class="social-media">
			<li>
				<p>
					<a href="https://x.com/standardebooks" rel="me">X</a>
				</p>
			</li>
			<li>
				<p>
					<a href="https://www.facebook.com/standardebooks/" rel="me">Facebook</a>
				</p>
			</li>
			<li>
				<p>
					<a href="https://www.instagram.com/standardebooks/" rel="me">Instagram</a>
				</p>
			</li>
			<li>
				<p>
					<a href="https://mastodon.social/@standardebooks" rel="me">Mastodon</a>
				</p>
			</li>
			<li>
				<p>
					<a href="https://bsky.app/profile/standardebooks.org" rel="me">Bluesky</a>
				</p>
			</li>
		</ul>
		<p class="newsletter"><a href="/newsletter">Subscribe to our free newsletter</a></p>
		<ul class="nav-links">
			<li>
				<a href="/ebooks">Ebooks</a>
			</li>
			<li>
				<a href="/about">About</a>
			</li>
			<li>
				<a href="/blog">Blog</a>
			</li>
			<li>
				<a href="/contribute">Get Involved</a>
			</li>
			<li>
				<a href="/donate">Donate</a>
			</li>
		</ul>
		<ul class="nav-links">
			<li>
				<a href="https://github.com/standardebooks">GitHub</a>
			</li>
			<li>
				<a href="/bulk-downloads">Bulk downloads</a>
			</li>
			<li>
				<a href="/feeds">Ebook Feeds</a>
			</li>
			<li>
				<a href="/about/accessibility">Accessibility</a>
			</li>
			<li>
				<a href="/settings">Settings</a>
			</li>
			<? if(Session::$User !== null){ ?>
				<li>
					<a href="<?= Session::$User->Url ?>">Your account</a>
				</li>
			<? } ?>
			<li>
				<? if(Session::$User === null){ ?>
					<a href="/sessions/new">Log in</a>
				<? }else{ ?>
					<form method="<?= Enums\HttpMethod::Post->value ?>" action="<?= Session::$Url ?>">
						<input type="hidden" name="_method" value="<?= Enums\HttpMethod::Delete->value ?>" />
						<button type="submit">Log out</button>
					</form>
				<? } ?>
			</li>
		</ul>
		<p>Content produced by or for Standard Ebooks L<sup>3</sup>C is dedicated to the <a href="https://en.wikipedia.org/wiki/Public_domain">public domain</a> via the <a href="https://creativecommons.org/publicdomain/zero/1.0/" rel="license">CC0 1.0 Universal Public Domain Dedication</a>.</p>
		<p>Content not produced by or for Standard Ebooks L<sup>3</sup>C but displayed on this website may be subject to copyright.</p>
		<p>
			<a href="/">Standard Ebooks</a>
		</p>
	</footer>
</body>
</html>
