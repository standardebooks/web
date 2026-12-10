<?
/**
 * POST		/users/:user-identifier/patrons
 */

use function Safe\session_start;

try{
	session_start();

	/** @var User $user The `User` for this request, passed in from the router. */
	$user = $resource ?? throw new Exceptions\UserNotFoundException();

	if(Session::$User === null){
		throw new Exceptions\LoginRequiredException();
	}

	if(!Session::$User->Benefits->CanEditUsers){
		throw new Exceptions\PermissionsInvalidException();
	}

	$paymentMode = Http::$Request->Body->Get('payment-mode') ?? 'new';
	$payment = new Payment();
	$patron = new Patron();
	$patron->FillFromRequestBody();
	$patron->UserId = $user->UserId;
	$patron->User = $user;

	if($paymentMode === 'existing'){
		$payment->TransactionId = Http::$Request->Body->Get('existing-payment-transaction-id') ?? '';

		if($payment->TransactionId === ''){
			throw new Exceptions\FieldInvalidException('Enter a payment transaction ID.');
		}

		if(mb_strlen($payment->TransactionId) > 80){
			throw new Exceptions\StringTooLongException('transaction ID');
		}
	}
	elseif($paymentMode === 'new'){
		$payment->FillFromRequestBody();
		$payment->UserId = $user->UserId;
		$payment->Validate(requireFee: true);
	}
	else{
		throw new Exceptions\FieldInvalidException('Select a payment option.');
	}

	$patron->Validate();

	Db::Transaction(function() use ($paymentMode, $payment, $patron, $user): void{
		// Clone the submitted objects so each attempt starts without rolled-back state.
		$payment = clone $payment;
		$patron = clone $patron;
		$user = clone $user;
		$payment->User = $user;
		$patron->User = $user;

		// Serialize patron creation for this user before recording or assigning any payment.
		Db::Query('select UserId from Users where UserId = ? for update', [$user->UserId]);
		if(Db::QueryBool('select PatronId from Patrons where UserId = ? and EndedAt is null limit 1 for update', [$user->UserId])){
			throw new Exceptions\PatronExistsException();
		}

		if($paymentMode === 'existing'){
			$payment = Db::Query('
				select *
				from Payments
				where TransactionId = ?
				for update
			', [$payment->TransactionId], Payment::class)[0] ?? throw new Exceptions\PaymentNotFoundException('No payment was found with that transaction ID.');

			if($payment->UserId !== null && $payment->UserId !== $user->UserId){
				throw new Exceptions\FieldInvalidException('This payment belongs to another user.');
			}
			if($payment->RefundedAt !== null){
				throw new Exceptions\FieldInvalidException('This payment has been refunded.');
			}

			if($payment->IsRecurring && $payment->SubscriptionId === null && $payment->Processor === Enums\PaymentProcessorType::FracturedAtlas){
				// A recorded Fractured Atlas payment can be recurring without a subscription when it was imported without a user.
				$subscription = Db::Query('
					select * from Subscriptions
					where UserId = ? and Processor = ? and CycleType = ? and EndedAt is null
					order by CreatedAt desc, SubscriptionId desc
					limit 1
				', [$user->UserId, $payment->Processor, Enums\CycleType::Monthly], Subscription::class)[0] ?? null;

				if($subscription === null){
					$subscription = new Subscription();
					$subscription->UserId = $user->UserId;
					$subscription->CreatedAt = $payment->CreatedAt;
					$subscription->Processor = $payment->Processor;
					$subscription->Amount = $payment->Amount;
					$subscription->CycleType = Enums\CycleType::Monthly;
					$subscription->Create();
				}

				$payment->SubscriptionId = $subscription->SubscriptionId;
			}
			elseif($payment->IsRecurring && $payment->SubscriptionId !== null && !Db::QueryBool('select SubscriptionId from Subscriptions where SubscriptionId = ? and UserId = ?', [$payment->SubscriptionId, $user->UserId])){
				throw new Exceptions\FieldInvalidException('This payment is linked to a subscription that does not belong to this user.');
			}

			// Keep the recorded payment details and attach the payment to the patron's account.
			Db::Query('update Payments set UserId = ?, SubscriptionId = ? where PaymentId = ?', [$user->UserId, $payment->SubscriptionId, $payment->PaymentId]);
		}
		else{
			$payment->Create();
		}

		$patron->SubscriptionId = null;
		$patron->QualifyingPaymentId = $payment->PaymentId;
		if($payment->IsRecurring){
			$patron->SubscriptionId = $payment->SubscriptionId;
			$patron->QualifyingPaymentId = null;
		}
		$patron->CreatedAt = $payment->CreatedAt;
		$patron->Validate(payment: $payment);
		$patron->Create(sendWelcomeEmail: false);
	});

	$_SESSION['patron/create/is-created'] = true;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $user->Url);
}
catch(Exceptions\UserNotFoundException){
	Template::ExitWithCode(Enums\HttpCode::NotFound);
}
catch(Exceptions\LoginRequiredException){
	Template::RedirectToLogin();
}
catch(Exceptions\PermissionsInvalidException){
	Template::ExitWithCode(Enums\HttpCode::Forbidden);
}
catch(Exceptions\FieldInvalidException | Exceptions\PatronExistsException | Exceptions\PaymentExistsException | Exceptions\PaymentNotFoundException | Exceptions\StringTooLongException | Exceptions\ValidationException $ex){
	$_SESSION['patron/create/payment-mode'] = $paymentMode;
	$_SESSION['patron/create/payment'] = $payment;
	$_SESSION['patron/create/patron'] = $patron;
	$_SESSION['patron/create/exception'] = $ex;

	http_response_code(Enums\HttpCode::SeeOther->value);
	header('location: ' . $user->Url . '/patrons/new');
}
