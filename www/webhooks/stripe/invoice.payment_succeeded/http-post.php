<?
/**
 * POST		/webhooks/stripe/invoice.payment_succeeded
 *
 * Record a successful recurring Stripe payment or a newsletter placement payment.
 */

use Safe\DateTimeImmutable;

$log = new Log();

try{
	$event = \Stripe\Webhook::constructEvent(Http::$Request->Body->RawBody, Http::$Request->Headers['stripe-signature'] ?? '', STRIPE_INVOICE_PAYMENT_SUCCEEDED_SIGNING_SECRET);

	$log->Queue($event->id . "\t" . 'Received Stripe ' . ($event->livemode ? '' : 'test') . ' event ' . $event->type . '.');

	if($event->type !== 'invoice.payment_succeeded' || !isset($event->data->object) || !$event->data->object instanceof \Stripe\Invoice){
		throw new Exceptions\WebhookException('Invalid Stripe event.');
	}

	$stripe = new \Stripe\StripeClient(['api_key' => STRIPE_API_KEY, 'stripe_version' => STRIPE_API_VERSION]);

	$invoice = $stripe->invoices->retrieve($event->data->object->id, ['expand' => ['payments', 'parent.subscription_details.subscription', 'customer']]);
	$stripeSubscription = $invoice->parent?->type === 'subscription_details' ? $invoice->parent->subscription_details?->subscription : null;
	$customer = $invoice->customer;

	if(
		$invoice->status !== 'paid'
		||
		$invoice->amount_paid <= 0
		||
		is_string($stripeSubscription)
	){
		http_response_code(Enums\HttpCode::NoContent->value);
		return;
	}

	if(!$customer instanceof \Stripe\Customer || $invoice->payments === null){
		throw new Exceptions\WebhookException('Incomplete Stripe data.');
	}

	// Find and record the successful PaymentIntent for the invoice.
	$subscription = null;
	foreach($invoice->payments->autoPagingIterator() as $invoicePayment){
		if($invoicePayment->status !== 'paid' || $invoicePayment->amount_paid <= 0 || $invoicePayment->payment->type !== 'payment_intent'){
			continue;
		}

		if(!isset($invoicePayment->payment->payment_intent) || !is_string($invoicePayment->payment->payment_intent) || $invoicePayment->status_transitions->paid_at === null){
			throw new Exceptions\WebhookException('Incomplete Stripe data.');
		}

		$paymentIntent = $stripe->paymentIntents->retrieve($invoicePayment->payment->payment_intent, ['expand' => ['latest_charge.balance_transaction']]);

		$payment = Payment::FromStripeWebhook($paymentIntent, $stripeSubscription ?? $invoice, $customer);
		$payment->CreatedAt = new DateTimeImmutable('@' . $invoicePayment->status_transitions->paid_at);

		if($stripeSubscription instanceof \Stripe\Subscription && $payment->Product !== Enums\ProductType::NewsletterPlacement){
			$subscription ??= Subscription::FromStripe($stripeSubscription);
		}

		try{
			Db::Transaction(function() use ($payment, $subscription, $stripeSubscription): void{
				// Clone the mutable records so each transaction attempt starts from the same state.
				$payment = clone $payment;

				if($payment->User !== null){
					$payment->User = clone $payment->User;
				}

				try{
					$payment->Create();
				}
				catch(Exceptions\UserNotFoundException $ex){
					if(!$ex->getPrevious() instanceof Exceptions\UserExistsException){
						throw $ex;
					}

					// A fresh transaction can see the competing user insert.
					throw new Exceptions\DatabaseTransactionRetryException('Could not find the user after a conflicting user insert.', previous: $ex);
				}

				if($subscription === null){
					$payment->SendAdminPurchaseEmail();
					return;
				}

				$subscription = clone $subscription;

				if($payment->UserId === null){
					throw new Exceptions\WebhookException('Stripe recurring payment has no user.');
				}

				$subscription->UserId = $payment->UserId;
				$subscription->Create();
				$payment->SubscriptionId = $subscription->SubscriptionId;
				$payment->Subscription = $subscription;
				Db::Query('update Payments set SubscriptionId = ? where PaymentId = ?', [$payment->SubscriptionId, $payment->PaymentId]);
				if($payment->Product === Enums\ProductType::PatronsCircle){
					$payment->ProcessPatronsCircleBenefits($subscription->CycleType, ($stripeSubscription->metadata['is_anonymous'] ?? null) !== 'false', null);
				}
				elseif($payment->Product === Enums\ProductType::CorporateSponsorship){
					$payment->SendAdminPurchaseEmail();
				}
			});
		}
		catch(Exceptions\PaymentExistsException){
			// The transaction was rolled back because this payment was already recorded.
		}
	}

	http_response_code(Enums\HttpCode::NoContent->value);
}
catch(Exceptions\UnsupportedStripeInvoiceException){
	http_response_code(Enums\HttpCode::NoContent->value);
}
catch(Exceptions\SubscriptionInvalidException $ex){
	$log->Queue('Ignoring unsupported Stripe subscription: ' . $ex->getMessage());
	$log->WriteQueue();
	http_response_code(Enums\HttpCode::NoContent->value);
}
catch(\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException | Exceptions\WebhookException $ex){
	$log->Queue('Invalid Stripe webhook: ' . $ex->getMessage());
	$log->WriteQueue();
	http_response_code(Enums\HttpCode::BadRequest->value);
}
catch(\Stripe\Exception\InvalidRequestException $ex){
	$log->Queue('Stripe webhook object retrieval failed with status ' . $ex->getHttpStatus() . '.');
	$log->WriteQueue();
	http_response_code($ex->getHttpStatus() == Enums\HttpCode::NotFound->value ? Enums\HttpCode::BadRequest->value : Enums\HttpCode::InternalServerError->value);
}
catch(\Stripe\Exception\ApiErrorException $ex){
	$log->Queue('Stripe webhook processing failed: Stripe API request failed with status ' . $ex->getHttpStatus() . '.');
	$log->WriteQueue();
	http_response_code(Enums\HttpCode::InternalServerError->value);
}
catch(Throwable $ex){
	$log->Queue('Stripe webhook processing failed: ' . $ex->getMessage());
	$log->WriteQueue();
	http_response_code(Enums\HttpCode::InternalServerError->value);
}
