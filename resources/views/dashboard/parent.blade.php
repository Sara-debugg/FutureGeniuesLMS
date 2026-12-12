@extends('layouts.app')
@section('content')<section class="page">
        <p class="section-eyebrow">PARENT PORTAL</p>
        <h1>Learning moments, made visible</h1>
        <p class="muted">Celebrate the work your child is putting in and support their next step.</p>
        <div class="card-grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
            @forelse($children as $child)
                <article class="card">
                    <div style="display:flex;justify-content:space-between;align-items:center"><span
                            class="user-chip"><span>{{ strtoupper(substr($child->name, 0, 1)) }}</span>
                            <h3>{{ $child->name }}</h3>
                        </span><span class="badge">{{ $child->points }} points</span></div>
                    <p class="muted">{{ $child->courses->count() }} course{{ $child->courses->count() === 1 ? '' : 's' }} in
                        progress</p>
                    @forelse($child->courses as $course)
                        <div style="margin:17px 0">
                            <div style="display:flex;justify-content:space-between;font-size:.88rem">
                                <b>{{ $course->title }}</b><span>{{ $course->pivot->progress }}%</span>
                            </div>
                            <div class="progress-track" style="margin-top:6px">
                                <div class="progress-fill" style="width:{{ $course->pivot->progress }}%"></div>
                            </div>
                    </div>@empty <p class="muted">No active courses yet.</p>
                    @endforelse
                </article>
            @empty <div class="empty">
                    <h3>No learners linked yet</h3>
                    <p>Ask an administrator to link your parent account to your child’s student profile.</p>
                </div>
            @endforelse
        </div>
</section>@endsection
