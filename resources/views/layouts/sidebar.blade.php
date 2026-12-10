<div class="sidebar-wrapper">
  <nav class="mt-2">
    <!--begin::Sidebar Menu-->
    <ul
      class="nav sidebar-menu flex-column"
      data-lte-toggle="treeview"
      role="navigation"
      aria-label="Main navigation"
      data-accordion="false"
      id="navigation"
    >
      
      <li class="nav-item">
        <a href="{{ route('rental.index') }}" class="nav-link {{ request()->routeIs('rental.index') ? 'active' : '' }}">
          <i class="nav-icon bi bi-grid-3x3-gap-fill"></i>
          <p>Kasir / Meja</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('rental.manual.index') }}" class="nav-link {{ request()->routeIs('rental.manual.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-pencil-square"></i>
          <p>Input sewa manual</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
          <i class="nav-icon bi bi-speedometer"></i>
          <p>Dashboard</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') || request()->routeIs('public.mahjong-tournaments*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-trophy-fill"></i>
          <p>Turnamen</p>
        </a>
      </li>

      <li class="nav-item">
        <a href="{{ route('members.index') }}" class="nav-link {{ request()->routeIs('members.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-person-vcard"></i>
          <p>Member</p>
        </a>
      </li>

      @if (auth()->check() && auth()->user()->isAdmin())
      <li class="nav-header">DATA MASTER</li>
      <li class="nav-item">
        <a href="{{ route('mahjong-rulesets.index') }}" class="nav-link {{ request()->routeIs('mahjong-rulesets.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-book"></i>
          <p>Aturan Mahjong</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-people-fill"></i>
          <p>Users</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('toko.index') }}" class="nav-link {{ request()->routeIs('toko.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-shop"></i>
          <p>Toko</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('additional-items.index') }}" class="nav-link {{ request()->routeIs('additional-items.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-basket-fill"></i>
          <p>Item tambahan</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('rental-promos.index') }}" class="nav-link {{ request()->routeIs('rental-promos.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-tag-fill"></i>
          <p>Promo sewa</p>
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('logs.index') }}" class="nav-link {{ request()->routeIs('logs.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-journal-text"></i>
          <p>Log perubahan</p>
        </a>
      </li>
      @endif

      <li class="nav-header">TRANSAKSI</li>
      <li class="nav-item">
        <a href="{{ route('rental.history.index') }}" class="nav-link {{ request()->routeIs('rental.history.*') ? 'active' : '' }}">
          <i class="nav-icon bi bi-table"></i>
          <p>Data Sewa</p>
        </a>
      </li>
      <!-- <li class="nav-item">
        <a href="{{ route('cashflow.index') }}" class="nav-link {{ request()->routeIs('cashflow.*') && ! request()->routeIs('cashflow.report') ? 'active' : '' }}">
          <i class="nav-icon bi bi-cash-stack"></i>
          <p>Arus kas</p>
        </a>
      </li> -->
      <li class="nav-item">
        <a href="{{ route('cashflow.report') }}" class="nav-link {{ request()->routeIs('cashflow.report') ? 'active' : '' }}">
          <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
          <p>Laporan arus kas</p>
        </a>
      </li>

      
    </ul>
    <!--end::Sidebar Menu-->
  </nav>
</div>