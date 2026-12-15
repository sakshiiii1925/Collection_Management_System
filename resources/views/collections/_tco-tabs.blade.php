{{-- Tabs inside Collection Approval: Approval Sheet (the Pending Approval Sheet is a sidebar item) --}}
@php $sheetStatus = request('status', 'pending'); @endphp
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link {{ $sheetStatus === 'verified' ? 'active fw-semibold' : 'text-muted' }}" href="{{ route('collections.approval', ['status' => 'verified']) }}"><i class="bi bi-patch-check me-1"></i> Approval Sheet</a></li>
</ul>
