<ul class="nav nav-tabs mb-4">
    @can('agencies.view')
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('agencies.*') ? 'active' : '' }}" href="{{ route('agencies.index') }}">
                <i class="bi bi-building me-1"></i> Agencies
            </a>
        </li>
    @endcan
    @can('branches.view')
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('branches.*') ? 'active' : '' }}" href="{{ route('branches.index') }}">
                <i class="bi bi-diagram-3 me-1"></i> Branches
            </a>
        </li>
    @endcan
</ul>
