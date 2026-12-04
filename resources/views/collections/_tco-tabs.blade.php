{{-- Tabs inside Collection Approval: Pending Approval Sheet | Approval Sheet --}}
@php $sheetStatus = request('status', 'pending'); @endphp
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link {{ $sheetStatus === 'pending' ? 'active fw-semibold' : 'text-muted' }}" href="{{ route('collections.approval', ['status' => 'pending']) }}"><i class="bi bi-hourglass-split me-1"></i> Pending Approval Sheet</a></li>
    <li class="nav-item"><a class="nav-link {{ $sheetStatus === 'verified' ? 'active fw-semibold' : 'text-muted' }}" href="{{ route('collections.approval', ['status' => 'verified']) }}"><i class="bi bi-patch-check me-1"></i> Approval Sheet</a></li>
</ul>
