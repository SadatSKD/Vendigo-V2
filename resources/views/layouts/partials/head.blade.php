<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0a0b0a">
@auth
@php($vendigoChannels = array_values(array_filter([
    "App.Models.User.".auth()->id(),
    auth()->user()->isAdmin() ? "admin" : null,
    auth()->user()->companyId() ? "replenisher.".auth()->user()->companyId() : null,
    auth()->user()->isOperator() ? "operator.".auth()->id() : null,
    "machines",
])))
<meta name="vendigo-channels" content="{{ json_encode($vendigoChannels) }}">
@endauth
<title>{{ ($title ?? null) ? $title.' · ' : '' }}{{ config('app.name', 'Vendigo') }}</title>

<link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
<link href="https://fonts.bunny.net/css?family=archivo:700,800,900,800i,900i|figtree:400,500,600,700&display=swap" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
