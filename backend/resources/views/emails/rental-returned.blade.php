<x-mail::message>
# Thank You for Renting With Car Rental!

Hello **{{ $booking->customer->name }}**,

We are pleased to confirm that your rented vehicle has been **returned and approved** by our administrator. Thank you for trusting **Car Rental** with your trip!

<x-mail::panel>
**Booking Reference:** `{{ $booking->reference_code }}`  
**Rental Status:** RETURNED & COMPLETED  
**Date Returned:** {{ $rental->date_in?->format('M d, Y h:i A') }}
</x-mail::panel>

### Vehicle & Trip Summary
- **Vehicle:** {{ $booking->vehicle->brand }} {{ $booking->vehicle->model }} ({{ $booking->vehicle->year }})
- **Plate Number:** {{ $booking->vehicle->plate_number }}
- **Pickup Date & Time:** {{ $rental->date_out?->format('M d, Y h:i A') }}
- **Return Date & Time:** {{ $rental->date_in?->format('M d, Y h:i A') }}
- **Odometer Reading:** {{ number_format($rental->odometer_out) }} km &rarr; {{ number_format((int) $rental->odometer_in) }} km

### Charges Summary
- **Base Rental Amount ({{ $booking->total_days }} day(s)):** PHP {{ number_format((float) $booking->total_amount, 2) }}
@if ((float) $rental->penalty_amount > 0)
- **Late Return Penalty:** PHP {{ number_format((float) $rental->penalty_amount, 2) }}
@else
- **Late Return Penalty:** PHP 0.00 (Returned on time)
@endif
@php
    $grandTotal = (float) $booking->total_amount + (float) $rental->penalty_amount;
    $netPaid = (float) $booking->payments->sum('amount');
    $remaining = max(0, $grandTotal - $netPaid);
@endphp
- **Total Charges:** **PHP {{ number_format($grandTotal, 2) }}**
- **Total Paid:** PHP {{ number_format($netPaid, 2) }}
@if ($remaining > 0)
- **Remaining Balance:** **PHP {{ number_format($remaining, 2) }}**
@endif

@if ($rental->remarks)
### Return Inspection Remarks
<x-mail::panel>
{{ $rental->remarks }}
</x-mail::panel>
@endif

We truly appreciate your business and hope to serve you again on your next journey!

Warm regards,  
{{ config('app.name', 'Car Rental') }}
</x-mail::message>
