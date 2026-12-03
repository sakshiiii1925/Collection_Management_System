{{-- Tabs of the Collection page: all collections / pending for approval / approved collection list --}}
@php
    $tabs = [
        'collections.index' => 'Collection',
        'collections.pending' => 'Pending for Approval',
        'collections.approved' => 'Approved Collection List',
    ];
@endphp
<ul class="nav nav-tabs mb-4">
    @foreach($tabs as $route => $label)
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs($route) ? 'active fw-semibold' : 'text-muted' }}" href="{{ route($route) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>
