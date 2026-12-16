{{-- Email shell. Tables and inline styles, because mail apps ignore stylesheets. --}}
@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#f7f1e3;color:#0b1426;font-family:Helvetica,Arial,sans-serif;font-size:16px;line-height:1.6">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff">
        <tr><td style="background:#0b1426;color:#f7f1e3;padding:22px 32px;font-family:Georgia,serif;font-size:24px">MaRadha <span style="color:#c9a45c">Colombo</span></td></tr>
        <tr><td style="padding:32px"><h1 style="margin:0 0 16px;font-family:Georgia,serif;font-size:28px;font-weight:normal;line-height:1.2">{{ $title }}</h1>{{ $slot }}</td></tr>
        <tr><td style="padding:20px 32px;border-top:1px solid #eae0ca;font-size:14px;color:#33476d">{{ $event->name() }}<br>{{ $event->get('venue') }}<br>{{ $event->get('contact_phone') }}</td></tr>
    </table>
</td></tr></table>
</body>
</html>
