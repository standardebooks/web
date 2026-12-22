<?= Template::Header(title: 'How to Conquer Complex Drama Formatting', isManual: true, highlight: 'contribute', description: 'A guide to formatting any complex plays or dramatic dialog sections.', canonicalUrl: '/contribute/how-tos/how-to-conquer-complex-drama-formatting') ?>
<main class="manual">
	<article class="step-by-step-guide">
		<h1>How to Conquer Complex Drama Formatting</h1>
		<p>Producing plays or structuring dramatic dialog sections can be daunting due to their intricate nature and unfamiliar formatting. Don’t panic! This comprehensive guide is designed to offer clear and concise explanations, along with practical examples, to help individuals navigate a wide range of situations with ease.</p>
		<aside class="alert">
			<p class="warning">Before you read</p>
			<p>
				<strong>Make sure to read the <a href="/manual/latest">Standard Ebooks Manual of Style</a> on drama structural patterns, semantics, and CSS before consulting this guide.</strong>
			</p>
		</aside>
		<details id="toc">
			<summary>Table of Contents</summary>
			<div>
				<ol>
					<li><p><a href="#splitting-files">Splitting files</a></p></li>
					<ol>
						<li><p><a href="#splitting-files-check-your-titles">Check your titles</a></p></li>
						<li><p><a href="#splitting-files-add-markers">Add markers</a></p></li>
						<li><p><a href="#splitting-files-make-a-template-file">Make a template file</a></p></li>
						<li><p><a href="#splitting-files-use-commands-and-positional-arguments">Use commands and positional arguments</a></p></li>
						<li><p><a href="#splitting-files-remove-unwanted-files">Remove unwanted files</a></p></li>
					</ol>
					<li><p><a href="#dramatis-personae">Dramatis personae</a></p></li>
					<ol>
						<li><p><a href="#dramatis-personae-semantics">Semantics</a></p></li>
						<li><p><a href="#dramatis-personae-typography">Typography</a></p></li>
						<li><p><a href="#dramatis-personae-descriptions">Descriptions</a></p></li>
						<li><p><a href="#dramatis-personae-example">Example</a></p></li>
					</ol>
					<li><p><a href="#bodymatter-file-semantics">Bodymatter file semantics</a></p></li>
					<ol>
						<li><p><a href="#bodymatter-file-semantics-play-without-acts">Play without acts</a></p></li>
						<li><p><a href="#bodymatter-file-semantics-acts-without-scenes">Acts without scenes</a></p></li>
						<li><p><a href="#bodymatter-file-semantics-acts-with-scenes">Acts with scenes</a></p></li>
						<li><p><a href="#bodymatter-file-semantics-play-in-a-collection">Play in a collection</a></p></li>
					</ol>
					<li><p><a href="#introductory-scene-descriptions">Introductory scene descriptions</a></p></li>
					<li><p><a href="#personas">Personas</a></p></li>
					<ol>
						<li><p><a href="#personas-typography">Typography</a></p></li>
						<li><p><a href="#personas-more-than-one">More than one</a></p></li>
						<li><p><a href="#personas-abbreviations">Abbreviations</a></p></li>
					</ol>
					<li><p><a href="#dialog">Dialog</a></p></li>
					<ol>
						<li><p><a href="#dialog-multiple-paragraphs">Multiple paragraphs</a></p></li>
						<li><p><a href="#dialog-prose-and-verse">Prose and verse</a></p></li>
						<li><p><a href="#dialog-stichomythia">Stichomythia</a></p></li>
						<li><p><a href="#dialog-ancient-greek-choral-sections">Ancient Greek choral sections</a></p></li>
					</ol>
					<li><p><a href="#stage-directions">Stage directions</a></p></li>
					<ol>
						<li><p><a href="#stage-directions-right-aligned-and-brackets">Right-aligned and brackets</a></p></li>
						<li><p><a href="#stage-directions-interrupting-dialog">Interrupting dialog</a></p></li>
						<li><p><a href="#stage-directions-attached-to-personas">Attached to personas</a></p></li>
						<li><p><a href="#stage-directions-song">“Song.”</a></p></li>
						<li><p><a href="#stage-directions-parentheses">Parentheses</a></p></li>
						<li><p><a href="#stage-directions-multiple-paragraphs">Multiple paragraphs</a></p></li>
						<li><p><a href="#stage-directions-a-stage-direction-for-a-stage-direction">A stage direction for a stage direction</a></p></li>
					</ol>
				</ol>
			</div>
		</details>
				<section id="splitting-files">
					<h2>1. Splitting files<a class="heading-permalink" href="#splitting-files" aria-label="Permalink"></a></h2>
				<p>Complete dramatic works are divided into acts, scenes, and sometimes short plays. The <code class="bash"><b>se</b> split-file</code> tool automatically uses prose book file structuring, semantics, and naming conventions. These five easy steps will help you avoid some manual work.</p>
						<section id="splitting-files-check-your-titles">
							<h3>1. Check your titles<a class="heading-permalink" href="#splitting-files-check-your-titles" aria-label="Permalink"></a></h3>
						<p>Instead of dealing with chapters, you need to check that your titles for acts, scenes, or short plays are marked with <code class="html"><span class="p">&lt;</span><span class="nt">h2</span><span class="p">&gt;</span></code> elements. Headers are usually incorrect or missing in play transcriptions.</p>
						</section>
						<section id="splitting-files-add-markers">
							<h3>2. Add markers<a class="heading-permalink" href="#splitting-files-add-markers" aria-label="Permalink"></a></h3>
						<p>Like novels, we add markers before the <code class="html"><span class="p">&lt;</span><span class="nt">h2</span><span class="p">&gt;</span></code> elements in the source file before splitting.</p>
						<code class="terminal"><span><b>perl</b> -pi -e <!--Single quote to prevent ! from becoming history expansion--><i>'s|&lt;h2|&lt;!--se:split--&gt;&lt;h2|g'</i> <u>src/epub/text/body.xhtml</u></span></code>
						</section>
						<section id="splitting-files-make-a-template-file">
							<h3>3. Make a template file<a class="heading-permalink" href="#splitting-files-make-a-template-file" aria-label="Permalink"></a></h3>
						<p>The <code class="bash"><b>se</b> split-file</code> tool defaults to a chapter template. To add the correct file semantics, we need to create the template file <code class="path">/src/epub/text/drama-template.xhtml</code>. If you wish to split the work into acts, you can copy and paste the following code to your new file:</p>
						<figure class="html full">
