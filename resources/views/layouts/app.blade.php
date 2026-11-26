<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DilzzHotel')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<nav class="stay-nav">
    <div class="container stay-nav-inner">
        <a href="{{ route('home') }}" class="stay-brand"><i class="fa-solid fa-location-dot"></i><span>DilzzHotel</span></a>
        @unless(request()->routeIs('login', 'register'))
            <div class="stay-nav-links">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home', 'hotel.show') ? 'active' : '' }}"><i class="fa-solid fa-bed"></i> Hotel</a>
            </div>
        @endunless
        <div class="stay-account">
            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="stay-host-link"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                @endif
                <span class="stay-user-name">{{ auth()->user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="stay-account-button" type="submit">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="stay-host-link">Login</a>
                <a href="{{ route('register') }}" class="stay-account-button">Register</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container stay-main">
    @if(session('success'))
        <div class="alert alert-success stay-alert"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if($errors->any() && !request()->routeIs('login', 'register'))
        <div class="alert alert-danger stay-alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>