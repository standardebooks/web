<?
namespace Enums;

enum ProductType: string{
	case PatronsCircle = 'patrons_circle';
	case CorporateSponsorship = 'corporate_sponsorship';
	case NewsletterPlacement = 'newsletter_placement';

	/**
	 * Identify the Standard Ebooks product billed by Stripe.
	 */
	public static function FromStripeProductId(string $productId): ?self{
		return match($productId){
			STRIPE_PATRONS_CIRCLE_PRODUCT_ID => self::PatronsCircle,
			STRIPE_CORPORATE_SPONSORSHIP_PRODUCT_ID => self::CorporateSponsorship,
			STRIPE_NEWSLETTER_PLACEMENT_PRODUCT_ID => self::NewsletterPlacement,
			default => null,
		};
	}
}