<code class="html full"><span class="cp">&lt;?xml version="1.0" encoding="utf-8"?&gt;</span>
<span class="p">&lt;</span><span class="nt">html</span> <span class="na">xmlns</span><span class="o">=</span><span class="s">"http://www.w3.org/1999/xhtml"</span> <span class="na">xmlns:epub</span><span class="o">=</span><span class="s">"http://www.idpf.org/2007/ops"</span> <span class="na">epub:prefix</span><span class="o">=</span><span class="s">"z3998: http://www.daisy.org/z3998/2012/vocab/structure/, se: https://standardebooks.org/vocab/1.0"</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"LANG"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">head</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">title</span><span class="p">&gt;</span>NUMERAL<span class="p">&lt;/</span><span class="nt">title</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">link</span> <span class="na">href</span><span class="o">=</span><span class="s">"../css/core.css"</span> <span class="na">rel</span><span class="o">=</span><span class="s">"stylesheet"</span> <span class="na">type</span><span class="o">=</span><span class="s">"text/css"</span><span class="p">/&gt;</span>
		<span class="p">&lt;</span><span class="nt">link</span> <span class="na">href</span><span class="o">=</span><span class="s">"../css/local.css"</span> <span class="na">rel</span><span class="o">=</span><span class="s">"stylesheet"</span> <span class="na">type</span><span class="o">=</span><span class="s">"text/css"</span><span class="p">/&gt;</span>
	<span class="p">&lt;/</span><span class="nt">head</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction z3998:drama"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"ID"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"chapter z3998:scene"</span><span class="p">&gt;</span>
			TEXT
		<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">html</span><span class="p">&gt;</span></code>
						</figure>
						<p>If you have a work that is a collection of short plays, you can use this code:</p>
						<figure class="html full">
