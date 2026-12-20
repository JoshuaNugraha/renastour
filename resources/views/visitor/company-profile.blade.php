@extends('layouts.visitor')

@section('title', 'Company Profile — Renas Tour')
@section('page', 'company')

@section('content')
  @php
    $banner = $companyProfile['banner'];
    $story = $companyProfile['story'];
    $stats = $companyProfile['stats'];
    $cards = $companyProfile['cards'];
  @endphp

  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>{{ $banner['title'] }}</h1>
        @if ($banner['subtitle'] !== null)
          <p>{{ $banner['subtitle'] }}</p>
        @endif
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="company-story">
          <div>
            <h2 class="sec-title" style="margin-bottom: 16px;">
              {{ $story['title'] }}
              @if ($story['title_highlight'] !== null)
                <span>{{ $story['title_highlight'] }}</span>
              @endif
            </h2>
            @foreach ($story['paragraphs'] as $paragraphLines)
              <p style="color: var(--ink-muted); margin-bottom: {{ $loop->last ? '26px' : '14px' }};">
                @foreach ($paragraphLines as $line){{ $line }}@if (! $loop->last)<br />@endif
                @endforeach
              </p>
            @endforeach
            @if ($story['cta_label'] !== null && $story['cta_url'] !== null)
              <a
                href="{{ $story['cta_url'] }}"
                class="btn btn-azure"
                @if ($story['cta_is_external']) target="_blank" rel="noopener" @endif
              >{{ $story['cta_label'] }}</a>
            @endif
          </div>
          <div style="border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-md);">
            <img
              src="{{ $story['image_url'] }}"
              alt="{{ $story['image_alt'] }}"
              style="width: 100%; aspect-ratio: 4/3; object-fit: cover;"
            />
          </div>
        </div>

        @if ($stats !== [])
          <div class="stats-row">
            @foreach ($stats as $statItem)
              <div class="stat-tile" data-stat-tone="{{ $statItem['tone'] }}">
                <div style="font-family: var(--font-display); font-size: 2.15rem; font-weight: 800; color: {{ $statItem['color'] }};">{{ $statItem['value'] }}</div>
                <p style="font-size: 0.88rem; color: var(--ink-muted); margin-top: 6px;">{{ $statItem['label'] }}</p>
              </div>
            @endforeach
          </div>
        @endif

        @if ($cards !== [])
          <div class="edu-grid" style="margin-top: 32px;">
            @foreach ($cards as $cardItem)
              <div class="edu-card">
                <h3>{{ $cardItem['title'] }}</h3>
                <p>
                  @foreach ($cardItem['lines'] as $line){{ $line }}@if (! $loop->last)<br />@endif
                  @endforeach
                </p>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>
  </main>
@endsection
