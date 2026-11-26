<nav class="admin-page-nav" aria-label="Navigasi admin">
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="fa-solid fa-gauge-high"></i> Dashboard
    </a>
    <a href="{{ route('admin.booking.index') }}" class="{{ request()->routeIs('admin.booking.*') ? 'active' : '' }}">
        <i class="fa-regular fa-calendar-check"></i> Booking
    </a>
    <a href="{{ route('admin.hotel.index') }}" class="{{ request()->routeIs('admin.hotel.*') ? 'active' : '' }}">
        <i class="fa-solid fa-hotel"></i> Hotel
    </a>
    <a href="{{ route('admin.kamar.index') }}" class="{{ request()->routeIs('admin.kamar.*') ? 'active' : '' }}">
        <i class="fa-solid fa-bed"></i> Kamar
    </a>
</nav>