<code class="html full"><span class="cp">&lt;?xml version="1.0" encoding="utf-8"?&gt;</span>
<span class="p">&lt;</span><span class="nt">html</span> <span class="na">xmlns</span><span class="o">=</span><span class="s">"http://www.w3.org/1999/xhtml"</span> <span class="na">xmlns:epub</span><span class="o">=</span><span class="s">"http://www.idpf.org/2007/ops"</span> <span class="na">epub:prefix</span><span class="o">=</span><span class="s">"z3998: http://www.daisy.org/z3998/2012/vocab/structure/, se: https://standardebooks.org/vocab/1.0"</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"LANG"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">head</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">title</span><span class="p">&gt;</span>NUMERAL<span class="p">&lt;/</span><span class="nt">title</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">link</span> <span class="na">href</span><span class="o">=</span><span class="s">"../css/core.css"</span> <span class="na">rel</span><span class="o">=</span><span class="s">"stylesheet"</span> <span class="na">type</span><span class="o">=</span><span class="s">"text/css"</span><span class="p">/&gt;</span>
		<span class="p">&lt;</span><span class="nt">link</span> <span class="na">href</span><span class="o">=</span><span class="s">"../css/local.css"</span> <span class="na">rel</span><span class="o">=</span><span class="s">"stylesheet"</span> <span class="na">type</span><span class="o">=</span><span class="s">"text/css"</span><span class="p">/&gt;</span>
	<span class="p">&lt;/</span><span class="nt">head</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">article</span> <span class="na">id</span><span class="o">=</span><span class="s">"ID"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:drama"</span><span class="p">&gt;</span>
			TEXT
		<span class="p">&lt;/</span><span class="nt">article</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">html</span><span class="p">&gt;</span></code>
						</figure>
						</section>
						<section id="splitting-files-use-commands-and-positional-arguments">
							<h3>4. Use commands and positional arguments<a class="heading-permalink" href="#splitting-files-use-commands-and-positional-arguments" aria-label="Permalink"></a></h3>
						<p>Now it’s time for <code class="bash"><b>se</b> split-file</code> to do some heavy lifting. With the help of positional arguments, we can simultaneously change the file names and which file template to use when we split the source file. You can see what arguments are available by running <code class="bash"><b>se</b> split-file -h</code>.</p>
						<p>If you are splitting the text into acts, you can use:</p>
						<code class="terminal"><span><b>se</b> split-file -f act-%n.xhtml -t src/epub/text/drama-template.xhtml src/epub/text/body.xhtml</span> <span><b>mv</b> act<i class="glob">*</i> src/epub/text/</span></code>
						<p>If you are splitting the text into scenes, you can adjust commands to be:</p>
						<code class="terminal"><span><b>se</b> split-file -f scene-%n.xhtml -t src/epub/text/drama-template.xhtml src/epub/text/body.xhtml</span> <span><b>mv</b> scene<i class="glob">*</i> src/epub/text/</span></code>
						</section>
						<section id="splitting-files-remove-unwanted-files">
							<h3>5. Remove unwanted files<a class="heading-permalink" href="#splitting-files-remove-unwanted-files" aria-label="Permalink"></a></h3>
						<p>Once we’re happy that the source file has been split correctly, we can remove <code class="path">body.xhtml</code> and <code class="path">drama-template.xhtml</code>.</p>
						<code class="terminal"><span><b>rm</b> src/epub/text/body.xhtml src/epub/text/drama-template.xhtml</span></code>
						</section>
				</section>
				<section id="dramatis-personae">
					<h2>2. Dramatis personae<a class="heading-permalink" href="#dramatis-personae" aria-label="Permalink"></a></h2>
				<p>The dramatis personae lists all of the characters in the play that might need to have an actor to portray them, regardless of whether or not they speak. It is frontmatter, to be included after any prefaces but before the half title page. All Standard Ebooks editions of plays include a dramatis personae; where the published text does include one, it is reproduced, with any missing characters added editorially. Where the published text does not include a dramatis personae, one should be created that lists all characters; typically, they should be in order of appearance, though minor non-speaking roles may discretionally be grouped at the end.</p>
				<section id="dramatis-personae-semantics">
					<h3>Semantics<a class="heading-permalink" href="#dramatis-personae-semantics" aria-label="Permalink"></a></h3>
				<p>The <code class="html"><span class="p">&lt;</span><span class="nt">body</span><span class="p">&gt;</span></code> element has the semantic inflection of <code class="bash"><span class="s">frontmatter</span></code>, <code class="bash"><span class="s">z3998:fiction</span></code>, and <code class="bash"><span class="s">z3998:drama</span></code>; the <code class="html"><span class="p">&lt;</span><span class="nt">section</span><span class="p">&gt;</span></code> element has the semantic inflection of <code class="bash"><span class="s">z3998:dramatis-personae</span></code>.</p>
				</section>
				<section id="dramatis-personae-typography">
					<h3>Typography<a class="heading-permalink" href="#dramatis-personae-typography" aria-label="Permalink"></a></h3>
				<p>Most plays have periods after each character description. Make sure to remove the ending periods of each list item, except for abbreviations. The letter case of various speakers can vary widely for stylistic purposes. Convert the speakers’ names and descriptions into sentence cases. Remove any bold, caps, or small-caps styling for personas.</p>
				</section>
				<section id="dramatis-personae-descriptions">
					<h3>Descriptions<a class="heading-permalink" href="#dramatis-personae-descriptions" aria-label="Permalink"></a></h3>
				<p>Any descriptions are placed in <code class="html"><span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span></code> elements after the list of speakers and end with periods.</p>
				</section>
				<section id="dramatis-personae-example">
					<h3>Example<a class="heading-permalink" href="#dramatis-personae-example" aria-label="Permalink"></a></h3>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"frontmatter z3998:fiction z3998:drama"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"dramatis-personae"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:dramatis-personae"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">h2</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"title"</span><span class="p">&gt;</span>Dramatis Personae<span class="p">&lt;/</span><span class="nt">h2</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">ul</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">li</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Don Pedro, Prince of Arragon<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">li</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">li</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">li</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Don John, his bastard brother<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">li</span><span class="p">&gt;</span>
			...
			<span class="p">&lt;</span><span class="nt">li</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Messengers, watch, attendants, <span class="p">&lt;</span><span class="nt">abbr</span> <span class="na">class</span><span class="o">=</span><span class="s">"eoc"</span><span class="p">&gt;</span>etc.<span class="p">&lt;/</span><span class="nt">abbr</span><span class="p">&gt;&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">li</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">ul</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Scene: Messina.<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				</section>
				<section id="bodymatter-file-semantics">
					<h2>3. Bodymatter file semantics<a class="heading-permalink" href="#bodymatter-file-semantics" aria-label="Permalink"></a></h2>
				<p>Plays can come in all shapes and sizes, and no two plays look alike. Figuring out where to place play semantics can be very confusing! Here are some basic play structures to show where play semantics go.</p>
				<section id="bodymatter-file-semantics-play-without-acts">
					<h3>Play without acts<a class="heading-permalink" href="#bodymatter-file-semantics-play-without-acts" aria-label="Permalink"></a></h3>
				<p>Some plays are not divided into acts. These plays are placed in a single file named after the play. <code class="bash"><span class="s">z3998:drama</span></code> and <code class="bash"><span class="s">z3998:scene</span></code> are located in the top-level section.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"ID"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:drama z3998:scene"</span><span class="p">&gt;</span>
	...
	<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				<p>Some single-act plays do have scene sections, which are divided into section elements in the file with the <code class="bash"><span class="s">z3998:scene</span></code> semantic.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"ID"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:drama"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"scene-1"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:scene"</span><span class="p">&gt;</span>
			...
		<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="bodymatter-file-semantics-acts-without-scenes">
					<h3>Acts without scenes<a class="heading-permalink" href="#bodymatter-file-semantics-acts-without-scenes" aria-label="Permalink"></a></h3>
				<p>Some plays are divided in to acts without scene sections. The body element contains the <code class="bash"><span class="s">z3998:drama</span></code> semantic; the top-level section element contains both <code class="bash"><span class="s">chapter</span></code> and <code class="bash"><span class="s">z3998:scene</span></code> semantics.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction z3998:drama"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"act-1"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"chapter z3998:scene"</span><span class="p">&gt;</span>
	...
	<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="bodymatter-file-semantics-acts-with-scenes">
					<h3>Acts with scenes<a class="heading-permalink" href="#bodymatter-file-semantics-acts-with-scenes" aria-label="Permalink"></a></h3>
				<p>If a multi-act play has scene sections, the top-level section only has the <code class="bash"><span class="s">chapter</span></code> semantic, and the scene section elements are tagged with <code class="bash"><span class="s">z3998:scene</span></code>.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction z3998:drama"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"act-1"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"chapter"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">h2</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"label"</span><span class="p">&gt;</span>Act<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:ordinal z3998:roman"</span><span class="p">&gt;</span>I<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">h2</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">section</span> <span class="na">id</span><span class="o">=</span><span class="s">"scene-1-1"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:scene"</span><span class="p">&gt;</span>
			...
		<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">section</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="bodymatter-file-semantics-play-in-a-collection">
					<h3>Play in a collection<a class="heading-permalink" href="#bodymatter-file-semantics-play-in-a-collection" aria-label="Permalink"></a></h3>
				<p>The rarest case encountered is a collection of short plays. Each play is in its own file, with article elements tagged with <code class="bash"><span class="s">z3998:drama</span></code>.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">body</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"bodymatter z3998:fiction"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">article</span> <span class="na">id</span><span class="o">=</span><span class="s">"ID"</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:drama"</span><span class="p">&gt;</span>
		...
	<span class="p">&lt;/</span><span class="nt">article</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">body</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				</section>
				<section id="introductory-scene-descriptions">
					<h2>4. Introductory scene descriptions<a class="heading-permalink" href="#introductory-scene-descriptions" aria-label="Permalink"></a></h2>
				<p>Speakers mentioned in scene descriptions are wrapped in <code class="html"><span class="p">&lt;</span><span class="nt">b</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span></code> elements.</p>
				<figure class="wrong html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">h3</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"label"</span><span class="p">&gt;</span>Scene<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:ordinal z3998:roman"</span><span class="p">&gt;</span>I<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">h3</span><span class="p">&gt;</span>
