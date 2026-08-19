<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#1d4ed8">

        <title>{{ config('app.name', 'HelpBridge') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

        <script>
            window.__HELPBRIDGE__ = {{ Illuminate\Support\Js::from($bootstrap) }};
        </script>

        @vite(['resources/css/app.css', 'resources/js/spa/main.tsx'])
    </head>
    <body class="bg-gray-100 font-sans antialiased">
        <div id="root"></div>
    </body>
</html>
