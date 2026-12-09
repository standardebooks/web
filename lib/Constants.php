<?
use Safe\DateTimeImmutable;
use function Safe\get_cfg_var;
use function Safe\define;
use function Safe\preg_replace;

const NOW = new DateTimeImmutable();
const LATEST_CONTINENTAL_US_TZ = new DateTimeZone('America/Juneau');
/** This timestamp should be used for Public Domain Day calculations. */
const PD_NOW = new DateTimeImmutable('now', LATEST_CONTINENTAL_US_TZ);
define('PD_YEAR', intval(PD_NOW->format('Y')) - 96);
define('PD_STRING', 'January 1, ' . (PD_YEAR + 1));
const SITE_TZ = new DateTimeZone('America/Chicago');
define('SITE_TZ_STRING', preg_replace('/^.+\//u', '', SITE_TZ->getName()) . ' time');

const SITE_STATUS_LIVE = 		'live';
const SITE_STATUS_DEV =			'dev';

define('SITE_STATUS', get_cfg_var('app.site_status')); // Set in the PHP INI configuration for both CLI and FPM. Have to use `define()` and not `const` so we can use a function.

if(SITE_STATUS == SITE_STATUS_LIVE){
	/** No trailing slash. */
	define('SITE_DOMAIN', 'standardebooks.org');
}
else{
	/** No trailing slash. */
	define('SITE_DOMAIN', 'standardebooks.test');
}

const SITE_URL =			'https://' . SITE_DOMAIN;
const SITE_ROOT =			'/standardebooks.org';
const WEB_ROOT =			SITE_ROOT . '/web/www';
const REPOS_PATH =			SITE_ROOT . '/ebooks';
const TEMPLATES_PATH =			SITE_ROOT . '/web/templates';
const MANUAL_PATH =			WEB_ROOT . '/manual';
const EBOOKS_DIST_PATH =		WEB_ROOT . '/ebooks/';
const ARTWORK_IMAGES_UPLOAD_PATH =	'/images/artworks';
const BLOG_POST_IMAGES_UPLOAD_PATH =	'/images/blog-posts';

const EBOOKS_IDENTIFIER_ROOT =		'https://standardebooks.org';
const EBOOKS_IDENTIFIER_PREFIX =	EBOOKS_IDENTIFIER_ROOT . '/ebooks/';

define('IPREGISTRY_API_KEY', get_cfg_var('se.secrets.ipregistry_co.api_key'));

define('TSI_API_KEY', get_cfg_var('se.secrets.tsi.api_key'));
define('TSI_ACCOUNT_NAME', get_cfg_var('se.secrets.tsi.account_name'));

const DATABASE_DEFAULT_DATABASE = 	'se';
/** The maximum amount of rows to insert per batch in `Db::MultiInsert()`. This can't be too large, otherwise inserts with lots of data (like multiple HTML documents) can run into the `max_allowed_packet` limit. */
const DATABASE_INSERT_BATCH_SIZE = 250;

/** Must be an IP address, not a name like `localhost`. */
const DATABASE_SEARCH_HOST = '127.0.0.1';
const DATABASE_SEARCH_PORT = '9306';
const DATABASE_SEARCH_MAXIMUM_QUERY_LENGTH = 100;
const DATABASE_SEARCH_MAXIMUM_MATCHES = 2147483647;

const EBOOKS_PER_PAGE = 12;
const EBOOKS_MAX_PER_PAGE = 60;
const EBOOKS_MAX_STRING_LENGTH = 250;
const EBOOKS_MAX_LONG_STRING_LENGTH = 500;
/** In bytes. */
const EBOOK_SINGLE_PAGE_SIZE_WARNING = 3 * 1024 * 1024; // 3145728 bytes.

const EBOOK_SEARCH_WEIGHT_TITLE = 10;
const EBOOK_SEARCH_WEIGHT_AUTHORS = 8;
const EBOOK_SEARCH_WEIGHT_COLLECTIONS = 3;
const EBOOK_SEARCH_WEIGHT_TOC_ENTRIES = EBOOK_SEARCH_WEIGHT_TITLE;

const ARTWORK_THUMBNAIL_HEIGHT = 350;
const ARTWORK_THUMBNAIL_WIDTH = 350;
const ARTWORK_PER_PAGE = 20;
const ARTWORK_MAX_STRING_LENGTH = 250;
const ARTWORK_MAX_TAGS = 15;
const ARTWORK_IMAGE_MINIMUM_WIDTH = 300;
const ARTWORK_IMAGE_MINIMUM_HEIGHT = 300;

const BLOG_POST_MAX_STRING_LENGTH = 250;

const DONATION_DEFAULT_AMOUNT = 25;