<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>London. The Queen’s apartments.<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span></code>
				</figure>
				<figure class="corrected html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">h3</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"label"</span><span class="p">&gt;</span>Scene<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">span</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:ordinal z3998:roman"</span><span class="p">&gt;</span>I<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">h3</span><span class="p">&gt;</span>
<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>London. The <span class="p">&lt;</span><span class="nt">b</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Queen’s<span class="p">&lt;/</span><span class="nt">b</span><span class="p">&gt;</span> apartments.<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="personas">
					<h2>5. Personas<a class="heading-permalink" href="#personas" aria-label="Permalink"></a></h2>
				<section id="personas-typography">
					<h3>Typography<a class="heading-permalink" href="#personas-typography" aria-label="Permalink"></a></h3>
				<p>Names, titles, or other speakers are in title case and without ending periods.</p>
				</section>
				<section id="personas-more-than-one">
					<h3>More than one<a class="heading-permalink" href="#personas-more-than-one" aria-label="Permalink"></a></h3>
				<p>Sometimes multiple speakers talk at the same time. The containing <code class="html"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span></code> element has the <code class="bash"><span class="s">together</span></code> class. The speakers are all placed in a <code class="html"><span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span></code> element with <code class="html"><span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span></code> elements in between the names.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span> <span class="na">class</span><span class="o">=</span><span class="s">"together"</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>First Lord<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
	Second Lord<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>Alcibiades banished!<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="personas-abbreviations">
					<h3>Abbreviations<a class="heading-permalink" href="#personas-abbreviations" aria-label="Permalink"></a></h3>
				<p>Expand all abbreviated personas, whether its the speakers’ names or ordinals.</p>
				<figure class="wrong html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>1st Serv.<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				<figure class="corrected html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>First Servant<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				</section>
				<section id="dialog">
					<h2>6. Dialog<a class="heading-permalink" href="#dialog" aria-label="Permalink"></a></h2>
				<section id="dialog-multiple-paragraphs">
					<h3>Multiple paragraphs<a class="heading-permalink" href="#dialog-multiple-paragraphs" aria-label="Permalink"></a></h3>
				<p>When there is more than one paragraph of dialog you will use <code class="html"><span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span></code> elements.</p><figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Bianca<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Now let me see if I can construe it:<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>“<span class="p">&lt;</span><span class="nt">i</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"la"</span><span class="p">&gt;</span>Hic ibat Simois<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>,” I know you not, “<span class="p">&lt;</span><span class="nt">i</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"la"</span><span class="p">&gt;</span>hic est Sigeia tellus<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>,” I trust you not; “<span class="p">&lt;</span><span class="nt">i</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"la"</span><span class="p">&gt;</span>Hic steterat Priami<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>,” take heed he hear us not, “<span class="p">&lt;</span><span class="nt">i</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"la"</span><span class="p">&gt;</span>regia<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>,” presume not, “<span class="p">&lt;</span><span class="nt">i</span> <span class="na">xml:lang</span><span class="o">=</span><span class="s">"la"</span><span class="p">&gt;</span>celsa senis<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>,” despair not.<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="dialog-prose-and-verse">
					<h3>Prose and verse<a class="heading-permalink" href="#dialog-prose-and-verse" aria-label="Permalink"></a></h3>
				<p>In certain complex plays, you may encounter a mix of prose and verse in a character’s speech. Verse is surrounded by <code class="html"><span class="p">&lt;</span><span class="nt">div</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:verse"</span><span class="p">&gt;</span></code>.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Costard<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">div</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:verse"</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>My sweet ounce of man’s flesh! my incony Jew! <span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Exit <span class="p">&lt;</span><span class="nt">b</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Moth<span class="p">&lt;/</span><span class="nt">b</span><span class="p">&gt;</span>.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">div</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span> <span class="na">class</span><span class="o">=</span><span class="s">"continued"</span><span class="p">&gt;</span>Now will I look to his remuneration. Remuneration! O, that’s the Latin word for three farthings: three farthings⁠—remuneration.⁠—“What’s the price of this inkle?”⁠—“One penny.”⁠—“No, I’ll give you a remuneration:” why, it carries it. Remuneration! why, it is a fairer name than French crown. I will never buy and sell out of this word.<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="dialog-stichomythia">
					<h3>Stichomythia<a class="heading-permalink" href="#dialog-stichomythia" aria-label="Permalink"></a></h3>
				<p><i>Stichomythia</i> is a technique used in drama where two speakers engage in a rapid or intense exchange of alternating dialog. Here is an example found in William Shakespeare’s <i><a href="/ebooks/william-shakespeare/a-midsummer-nights-dream">A Midsummer Night’s Dream</a></i>.</p>
				<figure class="full-width">
					<img src="images/drama-formatting-1.png" alt="Five sections of dialog use stichomythia. The second section of dialog continues where the first section has left off. This pattern continues and creates a staircase effect."/>
				</figure>
				<p>This highlights moments of conflict, urgency, or intense emotion and conveys dynamic interactions between characters. Unfortunately, there is no great way to format this technique with clear, predictable structuring. The text displayed has no additional indents or margins.</p>
				</section>
				<section id="dialog-ancient-greek-choral-sections">
					<h3>Ancient Greek choral sections<a class="heading-permalink" href="#dialog-ancient-greek-choral-sections" aria-label="Permalink"></a></h3>
				<p>Ancient Greek drama can contain choral sections where each stanza is labeled as strophe, antistrophe, or epode. The sections are numbered if a chorus sings/chants a pattern of strophic, antistrophic, and epodic units. The labels are formatted with italics, parentheses around the label, and right-alignment.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Chorus<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:song"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">div</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">header</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Strophe 1<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">header</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">div</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">div</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">header</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Antistrophe 1<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">header</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">div</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">div</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">header</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>Epode 1<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">header</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">div</span><span class="p">&gt;</span>
		...
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				<figure class="css full">
<code class="css full"><span class="o">[</span><span class="nt">epub</span><span class="o">|</span><span class="nt">type</span><span class="o">~=</span><span class="s2">"z3998:song"</span><span class="o">]</span> <span class="nt">div</span> <span class="o">+</span> <span class="nt">div</span><span class="p">{</span>
	<span class="k">margin-top</span><span class="p">:</span> <span class="mi">1</span><span class="kt">em</span><span class="p">;</span>
<span class="p">}</span>

