<x-mail title="Your code">
    <p style="margin:0 0 20px">{{ match ($purpose) {
        App\Enums\OtpPurpose::GateCheckin => 'Read this code out to our team at the gate:',
        App\Enums\OtpPurpose::MyTicket => 'Enter this code to see your tickets:',
        default => 'Enter this code to continue with your booking:',
    } }}</p>
    <p style="margin:0 0 20px;padding:18px;background:#f7f1e3;text-align:center;font-size:34px;font-weight:bold;letter-spacing:8px">{{ $code }}</p>
    <p style="margin:0">It works for {{ $minutes }} minutes. If you didn't ask for it, you can ignore this email.</p>
</x-mail>
