{{-- All concerns with search, status, barangay and category filters. --}}
@extends('layouts.staff')
@section('title', 'Concerns')
@section('crumb', 'Concerns')

@section('content')
@php $cats = config('concerns.categories'); @endphp
<div class="page-head">
  <div>
    <h1>Concerns</h1>
    <p>Every concern sent by citizens, including new ones from the public form.</p>
  </div>
  <div class="muted small">{{ $concerns->total() }} of {{ $total }} concerns</div>
</div>

<form class="filters card" method="GET" action="{{ route('staff.concerns.index') }}">
  <div><label for="fq">Search</label><input type="search" id="fq" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, keyword or barangay"></div>
  <div><label for="fc">Category</label>
    <select id="fc" name="category"><option value="">All categories</option>
      @foreach($cats as $k => $c)@if($c['selectable'] ?? true)<option value="{{ $k }}" @selected(($filters['category'] ?? '') === $k)>{{ $c['label'] }}</option>@endif @endforeach
    </select></div>
  <div><label for="fs">Status</label>
    <select id="fs" name="status"><option value="">All statuses</option>
      @foreach(['Needs review', 'Reviewed', 'Rejected', 'Unmatched', 'No ordinance found'] as $s)<option @selected(($filters['status'] ?? '') === $s)>{{ $s }}</option>@endforeach
    </select></div>
  <div><label for="fb">Barangay</label>
    <select id="fb" name="barangay"><option value="">All barangays</option>
      @foreach(config('concerns.barangays') as $b)<option value="{{ $b }}" @selected(($filters['barangay'] ?? '') === $b)>{{ $b }}</option>@endforeach
    </select></div>
  <div class="btns"><button class="btn primary" type="submit">Filter</button><a class="btn" href="{{ route('staff.concerns.index') }}">Reset</a></div>
</form>

<section class="card flush">
  <div class="table-wrap">
    <table class="table" data-sortable>
      <caption>Community concerns</caption>
      <thead><tr><th scope="col" data-sort-type="text">Reference</th><th scope="col" data-sort-type="text">Concern</th><th scope="col" data-sort-type="text">Concern Barangay</th><th scope="col" data-sort-type="text">Submitted By</th><th scope="col" data-sort-type="text">Registered Barangay</th><th scope="col" data-sort-type="text">Categories</th><th scope="col" data-sort-type="text">Status</th><th scope="col" data-sort-type="date">Submitted</th></tr></thead>
      <tbody>
      @forelse($concerns as $c)
        @php [$label, $cls] = $c->staffStatus(); @endphp
        <tr class="clickable" data-href="{{ route('staff.concerns.show', $c) }}">
          <td data-label="Reference" data-sort="{{ $c->reference }}"><b>{{ $c->reference }}</b></td>
          <td data-label="Concern" data-sort="{{ $c->description }}">{{ \Illuminate\Support\Str::limit($c->description, 110) }}</td>
          <td data-label="Concern Barangay" data-sort="{{ $c->barangay }}">{{ $c->barangay }}</td>
          <td data-label="Submitted By" data-sort="{{ $c->user?->name }}">{{ $c->user?->name ?: 'Account unavailable' }}</td>
          <td data-label="Registered Barangay" data-sort="{{ $c->registered_barangay ?: $c->user?->barangay?->name }}">{{ $c->registered_barangay ?: ($c->user?->barangay?->name ?: 'Not recorded') }}</td>
          <td data-label="Categories"><div class="chips">@foreach($c->categoryKeys() as $k)<span class="chip {{ $cats[$k]['cls'] }}">{{ $cats[$k]['label'] }}</span>@endforeach</div></td>
          <td data-label="Status" data-sort="{{ $label }}"><span class="badge {{ $cls }}">{{ $label }}</span></td>
          <td data-label="Submitted" data-sort="{{ $c->submitted_at->toIso8601String() }}">{{ $c->submitted_at->format('j M Y') }}</td>
        </tr>
      @empty
        <tr><td colspan="8" class="empty">No concerns match your filters.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pager', ['p' => $concerns])
</section>
@endsection