<span class="o">[</span><span class="nt">epub</span><span class="o">|</span><span class="nt">type</span><span class="o">~=</span><span class="s2">"z3998:song"</span><span class="o">]</span> <span class="nt">header</span> <span class="nt">p</span><span class="p">{</span>
	<span class="k">font-style</span><span class="p">:</span> <span class="kc">italic</span><span class="p">;</span>
	<span class="k">text-align</span><span class="p">:</span> <span class="kc">right</span><span class="p">;</span>
<span class="p">}</span>

<span class="o">[</span><span class="nt">epub</span><span class="o">|</span><span class="nt">type</span><span class="o">~=</span><span class="s2">"z3998:song"</span><span class="o">]</span> <span class="nt">header</span> <span class="nt">p</span><span class="p">::</span><span class="nd">before</span><span class="p">{</span>
	<span class="k">content</span><span class="p">:</span> <span class="s2">"("</span><span class="p">;</span>
	<span class="k">font-style</span><span class="p">:</span> <span class="kc">normal</span><span class="p">;</span>
<span class="p">}</span>

<span class="o">[</span><span class="nt">epub</span><span class="o">|</span><span class="nt">type</span><span class="o">~=</span><span class="s2">"z3998:song"</span><span class="o">]</span> <span class="nt">header</span> <span class="nt">p</span><span class="p">::</span><span class="nd">after</span><span class="p">{</span>
	<span class="k">content</span><span class="p">:</span> <span class="s2">")"</span><span class="p">;</span>
	<span class="k">font-style</span><span class="p">:</span> <span class="kc">normal</span><span class="p">;</span>
<span class="p">}</span></code>
				</figure>
				</section>
				</section>
				<section id="stage-directions">
					<h2>7. Stage directions<a class="heading-permalink" href="#stage-directions" aria-label="Permalink"></a></h2>
				<section id="stage-directions-right-aligned-and-brackets">
					<h3>Right-aligned and brackets<a class="heading-permalink" href="#stage-directions-right-aligned-and-brackets" aria-label="Permalink"></a></h3>
				<p>Some stage direction have only an opening bracket and are right-aligned, like exit or exeunt stage directions. These are formatted like other inline stage directions and placed at the end of the preceding dialog. Compare how the following page scan source is structured in HTML.</p>
				<figure class="full-width">
					<img src="images/drama-formatting-2.png" alt="The stage direction “Goes.” is right-aligned and is preceded by a left bracket."/>
				</figure>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Festus<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:verse"</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Now will I prove thee liar for that word,<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>And that the very vastest out of Hell.<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>With perfect condemnation I abjure<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>My soul; my nature doth abhor itself;<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
			<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>I have a soul to spare! <span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Goes.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-interrupting-dialog">
					<h3>Interrupting dialog<a class="heading-permalink" href="#stage-directions-interrupting-dialog" aria-label="Permalink"></a></h3>
				<p>Occasionally, there is a stage direction row in the middle of the dialog. For the second half of the dialog, the first child of the row is an empty <code class="html"><span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span></code> element. Do not use the <code class="bash"><span class="s">together</span></code> class for this, as the interrupting stage direction usually doesn’t pertain to the speaker.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Autolycus<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>I understand the business, I hear it: to have an open ear, a quick eye, and a nimble hand, is necessary for a cut-purse; a good nose is requisite also, to smell out work for the other senses. I see this is the time that the unjust man doth thrive. What an exchange had this been without boot! What a boot is here with this exchange! Sure the gods do this year connive at us, and we may do any thing extempore. The prince himself is about a piece of iniquity, stealing away from his father with his clog at his heels: if I thought it were a piece of honesty to acquaint the king withal, I would not do’t: I hold it the more knavery to conceal it; and therein am I constant to my profession.<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span>
