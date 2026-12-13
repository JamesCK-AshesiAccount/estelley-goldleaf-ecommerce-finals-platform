<?php
declare(strict_types=1);
namespace App\Services;

// I used AI explanations and suggestions to help with this part: customer-facing explanations; payment remains verified by PaymentService.
final class CareProgress
{
    public static function message(array $request): array
    {
        $status=$request['display_status'];
        if (in_array($status,['available','quoted'],true) && ((int)$request['valid_until']<=time() || (int)$request['confirmed_start']<=time())) {
            return ['Proposal expired','Please wait for a revised proposal before accepting or paying. No booking is confirmed.'];
        }
        return match ($status) {
            'requested'=>['Request received — awaiting review','There is nothing to pay yet. We will review your preferred date, support needs and availability, then post a proposal here. Check Your care requests for the response; automatic email and SMS updates are not available.'],
            'available'=>['Your visit proposal is ready','Review the date, arrangements and fee below. If they suit you, accept the proposal and continue to test payment before the expiry time. Your visit is not confirmed until payment is verified.'],
            'quoted'=>['Your quotation is ready','Review the agreed scope, date and total below. Accept only if you agree, then continue to test payment before the quotation expires. No payment is taken by accepting alone.'],
            'accepted'=>['Proposal accepted — payment required',($request['payment_state']??'')==='review'?'Your payment needs review. Do not pay again. The booking is not confirmed; the administrator must resolve the payment.':'Open your linked order below to complete test payment. The payment deadline is shown on the order. Your booking is not yet confirmed.'],
            'confirmed'=>['Booking confirmed','Your test payment has been verified. The agreed arrangements are recorded below. No real healthcare visit is scheduled while payments remain in test mode.'],
            'declined'=>['We cannot fulfil this request','Review the explanation below. No payment is due. You can submit a new request with different arrangements.'],
            'cancelled'=>['Request cancelled','This request is no longer proceeding. Do not make a new payment for it. Any payment already sent requires administrator review.'],
            'expired'=>['Payment window expired','This booking was not confirmed within its payment window. Do not pay using an old checkout link. Submit a new request; any late payment requires administrator review.'],
            default=>['Request update','Review the latest arrangements below.'],
        };
    }
}
