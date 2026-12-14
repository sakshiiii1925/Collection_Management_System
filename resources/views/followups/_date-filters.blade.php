{{-- From / To / Finance / Product filter fields, shared by List Visit and Visit Response. Needs $finances and $products. --}}
<div class="col-6 col-md-2"><label class="form-label small mb-1">From date</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
<div class="col-6 col-md-2"><label class="form-label small mb-1">To date</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
<div class="col-6 col-md-2"><label class="form-label small mb-1">Finance</label>
    <select name="finance_name" class="form-select"><option value="">All finances</option>
        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
<div class="col-6 col-md-2"><label class="form-label small mb-1">Product</label>
    <select name="product" class="form-select"><option value="">All products</option>
        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