<span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Re-enter <span class="p">&lt;</span><span class="nt">b</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Clown<span class="p">&lt;/</span><span class="nt">b</span><span class="p">&gt;</span> and <span class="p">&lt;</span><span class="nt">b</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Shepherd<span class="p">&lt;/</span><span class="nt">b</span><span class="p">&gt;</span>.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span>
<span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>Aside, aside; here is more matter for a hot brain: every lane’s end, every shop, church, session, hanging, yields a careful man work.<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-attached-to-personas">
					<h3>Attached to personas<a class="heading-permalink" href="#stage-directions-attached-to-personas" aria-label="Permalink"></a></h3>
				<p>Some stage directions are attached to the persona. These directions are placed in <code class="html"><span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span></code> elements with the dialog. For <i>prose dialog</i>, the stage direction is on the same line as the dialog. For <i>verse dialog</i>, the stage direction is in a separate paragraph before the dialog. The stage direction is not part of the meter; the meter sets specific line lengths and emphasis.</p>
				<figure class="full-width">
					<img src="images/drama-formatting-3.png" alt="The stage direction “entering” is attached to the persona “Festus”."/>
				</figure>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Festus<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Entering.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">div</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:verse"</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>It is I.<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>I said we should be sure to meet thee here:<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>For I have brought one who would speak with thee.<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">div</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-song">
					<h3>“Song.”<a class="heading-permalink" href="#stage-directions-song" aria-label="Permalink"></a></h3>
				<p>Some songs are given a title or just labeled as “Song.” Treat these as stage direction rows.</p>
				<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Song.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span>
