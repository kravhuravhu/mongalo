@php
    $currentAdmin = \App\Models\Admin::find(session('admin_id'));
    $can = static fn (string $route): bool => $currentAdmin?->canAccessAdminRoute($route) ?? false;
    $hasContent = $can('admin.books.index') || $can('admin.events.index');
    $hasEngagement = $can('admin.orders.index') || $can('admin.messages') || $can('admin.invites') || $can('admin.baptisms');
    $exports = [
        ['route' => 'admin.export.orders', 'title' => 'Orders'],
        ['route' => 'admin.export.registrations', 'title' => 'Registrations'],
        ['route' => 'admin.export.baptisms', 'title' => 'Baptism requests'],
        ['route' => 'admin.export.messages', 'title' => 'Messages'],
    ];
    $allowedExports = collect($exports)->filter(static fn (array $export) => $can($export['route']));
    $pendingOrders = $can('admin.orders.index') ? \App\Models\Order::where('payment_status', 'pending')->count() : 0;
    $pendingCollections = $can('admin.orders.collections') ? \App\Models\Order::where('fulfillment_status', 'awaiting_collection')->whereNull('batch_notified_at')->count() : 0;
    $unreadMessages = $can('admin.messages') ? \App\Models\ContactMessage::where('status', 'unread')->count() : 0;
    $pendingInvites = $can('admin.invites') ? \App\Models\InviteRequest::where('status', 'pending')->count() : 0;
    $settingsOpen = request()->routeIs('admin.settings.*', 'admin.security.*', 'admin.admins.*', 'admin.notifications.*', 'admin.cache.*');
@endphp
<aside class="admin-sidebar admin-sidebar--refined" id="adminSidebar" aria-label="Administrator navigation">
    <a class="logo" href="{{ route('admin.dashboard') }}" aria-label="Go to admin dashboard">
        <img src="{{ secure_asset('images/icons/in/icon.svg') }}" alt="iN" class="logo-img">
        <span class="logo-admin">Admin Panel</span>
    </a>
    <nav class="admin-nav" aria-label="Primary admin navigation">
        <span class="nav-label">Overview</span>
        <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <i class="fas fa-th-large" aria-hidden="true"></i><span>Dashboard</span>
        </a>

        @if($hasContent)
            <span class="nav-label">Content</span>
            @if($can('admin.books.index'))
                <a class="nav-item {{ request()->routeIs('admin.books.*') ? 'active' : '' }}" href="{{ route('admin.books.index') }}"><i class="fas fa-book" aria-hidden="true"></i><span>Books</span></a>
            @endif
            @if($can('admin.events.index'))
                <a class="nav-item {{ request()->routeIs('admin.events.*') ? 'active' : '' }}" href="{{ route('admin.events.index') }}"><i class="fas fa-calendar-alt" aria-hidden="true"></i><span>Events</span></a>
            @endif
        @endif

        @if($hasEngagement)
            <span class="nav-label">Engagement</span>
            @if($can('admin.orders.index'))
                <a class="nav-item {{ request()->routeIs('admin.orders.index', 'admin.orders.show') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}"><i class="fas fa-shopping-cart" aria-hidden="true"></i><span>Orders</span>@if($pendingOrders)<span class="nav-badge">{{ $pendingOrders }}</span>@endif</a>
            @endif
            @if($can('admin.orders.collections'))
                <a class="nav-item {{ request()->routeIs('admin.orders.collections*') ? 'active' : '' }}" href="{{ route('admin.orders.collections') }}"><i class="fas fa-box-open" aria-hidden="true"></i><span>Free Collections</span>@if($pendingCollections)<span class="nav-badge">{{ $pendingCollections }}</span>@endif</a>
            @endif
            @if($can('admin.messages'))
                <a class="nav-item {{ request()->routeIs('admin.messages*') ? 'active' : '' }}" href="{{ route('admin.messages') }}"><i class="fas fa-envelope" aria-hidden="true"></i><span>Messages</span>@if($unreadMessages)<span class="nav-badge nav-badge--danger">{{ $unreadMessages }}</span>@endif</a>
            @endif
            @if($can('admin.invites'))
                <a class="nav-item {{ request()->routeIs('admin.invites') ? 'active' : '' }}" href="{{ route('admin.invites') }}"><i class="fas fa-handshake" aria-hidden="true"></i><span>Invites</span>@if($pendingInvites)<span class="nav-badge">{{ $pendingInvites }}</span>@endif</a>
            @endif
            @if($can('admin.baptisms'))
                <a class="nav-item {{ request()->routeIs('admin.baptisms') ? 'active' : '' }}" href="{{ route('admin.baptisms') }}"><i class="fas fa-water" aria-hidden="true"></i><span>Baptism requests</span></a>
            @endif
        @endif

        <span class="nav-label">Account &amp; system</span>
        <details class="admin-nav-disclosure" @if($settingsOpen) open @endif>
            <summary class="nav-item nav-item--toggle {{ $settingsOpen ? 'active' : '' }}" aria-label="Settings menu">
                <i class="fas fa-cog" aria-hidden="true"></i><span>Settings</span><i class="fas fa-chevron-down nav-item__chevron" aria-hidden="true"></i>
            </summary>
            <div class="nav-submenu admin-nav-disclosure__items">
                @if($can('admin.settings.index'))
                    <a class="nav-item nav-item--sub {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><span>Site settings</span></a>
                @endif
                @if($can('admin.admins.index'))
                    <a class="nav-item nav-item--sub {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" href="{{ route('admin.admins.index') }}"><span>Administrators</span></a>
                @endif
                @if($can('admin.security.index'))
                    <a class="nav-item nav-item--sub {{ request()->routeIs('admin.security.*') ? 'active' : '' }}" href="{{ route('admin.security.index') }}"><span>Account security</span></a>
                @endif
                <a class="nav-item nav-item--sub" href="#" id="changePasswordLink"><span>Change password</span></a>
                @if($can('admin.notifications.index'))
                    <a class="nav-item nav-item--sub {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}"><span>Notifications</span></a>
                @endif
                @if($can('admin.cache.index'))
                    <a class="nav-item nav-item--sub {{ request()->routeIs('admin.cache.*') ? 'active' : '' }}" href="{{ route('admin.cache.index') }}"><span>Cache management</span></a>
                @endif
            </div>
        </details>

        @if($allowedExports->isNotEmpty())
            <details class="admin-nav-disclosure" @if(request()->routeIs('admin.export.*')) open @endif>
                <summary class="nav-item nav-item--toggle"><i class="fas fa-file-export" aria-hidden="true"></i><span>Exports</span><i class="fas fa-chevron-down nav-item__chevron" aria-hidden="true"></i></summary>
                <div class="nav-submenu admin-nav-disclosure__items">
                    @foreach($allowedExports as $export)
                        <a class="nav-item nav-item--sub" href="{{ route($export['route']) }}">{{ $export['title'] }}</a>
                    @endforeach
                </div>
            </details>
        @endif

        <span class="nav-label">Quick actions</span>
        <a href="{{ config('app.public_url') }}" target="_blank" rel="noopener noreferrer" class="nav-item nav-item--view-site"><i class="fas fa-external-link-alt" aria-hidden="true"></i><span>View site</span></a>
        <form method="POST" action="{{ route('admin.logout') }}" class="nav-logout-form">@csrf
            <button type="submit" class="nav-item nav-item--logout"><i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Log out</span></button>
        </form>
    </nav>
</aside>
