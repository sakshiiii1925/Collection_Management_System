@php
    $map = ['stable' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'rollback' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            'normal' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'unpaid' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'];
@endphp
<span class="badge {{ $map[$status] ?? 'bg-secondary' }}">{{ \App\Models\CollectionCase::STATUSES[$status] ?? ucfirst($status) }}</span>