<span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:persona"</span><span class="p">&gt;</span>Amiens<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">blockquote</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:song"</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Under the greenwood tree<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Who loves to lie with me,<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>And turn his merry note<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Unto the sweet bird’s throat,<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Come hither, come hither, come hither:<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>Here shall he see<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>No enemy<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
				<span class="p">&lt;</span><span class="nt">br</span><span class="p">/&gt;</span>
				<span class="p">&lt;</span><span class="nt">span</span><span class="p">&gt;</span>But winter and rough weather.<span class="p">&lt;/</span><span class="nt">span</span><span class="p">&gt;</span>
			<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">blockquote</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-parentheses">
					<h3>Parentheses<a class="heading-permalink" href="#stage-directions-parentheses" aria-label="Permalink"></a></h3>
				<p>If there are parentheses inside of stage direction, leave them as is.</p>
<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>The neighbour (a woman) passes the hut, and listens to a call from within.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-multiple-paragraphs">
					<h3>Multiple paragraphs<a class="heading-permalink" href="#stage-directions-multiple-paragraphs" aria-label="Permalink"></a></h3>
				<p>When a stage direction spans multiple paragraphs, each paragraph should be marked with <code class="html"><span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span></code>.</p>
<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">p</span><span class="p">&gt;</span>
			<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>...<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
		<span class="p">&lt;/</span><span class="nt">p</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				<section id="stage-directions-a-stage-direction-for-a-stage-direction">
					<h3>A stage direction for a stage direction<a class="heading-permalink" href="#stage-directions-a-stage-direction-for-a-stage-direction" aria-label="Permalink"></a></h3>
				<p>If there is a stage direction for a stage direction, they should not be combined. Instead, each direction should be marked individually with <code class="html"><span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span></code>.</p>
<figure class="html full">
<code class="html full"><span class="p">&lt;</span><span class="nt">tr</span><span class="p">&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">/&gt;</span>
	<span class="p">&lt;</span><span class="nt">td</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Choristers, singing.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
		<span class="p">&lt;</span><span class="nt">i</span> <span class="na">epub:type</span><span class="o">=</span><span class="s">"z3998:stage-direction"</span><span class="p">&gt;</span>Music.<span class="p">&lt;/</span><span class="nt">i</span><span class="p">&gt;</span>
	<span class="p">&lt;/</span><span class="nt">td</span><span class="p">&gt;</span>
<span class="p">&lt;/</span><span class="nt">tr</span><span class="p">&gt;</span></code>
				</figure>
				</section>
				</section>
	</article>
</main>
<?= Template::Footer() ?>
