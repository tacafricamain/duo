<!DOCTYPE html>
<html lang="en" @class(['dark' => request('theme') === 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Duo prototype</title>
    <link rel="stylesheet" href="/duo.css?seed={{ preg_match('/^[0-9a-f]{6}$/i', (string) request('seed')) ? request('seed') : '0b57d0' }}">
    <script src="/duo.js"></script>
</head>
<body>
    <main class="duo-sheet">{{ $slot }}</main>
    <div class="duo-toast" role="status" x-data="{ message: '' }" x-text="message" x-show="message" x-cloak
         x-on:duo-toast.window="message = $event.detail.message; clearTimeout($el.timer); $el.timer = setTimeout(() => message = '', 4000)"></div>
</body>
</html>
