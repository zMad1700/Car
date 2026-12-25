<x-mail::message>
# Car Rental — Refund {{ ucfirst($refund->status) }}

Hello **{{ $booking->customer->name }}**,

@if ($refund->status === 'approved')
Your refund request for booking **`{{ $booking->reference_code }}`** has been **approved and processed**.
@elseif ($refund->status === 'rejected')
Your refund request for booking **`{{ $booking->reference_code }}`** has been **reviewed and declined**.
@else
Here is the latest update on your refund request for booking **`{{ $booking->reference_code }}`**.
@endif

<x-mail::panel>
**Booking Reference:** `{{ $booking->reference_code }}`  
**Vehicle:** {{ $booking->vehicle->brand }} {{ $booking->vehicle->model }} ({{ $booking->vehicle->year }})  
**Refund Status:** {{ strtoupper($refund->status) }}  
**Policy Applied:** {{ $refund->policy_tier }}  
**Amount Paid:** PHP {{ number_format((float) $refund->amount_paid, 2) }}  
@if ($refund->status === 'approved')
**Approved Refund Amount:** **PHP {{ number_format((float) $refund->refundable_amount, 2) }}**  
**Refund Method:** {{ strtoupper($refund->payment_method) }}  
@if ($refund->payment?->receipt_number)
**Refund Reference:** `{{ $refund->payment->receipt_number }}`  
@endif
**Refund Date:** {{ $refund->refunded_at?->format('M d, Y h:i A') }}
@else
**Calculated Refundable Amount:** PHP {{ number_format((float) $refund->refundable_amount, 2) }}
@endif
</x-mail::panel>

@if ($refund->admin_notes)
### Administrator Notes
<x-mail::panel>
{{ $refund->admin_notes }}
</x-mail::panel>
@endif

You can check your full booking and payment transaction history anytime on our Track Booking page using your reference code (`{{ $booking->reference_code }}`) and email address.

Thanks,  
{{ config('app.name', 'Car Rental') }}
</x-mail::message>
