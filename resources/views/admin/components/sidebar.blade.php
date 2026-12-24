@php
    $currentAdmin = \App\Models\Admin::find(session('admin_id'));
    $canRoute = static fn (string $route): bool => $currentAdmin?->canAccessAdminRoute($route) ?? false;
    $pendingBaptisms = $canRoute('admin.baptisms') ? App\Models\BaptismRequest::where('status', 'pending')->count() : 0;
    $unreadMessages = $canRoute('admin.messages') ? App\Models\ContactMessage::where('status', 'unread')->count() : 0;
    $pendingInvites = $canRoute('admin.invites') ? App\Models\InviteRequest::where('status', 'pending')->count() : 0;
    $pendingOrders = $canRoute('admin.orders.index') ? App\Models\Order::where('payment_status', 'pending')->count() : 0;
    $awaitingCollections = $canRoute('admin.orders.collections') ? App\Models\Order::where('order_type', 'free_request')
        ->where('delivery_type', 'hardcopy')->whereIn('payment_status', ['free', 'paid'])
        ->where('fulfillment_status', 'awaiting_collection')->whereNull('collection_batch_id')
        ->whereNull('batch_notified_at')->count() : 0;
@endphp

<aside class="admin-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="logo">
        <img src="{{ secure_asset('images/icons/in/icon.svg') }}" alt="iN Admin" class="logo-img">
        <span class="logo-admin">Admin Panel</span>
    </a>

    <nav class="admin-nav">
        {{-- ─── OVERVIEW ─── --}}
        <span class="nav-label">Overview</span>

        <a href="{{ route('admin.dashboard') }}" 
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>

        {{-- ─── CONTENT ─── --}}
        <span class="nav-label">Content</span>

        @if($canRoute('admin.books.index'))
        <a href="{{ route('admin.books.index') }}" 
           class="nav-item {{ request()->routeIs('admin.books.*') ? 'active' : '' }}">
            <i class="fas fa-book"></i>
            <span>Books</span>
        </a>
        @endif

        @if($canRoute('admin.events.index'))
        <a href="{{ route('admin.events.index') }}" 
           class="nav-item {{ request()->routeIs('admin.events.*') ? 'active' : '' }}">
            <i class="fas fa-calendar-alt"></i>
            <span>Events</span>
        </a>
        @endif

        {{-- ─── ENGAGEMENT ─── --}}
        <span class="nav-label">Engagement</span>

        @if($canRoute('admin.orders.index'))
        <a href="{{ route('admin.orders.index') }}" 
           class="nav-item {{ (request()->routeIs('admin.orders.index') || request()->routeIs('admin.orders.show')) ? 'active' : '' }}">
            <i class="fas fa-shopping-cart"></i>
            <span>Orders</span>
            @if($pendingOrders > 0)
                <span class="nav-badge">{{ $pendingOrders }}</span>
            @endif
        </a>
        @endif

        @if($canRoute('admin.orders.collections'))
        <a href="{{ route('admin.orders.collections') }}"
           class="nav-item {{ request()->routeIs('admin.orders.collections*') ? 'active' : '' }}">
            <i class="fas fa-box-open"></i>
            <span>Free Collections</span>
            @if($awaitingCollections > 0)
                <span class="nav-badge">{{ $awaitingCollections }}</span>
            @endif
        </a>
        @endif

        <!-- <a href="{{ route('admin.baptisms') }}" 
           class="nav-item {{ request()->routeIs('admin.baptisms') ? 'active' : '' }}">
            <i class="fas fa-water"></i>
            <span>Baptisms</span>
            @if($pendingBaptisms > 0)
                <span class="nav-badge">{{ $pendingBaptisms }}</span>
            @endif
        </a> -->

        @if($canRoute('admin.messages'))
        <a href="{{ route('admin.messages') }}" 
           class="nav-item {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
            <i class="fas fa-envelope"></i>
            <span>Messages</span>
            @if($unreadMessages > 0)
                <span class="nav-badge nav-badge--danger">{{ $unreadMessages }}</span>
            @endif
        </a>
        @endif

        @if($canRoute('admin.invites'))
        <a href="{{ route('admin.invites') }}" 
           class="nav-item {{ request()->routeIs('admin.invites') ? 'active' : '' }}">
            <i class="fas fa-handshake"></i>
            <span>Invites</span>
            @if($pendingInvites > 0)
                <span class="nav-badge">{{ $pendingInvites }}</span>
            @endif
        </a>
        @endif

        {{-- ─── SYSTEM ─── --}}
        <span class="nav-label">System</span>

        @if($canRoute('admin.cache.index'))
        <a href="{{ route('admin.cache.index') }}" 
           class="nav-item {{ request()->routeIs('admin.cache.*') ? 'active' : '' }}">
            <i class="fas fa-database"></i>
            <span>Cache</span>
        </a>
        @endif

        {{-- ─── SYSTEM ─── --}}
        <span class="nav-label">System</span>

        @if($canRoute('admin.settings.index'))
        <a href="{{ route('admin.settings.index') }}"
           class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        @endif

        <a href="{{ route('admin.security.index') }}" class="nav-item {{ request()->routeIs('admin.security.*') ? 'active' : '' }}">
            <i class="fas fa-shield-alt"></i>
            <span>Account Security</span>
        </a>

        @if($currentAdmin && $currentAdmin->isSuperAdmin())
            <a href="{{ route('admin.admins.index') }}" class="nav-item {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}">
                <i class="fas fa-users-cog"></i>
                <span>Administrators</span>
            </a>
        @endif

        @if($currentAdmin && in_array($currentAdmin->role, ['admin', 'super_admin'], true))
            <a href="{{ route('admin.notifications.index') }}" class="nav-item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                <i class="fas fa-envelope-open-text"></i>
                <span>Notification Attempts</span>
            </a>
        @endif

        {{-- ─── EXPORTS (Collapsible) ─── --}}
        @if($canRoute('admin.export.orders') || $canRoute('admin.export.registrations') || $canRoute('admin.export.baptisms') || $canRoute('admin.export.messages'))
        <div class="nav-item nav-item--toggle" id="exportsToggle">
            <i class="fas fa-file-export"></i>
            <span>Exports</span>
            <i class="fas fa-chevron-down nav-item__chevron"></i>
        </div>

        <div class="nav-submenu" id="exportsSubmenu">
            @if($canRoute('admin.export.orders'))
            <a href="{{ route('admin.export.orders') }}" class="nav-item nav-item--sub">
                <i class="fas fa-file-csv"></i>
                <span>Orders</span>
            </a>
            @endif
            @if($canRoute('admin.export.registrations'))
            <a href="{{ route('admin.export.registrations') }}" class="nav-item nav-item--sub">
                <i class="fas fa-file-csv"></i>
                <span>Registrations</span>
            </a>
            @endif
            @if($canRoute('admin.export.baptisms'))
            <a href="{{ route('admin.export.baptisms') }}" class="nav-item nav-item--sub">
                <i class="fas fa-file-csv"></i>
                <span>Baptisms</span>
            </a>
            @endif
            @if($canRoute('admin.export.messages'))
            <a href="{{ route('admin.export.messages') }}" class="nav-item nav-item--sub">
                <i class="fas fa-file-csv"></i>
                <span>Messages</span>
            </a>
            @endif
        </div>
        @endif

        {{-- ─── ACTIONS ─── --}}
        <span class="nav-label">Actions</span>

        <a href="{{ config('app.public_url') }}" target="_blank" rel="noopener" class="nav-item nav-item--view-site">
            <i class="fas fa-external-link-alt"></i>
            <span>View Site</span>
        </a>

        <a href="#" class="nav-item" id="changePasswordLink">
            <i class="fas fa-key"></i>
            <span>Change Password</span>
        </a>

        <form method="POST" action="{{ route('admin.logout') }}" class="nav-logout-form">
            @csrf
            <button type="submit" class="nav-item nav-item--logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </button>
        </form>
    </nav>
</aside>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ─── EXPORTS TOGGLE ───
    const toggle = document.getElementById('exportsToggle');
    const submenu = document.getElementById('exportsSubmenu');

    if (toggle && submenu) {
        const isOpen = sessionStorage.getItem('exports_open') === 'true';
        if (isOpen) {
            toggle.classList.add('nav-item--toggle--open');
            submenu.classList.add('nav-submenu--open');
        }

        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const isCurrentlyOpen = submenu.classList.contains('nav-submenu--open');

            if (isCurrentlyOpen) {
                submenu.classList.remove('nav-submenu--open');
                this.classList.remove('nav-item--toggle--open');
                sessionStorage.setItem('exports_open', 'false');
            } else {
                submenu.classList.add('nav-submenu--open');
                this.classList.add('nav-item--toggle--open');
                sessionStorage.setItem('exports_open', 'true');
            }
        });

        document.addEventListener('click', function(e) {
            if (!toggle.contains(e.target) && !submenu.contains(e.target)) {
                submenu.classList.remove('nav-submenu--open');
                toggle.classList.remove('nav-item--toggle--open');
                sessionStorage.setItem('exports_open', 'false');
            }
        });
    }
});
</script>
@endpush