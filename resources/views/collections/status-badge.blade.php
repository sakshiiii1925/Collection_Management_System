@php $m = ['pending' => 'bg-warning text-dark', 'verified' => 'bg-success', 'rejected' => 'bg-danger']; @endphp
<span class="badge {{ $m[$status] ?? 'bg-secondary' }}">{{ ucfirst($status) }}</span>
