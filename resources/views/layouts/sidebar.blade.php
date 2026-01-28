<nav class="sidebar-content">
    <h4 class="mb-4">POS System</h4>
    <ul class="nav flex-column">
        <!-- Dashboard Kasir/Admin - hanya untuk Admin, Superadmin, Leader Kasir, Kasir -->
        @if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin() || auth()->user()->isLeaderCashier() || auth()->user()->isCashier())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        @endif
        
        <!-- Manager - hanya untuk Manager (Reports Only) -->
        @if(auth()->user()->isManager())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.dashboard') }}">
                <i class="bi bi-graph-up"></i> Laporan
            </a>
        </li>
        @endif
        
        @if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
                <i class="bi bi-box-seam"></i> Produk
            </a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">
                <i class="bi bi-tags"></i> Kategori
            </a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                <i class="bi bi-people"></i> User
            </a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('settings.web.*') ? 'active' : '' }}" href="{{ route('settings.web.edit') }}">
                <i class="bi bi-gear"></i> Nota Settings
            </a>
        </li>
        @endif
        
        <!-- Reports untuk Admin, Superadmin (Manager sudah di atas) -->
        @if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.dashboard') }}">
                <i class="bi bi-graph-up"></i> Laporan
            </a>
        </li>
        @endif
        
        @if(auth()->user()->isSuperadmin())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('reports.backup*') ? 'active' : '' }}" href="{{ route('reports.backup') }}">
                <i class="bi bi-database-down"></i> Backup Laporan
            </a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('recycle-bin.*') ? 'active' : '' }}" href="{{ route('recycle-bin.users') }}">
                <i class="bi bi-recycle"></i> Recycle Bin
            </a>
        </li>
        @endif
        
        <!-- Transaksi - hanya untuk Admin, Superadmin, Leader Kasir, Kasir -->
        @if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin() || auth()->user()->isLeaderCashier() || auth()->user()->isCashier())
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                <i class="bi bi-cart"></i> Transaksi
            </a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link {{ request()->routeIs('transactions.history') ? 'active' : '' }}" href="{{ route('transactions.history') }}">
                <i class="bi bi-clock-history"></i> Riwayat
            </a>
        </li>
        @endif
    </ul>
    <div class="mt-auto pt-4">
        <p class="text-muted small mb-2">{{ auth()->user()->name }}</p>
        @php
            $roleLabels = [
                'superadmin' => 'Super Admin',
                'admin' => 'Admin',
                'leader_cashier' => 'Leader Kasir',
                'cashier' => 'Kasir',
                'manager' => 'Manajer',
            ];
        @endphp
        <p class="text-muted small mb-2">{{ $roleLabels[auth()->user()->role] ?? ucfirst(auth()->user()->role) }}</p>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>
</nav>
