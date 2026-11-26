@php
    $map = ['open' => 'bg-secondary', 'in_progress' => 'bg-info text-dark', 'promised' => 'bg-warning text-dark',
            'partially_paid' => 'bg-primary', 'closed' => 'bg-success', 'withdrawn' => 'bg-dark'];
@endphp
<span class="badge {{ $map[$status] ?? 'bg-secondary' }}">{{ \App\Models\CollectionCase::STATUSES[$status] ?? ucfirst($status) }}</span>
