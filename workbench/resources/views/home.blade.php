<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Duo workbench</title>
    <link rel="stylesheet" href="{{ asset('vendor/duo/duo.css') }}">
    <script src="{{ asset('vendor/duo/duo.js') }}" defer></script>
    <style>
        /* Stands in for an app's own CSS, which must always win over Duo's. */
        .app-override { position: static; }
    </style>
</head>
<body>
    <main>
        <h1>Duo workbench</h1>
        <p>The demo app for developing Duo. The component gallery starts here in Phase 1.</p>
        <p class="duo-sr" data-testid="hidden">Hidden, but read aloud.</p>
        <p class="duo-sr app-override" data-testid="override">Changed by the app.</p>
    </main>
</body>
</html>
