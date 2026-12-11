{{--
    FTM Society — Unified Member Sidebar + Logout Modal
    --------------------------------------------------------------
    Dipakai di: Dashboard, My Packages, Book Class, My Classes,
                Transactions, Attendance, Profile/Account
    --------------------------------------------------------------
    Cara include:  @include('partials.member-sidebar')
    Active state otomatis berdasarkan route name.
--}}

@php
    $currentRoute = request()->route()?->getName() ?? '';

    $unreadNotifications = 0;

    try {
        $unreadNotifications = auth('customer')->user()?->unreadNotifications()->count() ?? 0;
    } catch (\Throwable $e) {
        $unreadNotifications = 0;
    }

    $menus = [
        ['route' => 'member.dashboard',         'label' => 'BERANDA',     'icon' => 'fa-home',           'match' => ['member.dashboard', 'member.profile']],
        ['route' => 'member.packages.index',    'label' => 'PAKET SAYA',  'icon' => 'fa-box',            'match' => ['member.packages.index', 'member.packages.detail']],
        ['route' => 'member.book',              'label' => 'BOOKING KELAS', 'icon' => 'fa-calendar-plus', 'match' => ['member.book']],
        ['route' => 'member.my-classes',        'label' => 'KELAS SAYA',  'icon' => 'fa-dumbbell',       'match' => ['member.my-classes']],
        ['route' => 'member.transactions',      'label' => 'TRANSAKSI',   'icon' => 'fa-receipt',        'match' => ['member.transactions']],
        ['route' => 'member.attendance',        'label' => 'ABSENSI',     'icon' => 'fa-calendar-check', 'match' => ['member.attendance']],
        ['route' => 'member.notifications',     'label' => 'NOTIFIKASI',  'icon' => 'fa-bell',           'match' => ['member.notifications'], 'badge' => $unreadNotifications],
        ['route' => 'member.account',           'label' => 'PROFIL',      'icon' => 'fa-user',           'match' => ['member.account']],
    ];
@endphp

{{-- Sidebar Overlay (Mobile) - Click to close sidebar --}}
<style>
    .ftm-nav-item { position: relative; }
    .ftm-nav-badge {
        margin-left: auto;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #EE4E8B;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        line-height: 20px;
        text-align: center;
    }
</style>
<div id="sidebar-overlay" class="ftm-sidebar-overlay" onclick="closeSidebar()"></div>

