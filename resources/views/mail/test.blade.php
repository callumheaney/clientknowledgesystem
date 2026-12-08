<x-mail::message>
# It works

This test email was sent from {{ config('app.name') }} via **{{ $via }}**.

Login codes and other emails will be delivered the same way.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
