<x-mail::message>
# Your login code

Hi {{ $name }},

Enter this code to sign in to the {{ config('app.name') }}:

<x-mail::panel>
<div style="font-size: 28px; font-weight: 700; letter-spacing: 8px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

The code expires in {{ $minutes }} minutes and can only be used once.

If you didn't try to sign in, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
