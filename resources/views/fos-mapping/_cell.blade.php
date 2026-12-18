{{-- One mapping field of a FOS, per product. Vars: $e (Employee with officeDetails + productManagers), $field. --}}
@php $by = $e->mappingByProduct($field); @endphp
@if(! $by)
    @if($e->officeDetails?->$field){{ $e->officeDetails->$field }}@else<span class="text-muted">—</span>@endif
@elseif(count(array_unique($by)) === 1)
    {{ reset($by) }}
@else
    @foreach($by as $p => $n)<div class="small"><span class="text-muted">{{ $p }}</span> {{ $n }}</div>@endforeach
@endif
