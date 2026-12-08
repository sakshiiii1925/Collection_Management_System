<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small mb-1">From</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label small mb-1">To</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
            {{ $slot ?? '' }}
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                <a href="{{ route($route) }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>
