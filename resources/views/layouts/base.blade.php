<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Alder & Ember — Coffee, tea and brewing gear')</title>
    <meta name="description" content="@yield('description', 'Small-batch coffee, whole-leaf tea and brewing gear from Alder & Ember in Bristol. Free UK delivery over £40.')">
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
    @stack('head')
</head>
<body class="@yield('body-class', '')">
@yield('body')
@stack('scripts')
</body>
</html>
