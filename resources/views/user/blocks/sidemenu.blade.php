<div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="main-sidebar-body">
        <ul class="nav">
            <li class="nav-label">MENU</li>
            <li class="nav-item {{ @$title == 'dashboard' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.dashboard') }}"><i class="fas fa-wallet"></i>
                    <span class="sidemenu-label">Account</span></a>
            </li>
            <li class="nav-item {{ @$title == 'transfer' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.transfer') }}"><i class="fas fa-exchange-alt"></i>
                    <span class="sidemenu-label">Transfers</span></a>
            </li>
            <li class="nav-item {{ @$title == 'exchange' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.exchange') }}"><i class="fas fa-sync-alt"></i>
                    <span class="sidemenu-label">Exchange</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fas fa-gift"></i>
                    <span class="sidemenu-label">Rewards</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#"><i class="fas fa-code"></i>
                    <span class="sidemenu-label">Developer</span></a>
            </li>
            <li class="nav-item {{ @$title == 'security' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.security') }}"><i class="fas fa-shield-alt"></i>
                    <span class="sidemenu-label">Security</span></a>
            </li>
            <li class="nav-item {{ @$title == 'profile' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.profile') }}"><i class="fas fa-user"></i>
                    <span class="sidemenu-label">Profile</span></a>
            </li>
            <li class="nav-item {{ @$title == 'support' ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('user.support') }}"><i class="fas fa-headset"></i>
                    <span class="sidemenu-label">Support</span></a>
            </li>
        </ul>
    </div>
</div>
