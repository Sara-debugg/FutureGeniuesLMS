@extends('layouts.app') @section('content')
    <section class="wrap">
        <h1>{{ $title }}</h1>
        <div class="grid">
            @foreach ($stats as $label => $value)
                <div class="card">
                    <div class="stat">{{ $value }}</div>
                    <div class="muted">{{ $label }}</div>
                </div>
            @endforeach
        </div>
        <h2 style="margin-top:35px">Your activity</h2>
        <div class="grid">
            @forelse($items as $item)
                <div class="card">
                    <h3>{{ $item->title ?? $item->name }}</h3>
                    @if (isset($item->pivot))
                        <p>Progress: {{ $item->pivot->progress }}%</p>
                    @elseif(isset($item->level))
                    <p class="tag">{{ $item->level }}</p>@else<p class="muted">Linked learner</p>
                    @endif
                </div>
            @empty <p>No activity yet.</p>
            @endforelse
        </div>
    </section>
@endsection