<aside id="sidebar" class="ftm-sidebar">
    {{-- Logo / Brand — klik kembali ke landing page --}}
    <a href="{{ url('/') }}" class="ftm-sidebar-brand" title="Kembali ke beranda">
        <div class="ftm-sidebar-logo">
            <span class="ftm-logo-pink">FTM</span> <span class="ftm-logo-cream">SOCIETY</span>
        </div>
        <div class="ftm-sidebar-tagline">PORTAL MEMBER</div>
    </a>

    {{-- Navigation --}}
    <nav class="ftm-sidebar-nav">
        @foreach($menus as $menu)
            @php $isActive = in_array($currentRoute, $menu['match']); @endphp
            <a href="{{ route($menu['route']) }}"
               class="ftm-nav-item {{ $isActive ? 'active' : '' }}">
                <i class="fas {{ $menu['icon'] }}"></i>
                <span>{{ $menu['label'] }}</span>
                @if(!empty($menu['badge']) && $menu['badge'] > 0)
                    <span class="ftm-nav-badge">{{ $menu['badge'] > 99 ? '99+' : $menu['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    {{-- Logout button --}}
    <div class="ftm-sidebar-footer">
        <button type="button" onclick="ftmShowLogoutModal()" class="ftm-logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>LOGOUT</span>
        </button>

        <div class="ftm-sidebar-copyright">
            © {{ date('Y') }} FTM Society
        </div>
    </div>
</aside>

{{-- ===========================================================
     LOGOUT CONFIRMATION MODAL — Brand FTM Society
     =========================================================== --}}
<div id="ftm-logout-modal" class="ftm-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="ftm-logout-title">
    {{-- Click outside to close --}}
    <div class="ftm-modal-backdrop" onclick="ftmCloseLogoutModal()"></div>

    {{-- Modal box --}}
    <div class="ftm-modal-box" role="document">
        {{-- Decorative top accent --}}
        <div class="ftm-modal-accent"></div>

        {{-- Icon header --}}
        <div class="ftm-modal-icon-wrap">
            <div class="ftm-modal-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
        </div>

        {{-- Content --}}
        <h3 id="ftm-logout-title" class="ftm-modal-title">Konfirmasi Logout</h3>
        <p class="ftm-modal-message">
            Apakah Anda yakin ingin keluar dari akun <strong>FTM Society</strong>?
            <br>
            <span class="ftm-modal-hint">Sesi Anda akan diakhiri dan kembali ke halaman login.</span>
        </p>

        {{-- Actions --}}
        <div class="ftm-modal-actions">
            <button type="button" class="ftm-btn-cancel" onclick="ftmCloseLogoutModal()">
                <i class="fas fa-arrow-left"></i> Batal
            </button>
            <form method="POST" action="{{ route('member.logout') }}" class="ftm-modal-form">
                @csrf
                <button type="submit" class="ftm-btn-confirm">
                    <i class="fas fa-sign-out-alt"></i> Ya, Logout
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    /* ============================================================
       FTM Logout Modal — show/hide controls
       Expose juga sebagai window.showLogoutModal supaya kompatibel
       dengan trigger lama yang masih pakai showLogoutModal()
       ============================================================ */
    function ftmShowLogoutModal() {
        const modal = document.getElementById('ftm-logout-modal');
        if (!modal) return;
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function ftmCloseLogoutModal() {
        const modal = document.getElementById('ftm-logout-modal');
        if (!modal) return;
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Backward compatibility
    window.showLogoutModal  = ftmShowLogoutModal;
    window.closeLogoutModal = ftmCloseLogoutModal;

    // Esc to close
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') ftmCloseLogoutModal();
    });

    /* ============================================================
       UNIFIED SIDEBAR TOGGLE — Works on all member pages
       Handles mobile sidebar with overlay and click-outside
       ============================================================ */
    
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (!sidebar) return;
        
        const isOpen = sidebar.classList.contains('active');
        
        if (isOpen) {
            closeSidebar();
        } else {
            openSidebar();
        }
    }
    
    function openSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (!sidebar) return;
        
        sidebar.classList.add('active');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (!sidebar) return;
        
        sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // Make functions globally available
    window.toggleSidebar = toggleSidebar;
    window.openSidebar = openSidebar;
    window.closeSidebar = closeSidebar;
    
    // Initialize on DOM load
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        if (!sidebar) return;
        
        // Close sidebar when clicking nav links on mobile
        const navLinks = sidebar.querySelectorAll('.ftm-nav-item');
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // Don't close immediately - let the link navigate first
                if (window.innerWidth <= 768) {
                    setTimeout(() => closeSidebar(), 100);
                }
            });
        });
        
        // Handle touch events for mobile (better than mousedown)
        document.addEventListener('touchstart', function(e) {
            if (window.innerWidth > 768) return;
            if (!sidebar.classList.contains('active')) return;
            
            // Check if touch is outside sidebar
            const isClickInsideSidebar = sidebar.contains(e.target);
            const isClickOnOverlay = overlay && overlay.contains(e.target);
            const isClickOnHamburger = e.target.closest('#hamburger-btn');
            
            if (!isClickInsideSidebar && !isClickOnHamburger) {
                closeSidebar();
            }
        }, { passive: true });
        
        // Handle mouse events for desktop testing
        document.addEventListener('mousedown', function(e) {
            if (window.innerWidth > 768) return;
            if (!sidebar.classList.contains('active')) return;
            
            // Check if click is outside sidebar
            const isClickInsideSidebar = sidebar.contains(e.target);
            const isClickOnHamburger = e.target.closest('#hamburger-btn');
            
            if (!isClickInsideSidebar && !isClickOnHamburger) {
                closeSidebar();
            }
        });
        
        // Close on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                closeSidebar();
            }
        });
        
        // Reset sidebar state on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('active');
                if (overlay) overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
</script>

{{-- PWA: manifest + service worker (installable di homescreen) --}}
<script>
    (function () {
        if (!document.querySelector('link[rel="manifest"]')) {
            var link = document.createElement('link');
            link.rel = 'manifest';
            link.href = '/manifest.webmanifest';
            document.head.appendChild(link);
        }

        if (!document.querySelector('meta[name="theme-color"]')) {
            var meta = document.createElement('meta');
            meta.name = 'theme-color';
            meta.content = '#EE4E8B';
            document.head.appendChild(meta);
        }

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {
                    // Diamkan: PWA opsional, tidak boleh mengganggu portal.
                });
            });
        }
    })();
</script>
