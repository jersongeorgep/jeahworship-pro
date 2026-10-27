<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $subject ?? config('app.name') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600&family=Great+Vibes&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:0;background:#dcdde0;">
    @include('emails.partials.flyer')
</body>
</html>
