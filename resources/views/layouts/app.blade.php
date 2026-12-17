<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <title>@yield('title', 'Dashboard') | CAMS</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}?v={{ @filemtime(public_path('assets/css/theme.css')) }}">
</head>

<body>

    <div class="app-wrapper">

        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <div class="brand-icon"><i class="bi bi-bank"></i></div>
                <div>
                    <h5>CAMS</h5>
                    <small>Management System</small>
                </div>
            </div>

            <div class="sidebar-label">MAIN MENU</div>

            <nav class="sidebar-menu">
                @php $dashRoute = auth()->user()->dashboardRoute() ?? 'dashboard'; @endphp
                <a href="{{ route($dashRoute) }}" class="menu-item {{ request()->routeIs($dashRoute) ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
                @php $tcoOnly = auth()->user()->hasRole('TCO') && ! auth()->user()->hasAnyRole(['Super Admin', 'Manager', 'HR Executive', 'TCO Manager']); @endphp
                @if($tcoOnly)
                    {{-- TCO (tele caller): only these tabs --}}
                    @can('followups.view')
                    <a href="{{ route('follow-ups.index') }}" class="menu-item {{ request()->routeIs('follow-ups.index') ? 'active' : '' }}">
                        <i class="bi bi-telephone-outbound"></i><span>Follow Up List</span></a>
                    <a href="{{ route('follow-ups.feedback') }}" class="menu-item {{ request()->routeIs('follow-ups.feedback*') ? 'active' : '' }}">
                        <i class="bi bi-chat-square-text"></i><span>Feedback Download</span></a>
                    @endcan
                    @can('tco.view')
                    <a href="{{ route('tco.responses') }}" class="menu-item {{ request()->routeIs('tco.responses') ? 'active' : '' }}">
                        <i class="bi bi-chat-dots"></i><span>Customer Response</span></a>
                    @endcan
                    @can('allocations.view')
                    <a href="{{ route('allocations.list') }}" class="menu-item {{ request()->routeIs('allocations.list', 'cases.*') ? 'active' : '' }}">
                        <i class="bi bi-folder2-open"></i><span>My Allocation</span></a>
                    <a href="{{ route('allocations.download') }}" class="menu-item {{ request()->routeIs('allocations.download*') ? 'active' : '' }}">
                        <i class="bi bi-download"></i><span>TCO Allocation Download</span></a>
                    @endcan
                    @canany(['allocations.import', 'allocations.assign'])
                    <a href="{{ route('allocations.import') }}" class="menu-item {{ request()->routeIs('allocations.import*') ? 'active' : '' }}">
                        <i class="bi bi-upload"></i><span>Allocation Data Upload</span></a>
                    @endcanany
                    @can('collections.verify')
                    <a href="{{ route('collections.pending') }}" class="menu-item {{ request()->routeIs('collections.pending') ? 'active' : '' }}">
                        <i class="bi bi-patch-check"></i><span>Pending for Approval</span></a>
                    <a href="{{ route('collections.approval') }}" class="menu-item {{ request()->routeIs('collections.approval*') ? 'active' : '' }}">
                        <i class="bi bi-clipboard-check"></i><span>Collection Approval</span></a>
                    @endcan
                    <a href="{{ route('password.change') }}" class="menu-item {{ request()->routeIs('password.change*') ? 'active' : '' }}">
                        <i class="bi bi-key"></i><span>Change Password</span></a>
                @else
                {{-- Per-role dashboards are listed for HR Executive only; the Super Admin just uses the main Dashboard. --}}
                @if(auth()->user()->hasRole('HR Executive') && ! auth()->user()->hasRole('Super Admin'))
                <div class="menu-sub">
                    <a href="{{ route('manager.dashboard') }}" class="{{ request()->routeIs('manager.dashboard') ? 'active' : '' }}">Manager</a>
                    <a href="{{ route('branch-manager.dashboard') }}" class="{{ request()->routeIs('branch-manager.dashboard') ? 'active' : '' }}">Branch Manager</a>
                    <a href="{{ route('product-manager.dashboard') }}" class="{{ request()->routeIs('product-manager.dashboard') ? 'active' : '' }}">Product Manager</a>
                    <a href="{{ route('tco-manager.dashboard') }}" class="{{ request()->routeIs('tco-manager.dashboard') ? 'active' : '' }}">TCO Manager</a>
                    <a href="{{ route('team-leader.dashboard') }}" class="{{ request()->routeIs('team-leader.dashboard') ? 'active' : '' }}">Team Leader</a>
                    <a href="{{ route('fos.dashboard') }}" class="{{ request()->routeIs('fos.dashboard') ? 'active' : '' }}">FOS</a>
                    <a href="{{ route('tco.dashboard') }}" class="{{ request()->routeIs('tco.dashboard') ? 'active' : '' }}">Tele Caller</a>
                    <a href="{{ route('hr-executive.dashboard') }}" class="{{ request()->routeIs('hr-executive.dashboard') ? 'active' : '' }}">HR Executive</a>
                </div>
                @endif

                <div class="sidebar-label">MANAGEMENT</div>

                @if(auth()->user()->can('employees.view'))
                <a href="{{ route('employees.index') }}"
                    class="menu-item {{ request()->routeIs('employees.*', 'fos-mapping.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i>
                    <span>Employee Master</span>
                </a>
                @if(auth()->user()->can('fos.view') && request()->routeIs('employees.*', 'fos-mapping.*'))
                <div class="menu-sub">
                    <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}">All Employees</a>
                    <a href="{{ route('fos-mapping.index') }}" class="{{ request()->routeIs('fos-mapping.*') ? 'active' : '' }}">FOS Mapping</a>
                </div>
                @endif
                @endif

                @if(auth()->user()->can('allocations.view'))
                <a href="{{ route('allocations.list') }}" class="menu-item {{ request()->routeIs('allocations.*', 'cases.*') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open"></i>
                    <span>Allocation</span>
                </a>
                @if(request()->routeIs('allocations.*', 'cases.*'))
                <div class="menu-sub">
                    <a href="{{ route('allocations.list') }}" class="{{ request()->routeIs('allocations.list', 'allocations.index', 'cases.*') ? 'active' : '' }}">Allocation List</a>
                    <a href="{{ route('allocations.report') }}" class="{{ request()->routeIs('allocations.report*') ? 'active' : '' }}">Allocation Report (IR)</a>
                    <a href="{{ route('allocations.monthly') }}" class="{{ request()->routeIs('allocations.monthly*') ? 'active' : '' }}">Monthly Allocation</a>
                    <a href="{{ route('allocations.download') }}" class="{{ request()->routeIs('allocations.download*') ? 'active' : '' }}">Allocation Download</a>
                    @canany(['allocations.import', 'allocations.assign'])
                    <a href="{{ route('allocations.import') }}" class="{{ request()->routeIs('allocations.import*') ? 'active' : '' }}">Allocation Data Upload</a>
                    @endcanany
                    @can('allocations.assign')
                    <a href="{{ route('allocations.reallocation') }}" class="{{ request()->routeIs('allocations.reallocation') ? 'active' : '' }}">FOS Reallocation</a>
                    <a href="{{ route('allocations.tco-reallocation') }}" class="{{ request()->routeIs('allocations.tco-reallocation') ? 'active' : '' }}">TCO Reallocation</a>
                    <a href="{{ route('allocations.delete') }}" class="{{ request()->routeIs('allocations.delete*') ? 'active' : '' }}">Allocation Delete</a>
                    @endcan
                </div>
                @endif
                @endif

                @php $pmVisitOnly = auth()->user()->hasRole('Product Manager') && !auth()->user()->hasAnyRole(['Super Admin', 'Agency Owner']); @endphp
                @if(auth()->user()->can('followups.view'))
                @php $fuHome = $pmVisitOnly || (!auth()->user()->can('tco.view') && auth()->user()->can('fos.view')) ? 'fos.responses' : (auth()->user()->can('tco.view') ? 'tco.responses' : 'follow-ups.visits'); @endphp
                <a href="{{ route($fuHome) }}" class="menu-item {{ request()->routeIs('follow-ups.*', 'tco.responses', 'fos.responses') ? 'active' : '' }}">
                    <i class="bi bi-telephone-outbound"></i>
                    <span>Follow-ups</span>
                </a>
                @if($pmVisitOnly && request()->routeIs('follow-ups.*', 'fos.responses'))
                <div class="menu-sub">
                    <a href="{{ route('fos.responses') }}" class="{{ request()->routeIs('fos.responses') ? 'active' : '' }}">Customer Visit Response</a>
                </div>
                @elseif(!$pmVisitOnly && request()->routeIs('follow-ups.*', 'tco.responses', 'fos.responses'))
                <div class="menu-sub">
                    @can('tco.view')
                    <a href="{{ route('tco.responses') }}" class="{{ request()->routeIs('tco.responses') ? 'active' : '' }}">TCO Customer Response</a>
                    @endcan
                    @can('fos.view')
                    <a href="{{ route('fos.responses') }}" class="{{ request()->routeIs('fos.responses') ? 'active' : '' }}">FOS Customer Response</a>
                    @endcan
                    @can('followups.import')
                    <a href="{{ route('follow-ups.import') }}" class="{{ request()->routeIs('follow-ups.import*') ? 'active' : '' }}">Follow-up Data Upload</a>
                    @endcan
                </div>
                @endif
                @endif

                @if(auth()->user()->can('collections.view'))
                <a href="{{ route('collections.index') }}" class="menu-item {{ request()->routeIs('collections.*') ? 'active' : '' }}">
                    <i class="bi bi-cash-stack"></i>
                    <span>Collection</span>
                </a>
                @if(request()->routeIs('collections.*') || ($pmVisitOnly && request()->routeIs('fos.product-collection')))
                <div class="menu-sub">
                    <a href="{{ route('collections.index') }}" class="{{ request()->routeIs('collections.index', 'collections.create', 'collections.pending', 'collections.approved') ? 'active' : '' }}">Collection</a>
                    @can('collections.verify')
                    <a href="{{ route('collections.approval') }}" class="{{ request()->routeIs('collections.approval') ? 'active' : '' }}">Collection Approval</a>
                    @endcan
                    @if($pmVisitOnly)
                    <a href="{{ route('fos.product-collection') }}" class="{{ request()->routeIs('fos.product-collection') ? 'active' : '' }}">Product-wise Collection</a>
                    @else
                    <a href="{{ route('collections.daily') }}" class="{{ request()->routeIs('collections.daily*') ? 'active' : '' }}">Daily Collection List</a>
                    @endif
                    @can('collections.import')
                    <a href="{{ route('collections.import') }}" class="{{ request()->routeIs('collections.import*') ? 'active' : '' }}">Collection Data Upload</a>
                    @endcan
                </div>
                @endif
                @endif

                {{-- Customer Response: its own sidebar item (not under TCO / FOS Management) --}}
                @php $bothResp = auth()->user()->can('tco.view') && auth()->user()->can('fos.view'); @endphp
                @if(auth()->user()->can('tco.view') && !auth()->user()->can('followups.view'))
                <a href="{{ route('tco.responses') }}" class="menu-item {{ request()->routeIs('tco.responses') ? 'active' : '' }}">
                    <i class="bi bi-chat-dots"></i>
                    <span>{{ $bothResp ? 'TCO Customer Response' : 'Customer Response' }}</span>
                </a>
                @endif
                @if(auth()->user()->can('fos.view') && !auth()->user()->can('followups.view'))
                <a href="{{ route('fos.responses') }}" class="menu-item {{ request()->routeIs('fos.responses') ? 'active' : '' }}">
                    <i class="bi bi-chat-dots"></i>
                    <span>{{ $bothResp ? 'FOS Customer Response' : 'Customer Response' }}</span>
                </a>
                @endif

                @if(auth()->user()->canAny(['fos.view', 'collections.view']) && !($pmVisitOnly && auth()->user()->can('collections.view')))
                <a href="{{ route('fos.product-collection') }}" class="menu-item {{ request()->routeIs('fos.product-collection') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Product-wise Collection</span>
                </a>
                @endif

                @if(auth()->user()->can('fos.view') && ! auth()->user()->hasRole('FOS'))
                <a href="{{ route('fos.performance') }}" class="menu-item {{ request()->routeIs('fos.performance') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt"></i>
                    <span>FOS Management</span>
                </a>
                @if(request()->routeIs('fos.performance'))
                <div class="menu-sub">
                    <a href="{{ route('fos.performance') }}" class="active">FOS Performance</a>
                </div>
                @endif
                @endif

                @if(auth()->user()->can('tco.view') && ! auth()->user()->hasRole('TCO'))
                <a href="{{ route('tco.performance') }}" class="menu-item {{ request()->routeIs('tco.performance') ? 'active' : '' }}">
                    <i class="bi bi-headset"></i>
                    <span>TCO Management</span>
                </a>
                @if(request()->routeIs('tco.performance'))
                <div class="menu-sub">
                    <a href="{{ route('tco.performance') }}" class="active">TCO Performance</a>
                </div>
                @endif
                @endif

                @if(auth()->user()->canAny(['agency_payout.view','payroll.view','reports.view']))
                <div class="sidebar-label">FINANCE & REPORTS</div>
                @endif

                @if(auth()->user()->can('agency_payout.view'))
                <a href="#" class="menu-item">
                    <i class="bi bi-wallet2"></i>
                    <span>Agency Payout</span>
                </a>
                @endif

                @if(auth()->user()->can('agency_payout.view'))
                <a href="{{ route('payouts.index') }}" class="menu-item {{ request()->routeIs('payouts.*') ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i>
                    <span>FOS Payout</span>
                </a>
                @if(request()->routeIs('payouts.*'))
                <div class="menu-sub">
                    <a href="{{ route('payouts.index') }}" class="{{ request()->routeIs('payouts.index') ? 'active' : '' }}">Monthly Payout</a>
                    <a href="{{ route('payouts.rules') }}" class="{{ request()->routeIs('payouts.rules*') ? 'active' : '' }}">Payout Structure</a>
                </div>
                @endif
                @endif

                @if(auth()->user()->can('payroll.view'))
                <a href="#" class="menu-item">
                    <i class="bi bi-receipt"></i>
                    <span>Payroll</span>
                </a>
                @endif

                @if(auth()->user()->can('reports.view'))
                <a href="{{ route('reports.manager-approval') }}" class="menu-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart"></i>
                    <span>Reports</span>
                </a>
                @if(request()->routeIs('reports.*'))
                <div class="menu-sub">
                    <a href="{{ route('reports.manager-approval') }}" class="{{ request()->routeIs('reports.manager-approval*') ? 'active' : '' }}">Manager Approval</a>
                    <a href="{{ route('reports.follow-up-summary') }}" class="{{ request()->routeIs('reports.follow-up-summary*') ? 'active' : '' }}">Follow-up Summary</a>
                    <a href="{{ route('reports.ptp-master') }}" class="{{ request()->routeIs('reports.ptp-master*') ? 'active' : '' }}">PTP Master</a>
                </div>
                @endif
                @endif

                @if(auth()->user()->canAny(['settings.view', 'permissions.assign']))
                <div class="sidebar-label">SYSTEM</div>
                @endif

                @can('permissions.assign')
                <a href="{{ route('role-permissions.index') }}"
                    class="menu-item {{ request()->routeIs('role-permissions.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i>
                    <span>Roles & Permissions</span>
                </a>
                @endcan

                @if(auth()->user()->can('settings.view'))
                <a href="#" class="menu-item">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
                @endif

                <a href="{{ route('password.change') }}" class="menu-item {{ request()->routeIs('password.change*') ? 'active' : '' }}">
                    <i class="bi bi-key"></i>
                    <span>Change Password</span>
                </a>
                @endif {{-- /tcoOnly --}}
            </nav>

            <div class="sidebar-footer">
                <div class="footer-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</small>
                </div>
                <i class="bi bi-three-dots ms-auto"></i>
            </div>
        </aside>

        <main class="main-content">

            <header class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <div>
                        <h6>@yield('page-heading', 'Dashboard')</h6>
                        <small>Collection Agency Management System</small>
                    </div>
                </div>


                <div class="topbar-actions">
                    <button class="icon-button">
                        <i class="bi bi-search"></i>
                    </button>

                    <button class="icon-button notification-button">
                        <i class="bi bi-bell"></i>
                        <span></span>
                    </button>

                    <div class="topbar-profile">
                        <div class="profile-avatar">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="profile-info">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</small>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>
                            Logout
                        </button>
                    </form>
                </div>

            </header>

            <section class="page-content">
                @if(session('access_denied'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-shield-lock me-1"></i> {{ session('access_denied') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @yield('content')
            </section>

            <footer class="app-footer">
                © {{ date('Y') }} CAMS. All rights reserved. &nbsp;·&nbsp; Release 1.0
            </footer>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>

</body>

</html>