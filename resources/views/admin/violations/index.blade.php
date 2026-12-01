@extends('layouts.admin')
@section('title', 'Violations Archive')
@section('heading', 'Violations Archive')
@section('lead', 'Record and manage violation cases for municipal follow-up.')

@push('head')
<style>
  .violation-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
  .violation-form label{display:block;margin-bottom:5px;font-size:12px;font-weight:600}
  .violation-form input,.violation-form select,.violation-form textarea{width:100%;min-width:0}
  .violation-form textarea{min-height:76px;padding:9px 11px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);font:inherit;resize:vertical}
  .violation-form .wide{grid-column:1/-1}
  .violation-create-actions{display:flex;justify-content:flex-end;grid-column:1/-1}
  .violation-edit{min-width:260px}
  .violation-edit summary{color:var(--blue);cursor:pointer;font-size:12px;font-weight:600}
  .violation-edit .violation-form{grid-template-columns:1fr}
  .violation-errors{margin:0 0 12px;color:var(--red);font-size:12px}
  .violation-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px}
  .violation-pagination{padding:14px 18px}
  @media(max-width:760px){.violation-form{grid-template-columns:1fr}.violation-form .wide,.violation-create-actions{grid-column:auto}.violation-toolbar{align-items:flex-start;flex-direction:column}}
</style>
@endpush

@section('content')
<section class="card" aria-labelledby="create-violation-title">
    <div class="card-head"><h2 id="create-violation-title">Record a violation</h2></div>
    @if($errors->any())
        <ul class="violation-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <form class="violation-form" method="POST" action="{{ route('admin.violations.store') }}">
        @csrf
        <div><label for="new-violation-barangay">Barangay</label>
            <select id="new-violation-barangay" name="barangay" required>
                <option value="">Select barangay</option>
                @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected(old('barangay') === $barangay)>{{ $barangay }}</option>@endforeach
            </select>
        </div>
        <div><label for="new-violation-category">Violation type</label>
            <select id="new-violation-category" name="category" required>
                <option value="">Select type</option>
                @foreach($categories as $key => $category)
                    @if($category['selectable'] ?? true)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $category['label'] }}</option>@endif
                @endforeach
            </select>
        </div>
        <div><label for="new-violation-date">Occurrence date</label><input id="new-violation-date" type="date" name="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}" required></div>
        <div class="wide"><label for="new-violation-description">Description</label><textarea id="new-violation-description" name="description" maxlength="5000" required>{{ old('description') }}</textarea></div>
        <div><label for="new-violation-status">Status</label>
            <select id="new-violation-status" name="status" required>
                @foreach($statuses as $status)<option value="{{ $status }}" @selected(old('status', 'open') === $status)>{{ ucfirst($status) }}</option>@endforeach
            </select>
        </div>
        <div class="violation-create-actions"><button class="btn primary" type="submit">Save violation</button></div>
    </form>
</section>

<form class="filters card admin-archive-filters" method="GET" action="{{ route('admin.violations.index') }}">
    <div><label for="violation-search">Search</label><input id="violation-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Reference or description"></div>
    <div><label for="violation-barangay">Barangay</label>
        <select id="violation-barangay" name="barangay">
            <option value="">All barangays</option>
            @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected($filters['barangay'] === $barangay)>{{ $barangay }}</option>@endforeach
        </select>
    </div>
    <div><label for="violation-status">Status</label>
        <select id="violation-status" name="status">
            <option value="">All statuses</option>
            @foreach($statuses as $status)<option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>@endforeach
        </select>
    </div>
    <div class="btns"><button class="btn primary" type="submit">Filter</button><a class="btn" href="{{ route('admin.violations.index') }}">Reset</a></div>
</form>

<section class="card flush">
    <div class="violation-toolbar">
        <h2>Archived records</h2>
        <span class="muted small">{{ $violations->total() }} {{ \Illuminate\Support\Str::plural('record', $violations->total()) }}</span>
    </div>
    <div class="table-wrap">
        <table class="table responsive-table">
            <caption>Violation archive</caption>
            <thead><tr><th>Reference</th><th>Violation</th><th>Barangay</th><th>Occurrence date</th><th>Status</th><th>Update</th></tr></thead>
            <tbody>
            @forelse($violations as $violation)
                <tr>
                    <td data-label="Reference"><strong>{{ $violation->reference }}</strong></td>
                    <td data-label="Violation">
                        <div><strong>{{ $categories[$violation->category]['label'] ?? ucfirst($violation->category) }}</strong></div>
                        <div class="muted small">{{ \Illuminate\Support\Str::limit($violation->description, 140) }}</div>
                    </td>
                    <td data-label="Barangay">{{ $violation->barangay }}</td>
                    <td data-label="Occurrence date">{{ $violation->occurred_at->format('M j, Y') }}</td>
                    <td data-label="Status"><span class="pill {{ $violation->status === 'resolved' ? 'green' : ($violation->status === 'dismissed' ? 'grey' : 'warning') }}">{{ ucfirst($violation->status) }}</span></td>
                    <td data-label="Update">
                        <details class="violation-edit">
                            <summary>Edit record</summary>
                            <form class="violation-form" method="POST" action="{{ route('admin.violations.update', $violation) }}">
                                @csrf
                                @method('PUT')
                                <div><label for="barangay-{{ $violation->id }}">Barangay</label>
                                    <select id="barangay-{{ $violation->id }}" name="barangay" required>
                                        @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected($violation->barangay === $barangay)>{{ $barangay }}</option>@endforeach
                                    </select>
                                </div>
                                <div><label for="category-{{ $violation->id }}">Violation type</label>
                                    <select id="category-{{ $violation->id }}" name="category" required>
                                        @foreach($categories as $key => $category)
                                            @if($category['selectable'] ?? true)<option value="{{ $key }}" @selected($violation->category === $key)>{{ $category['label'] }}</option>@endif
                                        @endforeach
                                    </select>
                                </div>
                                <div><label for="date-{{ $violation->id }}">Occurrence date</label><input id="date-{{ $violation->id }}" type="date" name="occurred_at" value="{{ $violation->occurred_at->toDateString() }}" required></div>
                                <div><label for="description-{{ $violation->id }}">Description</label><textarea id="description-{{ $violation->id }}" name="description" maxlength="5000" required>{{ $violation->description }}</textarea></div>
                                <div><label for="status-{{ $violation->id }}">Status</label>
                                    <select id="status-{{ $violation->id }}" name="status" required>
                                        @foreach($statuses as $status)<option value="{{ $status }}" @selected($violation->status === $status)>{{ ucfirst($status) }}</option>@endforeach
                                    </select>
                                </div>
                                <button class="btn primary" type="submit">Save changes</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted empty">No violation records match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="violation-pagination">{{ $violations->links() }}</div>
</section>
@endsection
