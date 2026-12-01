{{-- One concern with candidate ordinances: compare the text, then confirm, reject or reassign. --}}
@extends('layouts.staff')
@section('title', 'Concern Detail')
@section('crumb', 'Concern detail')

@section('content')
@php
    $sel = $selected['match'];            // the selected suggestion (score, ordinance)
    $hits = $selected['hits'];            // keywords found in the concern
    $decided = in_array($concern->decision, ['confirmed', 'rejected'], true);
    $isEnvironmentConcern = $concern->isEnvironmentRelated();
    $isEnvironmentCommitteeMember = auth()->user()->isEnvironmentCommitteeMember();
    $canDecide = ! $isEnvironmentConcern || $isEnvironmentCommitteeMember;
@endphp

<div class="staff-concern-detail">
  @include('staff.concerns.partials.detail-overview', [
      'concern' => $concern,
      'photoAvailable' => $photoAvailable,
      'hits' => $hits,
      'noMatches' => false,
  ])

  <div class="grid-split concern-detail-grid staff-detail-workspace">
    <section class="card staff-detail-card">
      <h2>Matching ordinances</h2>
      <p class="muted small">Select an ordinance to compare its relevant section with this concern.</p>
      <div class="staff-detail-candidates">
        @foreach($cands as $c)
          @php $m = $c['match']; @endphp
          <a class="cand {{ $m->ordinance_id === $sel->ordinance_id ? 'selected' : '' }}" href="{{ route('staff.concerns.show', [$concern, 'o' => $m->ordinance_id]) }}">
            <h3>{{ $m->ordinance->title }}</h3>
            <div class="muted small">{{ $m->ordinance->number }}</div>
            <div class="pct"><div class="bar"><i style="width:{{ $m->percent }}%"></i></div>{{ $m->percent }}% • {{ ucfirst($m->confidence) }}</div>
            <div class="chips">@foreach($c['hits'] as $h)<span class="chip">{{ $h }}</span>@endforeach</div>
          </a>
        @endforeach
      </div>
    </section>

    <div class="stack">
      <section class="card staff-detail-card">
        <h2>Ordinance comparison</h2>
        @if($section)
          <div class="eyebrow mt">Section {{ $section['n'] }}: {{ $section['title'] }} · {{ $sel->ordinance->title }}</div>
          <div class="section-text">{!! \App\Support\Highlight::words($section['text'], $hits) !!}</div>
        @else
          <p class="muted mt">No specific section was identified for this ordinance.</p>
        @endif
        <div class="callout"><b>Why this match was suggested</b>
          @foreach($sel->reasons as $r){{ $r }}. @endforeach
          This is a rule-based match (category + keywords, score {{ $sel->score }}), so staff should read the section and decide whether it really fits.</div>
      </section>

      <section class="card staff-detail-card">
        <h2>{{ $isEnvironmentConcern ? 'Concern decision' : 'Staff decision' }}</h2>
        @if($decided)
          <div class="callout {{ $concern->decision === 'confirmed' ? 'green' : 'amber' }} mt"><b>{{ $isEnvironmentConcern ? ($concern->decision === 'confirmed' ? 'Concern approved' : 'Concern disapproved') : ($concern->decision === 'confirmed' ? 'Match confirmed' : 'Match rejected') }}</b>
            {{ $concern->matchedOrdinance ? $concern->matchedOrdinance->title.' • ' : '' }}{{ $concern->reviewed_at->format('j M Y, h:i A') }}{{ $canDecide && $concern->decision !== 'confirmed' ? '. You can still change the decision below.' : '.' }}</div>
        @endif
        @if($canDecide)
          <form method="POST" action="{{ route('staff.concerns.decide', $concern) }}">
            @csrf
            <input type="hidden" name="ordinance_id" value="{{ $sel->ordinance_id }}">
            <label for="note">Message *</label>
            <textarea id="note" name="note" maxlength="500" required placeholder="Add a message for the activity log">{{ old('note') }}</textarea>
            <div class="staff-detail-actions">
              <button class="btn primary" type="submit" name="action" value="confirm" {{ $concern->decision==='confirmed'?'disabled':'' }}>{{ $concern->decision==='confirmed' ? ($isEnvironmentConcern ? 'Concern approved' : 'Match confirmed').' on '.($concern->match_confirmed_at?->format('j M Y') ?: 'a previous date') : ($isEnvironmentConcern ? 'Approve concern' : 'Confirm match') }}</button>
              <button class="btn danger" type="button" data-open="rejectMatch" {{ $concern->decision==='confirmed'?'disabled':'' }}>{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Reject' }}</button>
              @unless($isEnvironmentConcern)<button class="btn outline" type="button" data-open="reassign">Reassign</button>@endunless
            </div>
          </form>
        @else
          <p class="muted mt">This concern can be viewed but not edited from your account.</p>
        @endif
      </section>
    </div>
  </div>

  <section class="card staff-detail-card staff-detail-timeline">
    <h2>Activity Timeline</h2>
    <div class="staff-activity-timeline">@include('partials.timeline', ['concern' => $concern])</div>
  </section>
</div>
@endsection

@push('modals')
@if($canDecide)
  <div class="modal-back {{ $errors->has('rejection_reason') ? 'open' : '' }}" id="rejectMatch" role="dialog" aria-modal="true" aria-labelledby="rejectTitle">
    <form class="modal" method="POST" action="{{ route('staff.concerns.decide',$concern) }}">
      @csrf
      <input type="hidden" name="action" value="reject">
      <input type="hidden" name="ordinance_id" value="{{ $sel->ordinance_id }}">
      <div class="modal-head"><h2 id="rejectTitle">{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Reject match' }}</h2><button type="button" data-close aria-label="Close">×</button></div>
      <label for="rejectionReason">{{ $isEnvironmentConcern ? 'Reason for disapproval' : 'Reason for rejection' }} *</label>
      <textarea id="rejectionReason" name="rejection_reason" data-min-words="21" maxlength="1000" required placeholder="{{ $isEnvironmentConcern ? 'Explain why this concern is being disapproved in at least 21 words.' : 'Explain why this ordinance does not fit in at least 21 words.' }}">{{ old('rejection_reason') }}</textarea>
      <div class="hint"><span id="rejectionCount">0</span> words · more than 20 required</div>
      @error('rejection_reason')<div class="error show">{{ $message }}</div>@enderror
      <div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button><button type="submit" class="btn danger">{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Reject match' }}</button></div>
    </form>
  </div>
@endif
{{-- Reassign pop-up --}}
@unless($isEnvironmentConcern)
<div class="modal-back {{ $errors->hasAny(['assigned_to', 'reason']) ? 'open' : '' }}" id="reassign" role="dialog" aria-modal="true" aria-labelledby="rTitle">
  <form class="modal" method="POST" action="{{ route('staff.concerns.reassign', $concern) }}">
    @csrf
    <div class="modal-head"><h2 id="rTitle">Reassign concern</h2><button type="button" data-close aria-label="Close">×</button></div>
    <div class="callout"><b>Current assignment</b>{{ $concern->assigned_to ?: 'Not yet assigned (Municipal Planning and Development Office handles it by default).' }}</div>

    <label for="rTo">Assign to</label>
    <select id="rTo" name="assigned_to">@foreach($offices as $o)<option @selected(old('assigned_to') === $o)>{{ $o }}</option>@endforeach</select>

    <label for="rWhy">Reason for reassignment *</label>
    <textarea id="rWhy" name="reason" maxlength="500" placeholder="Why should this concern go to another office?">{{ old('reason') }}</textarea>

    <div class="callout mt" style="font-size:11px">The new office will see this reason in the activity log. The citizen's status page does not change.</div>
    <div class="modal-actions">
      <button class="btn" type="button" data-close>Cancel</button>
      <button class="btn primary" type="submit">Confirm reassignment</button>
    </div>
  </form>
</div>
@endunless
@endpush
@push('scripts')
<script>
const rejectionReason=document.getElementById("rejectionReason");
const rejectionCount=document.getElementById("rejectionCount");
if(rejectionReason){
 const countWords=value=>(value.match(/[\p{L}\p{N}]+(?:['’][\p{L}\p{N}]+)*/gu)||[]).length;
 const update=()=>{
  const words=countWords(rejectionReason.value);
  rejectionCount.textContent=words;
  rejectionReason.setCustomValidity(words>20?"Please provide a reason with more than 20 words.":"");
 };
 rejectionReason.addEventListener("input",update);update();
}
</script>
@endpush
