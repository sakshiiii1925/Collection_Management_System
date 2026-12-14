{{-- Bucket <option>s: 1-6, X, MATURE, WOFF first; buckets 7-12 grouped under "More buckets". Pass $withRange = true to show the DPD range. --}}
@php $withRange = $withRange ?? false; $selBucket = request('bucket'); @endphp
@foreach(\App\Models\CollectionCase::BUCKETS_SHOWN as $b)<option value="{{ $b }}" @selected($selBucket === $b)>Bucket {{ $b }}{{ $withRange ? ' (' . \App\Models\CollectionCase::bucketRange($b) . ')' : '' }}</option>@endforeach
<optgroup label="More buckets (7-12)">@foreach(\App\Models\CollectionCase::BUCKETS_MORE as $b)<option value="{{ $b }}" @selected($selBucket === $b)>Bucket {{ $b }}{{ $withRange ? ' (' . \App\Models\CollectionCase::bucketRange($b) . ')' : '' }}</option>@endforeach</optgroup>
