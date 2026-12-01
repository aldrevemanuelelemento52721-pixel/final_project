@php
    $categories = config('concerns.categories');
    $categoryLabels = collect($concern->categoryKeys())
        ->map(fn ($key) => $categories[$key]['label'] ?? ucfirst($key));
    $detailTitle = $concern->getAttribute('title') ?: $categoryLabels->first() ?: 'Concern report';
    $primaryReviewers = $concern->primaryReviewers();
    $isEnvironmentConcern = $concern->isEnvironmentRelated();
    $canDecide = ! $isEnvironmentConcern || auth()->user()->isEnvironmentCommitteeMember();
    $mapLocation = trim((string) $concern->location) ?: 'Near '.$concern->barangay;
    $coordinates = $concern->latitude !== null && $concern->longitude !== null
        ? number_format((float) $concern->latitude, 4, '.', '').', '.number_format((float) $concern->longitude, 4, '.', '')
        : null;
    $reviewerLabels = collect($primaryReviewers)->map(fn ($reviewer) => str_contains($reviewer, 'MENRO')
        ? 'MENRO'
        : (str_starts_with($reviewer, 'Committee on Environmental Protection')
            ? 'Committee on Environmental Protection'
            : $reviewer));
    $highlightWords = $hits ?? [];
@endphp

<x-back-link :href="route('staff.concerns.index')" label="Back to all concerns" />

<section class="card staff-detail-card">
  <div class="staff-detail-topline">
    <div>
      <div class="eyebrow">Concern reference</div>
      <h1 class="staff-detail-reference">{{ $concern->reference }}</h1>
    </div>
    @if($noMatches)
      <span class="staff-detail-status">No ordinance found</span>
    @else
      <span class="staff-detail-status">{{ $concern->staffStatus()[0] }}</span>
    @endif
  </div>

  <h2 class="staff-detail-title">{{ $detailTitle }}</h2>
  <div class="staff-detail-metadata">
    <p>Submitted on {{ $concern->submitted_at->format('M j, Y') }} <span aria-hidden="true">•</span> Concern Barangay: {{ $concern->barangay }}</p>
    <p>Submitted by: {{ $concern->user?->name ?: 'Account unavailable' }} <span aria-hidden="true">•</span> Registered barangay: {{ $concern->registered_barangay ?: ($concern->user?->barangay?->name ?: 'Not recorded') }}</p>
  </div>
  @if($concern->assigned_to)
    <p class="staff-detail-assignment">Assigned to: {{ $concern->assigned_to }}</p>
  @endif

  <div class="staff-detail-facts">
    <div class="staff-detail-fact">
      <span class="staff-detail-label">Category</span>
      <span class="staff-detail-value">{{ $categoryLabels->implode(' • ') }}</span>
    </div>
    <div class="staff-detail-fact">
      <span class="staff-detail-label">Map Pin</span>
      <span class="staff-detail-value">{{ $mapLocation }}{{ $coordinates ? ' ('.$coordinates.')' : '' }}</span>
    </div>
    <div class="staff-detail-fact">
      <span class="staff-detail-label">Primary Reviewers</span>
      <span class="staff-detail-value" title="{{ implode('; ', $primaryReviewers) }}">{{ $reviewerLabels->isNotEmpty() ? $reviewerLabels->implode(' • ') : 'Not assigned' }}</span>
    </div>
  </div>

  @if($isEnvironmentConcern)
    <div class="staff-detail-permission {{ $canDecide ? 'is-allowed' : 'is-restricted' }}" role="status">
      @if($canDecide)
        You are assigned to the Environment Committee and may approve or disapprove this concern.
      @else
        View only: only SB members assigned to the Environment Committee may approve or disapprove this concern.
      @endif
    </div>
  @endif

  <section class="staff-detail-evidence" aria-labelledby="concern-evidence-title">
    <h2 id="concern-evidence-title">Concern Description &amp; Evidence</h2>
    <div class="staff-detail-evidence-content{{ $concern->photo_path && $photoAvailable ? ' has-photo' : '' }}">
      @if($concern->photo_path)
        @if($photoAvailable)
          <figure class="staff-detail-photo">
            <a href="{{ route('staff.concerns.photo', $concern) }}" target="_blank" rel="noopener" aria-label="Open the full-size concern photo">
              <img src="{{ route('staff.concerns.photo', $concern) }}" alt="Photo evidence for concern {{ $concern->reference }}" loading="lazy" decoding="async">
            </a>
            <figcaption>Attached photo · Open full-size</figcaption>
          </figure>
        @else
          <p class="staff-detail-photo-unavailable" role="status">The attached concern photo is unavailable.</p>
        @endif
      @endif
      <div class="staff-detail-description">
        {!! \App\Support\Highlight::words($concern->description, $highlightWords) !!}
      </div>
    </div>
  </section>
</section>