const PATRONS_CIRCLE_MONTHLY_COST = 15;
const PATRONS_CIRCLE_YEARLY_COST = 150;
const STRIPE_ONE_TIME_DONATION_AMOUNTS = [25, 50, 75, 100];
const STRIPE_DONATION_AMOUNTS = [
	'month' => ['join' => [15, 30, 45], 'donate' => [5, 10]],
	'year' => ['join' => [150, 200, 250], 'donate' => [75, 100, 125]],
];
const STRIPE_API_VERSION = '2026-09-30.endive';
define('STRIPE_API_KEY', get_cfg_var('se.secrets.stripe.api_key'));
define('STRIPE_CHECKOUT_SESSION_COMPLETED_SIGNING_SECRET', get_cfg_var('se.secrets.stripe.checkout_session_completed_signing_secret'));
define('STRIPE_INVOICE_PAYMENT_SUCCEEDED_SIGNING_SECRET', get_cfg_var('se.secrets.stripe.invoice_payment_succeeded_signing_secret'));
define('STRIPE_CUSTOMER_SUBSCRIPTION_DELETED_SIGNING_SECRET', get_cfg_var('se.secrets.stripe.customer_subscription_deleted_signing_secret'));
define('STRIPE_CHARGE_UPDATED_SIGNING_SECRET', get_cfg_var('se.secrets.stripe.charge_updated_signing_secret'));
define('STRIPE_CHARGE_REFUNDED_SIGNING_SECRET', get_cfg_var('se.secrets.stripe.charge_refunded_signing_secret'));
if(SITE_STATUS == SITE_STATUS_LIVE){
	define('STRIPE_DONATION_PRODUCT_ID', 'prod_VUi1AKFfAZERED');
	define('STRIPE_PATRONS_CIRCLE_PRODUCT_ID', 'prod_VUi1D8oTogsghI');
	define('STRIPE_CORPORATE_SPONSORSHIP_PRODUCT_ID', 'prod_Vm8LV8asGlauoI');
	define('STRIPE_NEWSLETTER_PLACEMENT_PRODUCT_ID', 'prod_VWHTfAI8OX0l1v');
}
else{
	define('STRIPE_DONATION_PRODUCT_ID', 'prod_VPYhC07Gpm4kth');
	define('STRIPE_PATRONS_CIRCLE_PRODUCT_ID', 'prod_VPYhE1mp4wbqFa');
	define('STRIPE_CORPORATE_SPONSORSHIP_PRODUCT_ID', 'prod_SECorporateSponsorshipTest');
	define('STRIPE_NEWSLETTER_PLACEMENT_PRODUCT_ID', 'prod_VWHTfAI8OX0l1v');
}

const SHORT_DOWNLOAD_COUNT = 35;
const LONG_DOWNLOAD_COUNT = 100;

const RESULTS_MAX_PER_PAGE = 100;

const AWS_SES_REGION = 'us-east-2';
const AWS_SES_MAX_EMAILS_PER_SECOND = 10;
const AWS_MAX_ATTACHMENT_BYTES = 2000000;
const AWS_CREDENTIALS_PATH = SITE_ROOT . '/config/aws/standardebooks.org-ses/credentials';

const NEWSLETTER_UNSUBSCRIBE_URL_VARIABLE = 'SE_UNSUBSCRIBE_URL';
const NEWSLETTER_FIRST_NAME_VARIABLE = 'SE_FIRST_NAME';
const PATRONS_CIRCLE_NEWS_NEWSLETTER_ID = 3;
const NEWSLETTER_DEFAULT_FROM_EMAIL_ADDRESS = 'admin@e.standardebooks.org';

const HTTP_REQUEST_USER_AGENT = 'Standard Ebooks website';

define('ADMIN_EMAIL_ADDRESS', get_cfg_var('se.secrets.email.admin_email_address'));
define('ACCOUNTING_EMAIL_ADDRESS', get_cfg_var('se.secrets.email.accounting_email_address'));
define('EDITOR_IN_CHIEF_EMAIL_ADDRESS', get_cfg_var('se.secrets.email.editor_in_chief_email_address'));
define('SUPPORT_EMAIL_ADDRESS', get_cfg_var('se.secrets.email.support_email_address'));

const ACCOUNTING_FROM_NAME = 'SE Donation Bot';
const SUPPORT_FROM_NAME = 'Standard Ebooks';

const EDITOR_IN_CHIEF_NAME = 'Alex Cabal';

const AVERAGE_READING_WORDS_PER_MINUTE = 275;

/** If we get GitHub push requests featuring these repos, silently ignore instead of returning an error. */
const GITHUB_IGNORED_REPOS =		['tools', 'manual', 'web', 'sublime-text-se-plugin'];

/** Must be writable by `www-data` Unix user. */
const EMAIL_LOG_FILE_PATH =		'/var/log/local/' . SITE_DOMAIN . '-email.log';
