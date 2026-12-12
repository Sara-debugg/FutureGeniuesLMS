@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">ADMIN CONFIGURATION</p>
        <h1>Plans & badges</h1>
        <h2>Membership plans</h2>
        <p class="muted">Active memberships include premium course access. List your mentoring/support benefits below.</p>
        <div class="card-grid">
            @foreach ($plans as $plan)
                <form class="card" method="post" action="{{ route('admin.plans.update', $plan) }}">@csrf
                    @method('put')<label class="form-label">Name</label><input class="form-control" name="name"
                        value="{{ $plan->name }}" required><label class="form-label">Monthly PKR</label><input
                        class="form-control" type="number" name="monthly_price" value="{{ $plan->monthly_price }}"
                        min="1" required><label class="form-label">Yearly PKR</label><input class="form-control"
                        type="number" name="yearly_price" value="{{ $plan->yearly_price }}" min="1" required><label
                        class="form-label">Benefits (one per line)</label>
                    <textarea name="features" required>{{ implode("\n", $plan->features) }}</textarea><button class="button">Save plan</button>
                </form>
            @endforeach
        </div>
        <h2 style="margin-top:30px">Achievement rules</h2>
        <div class="card-grid">
            @foreach ($badges as $badge)
                <form class="card" method="post" action="{{ route('admin.badges.update', $badge->id) }}">@csrf
                    @method('put')<label class="form-label">Name</label><input class="form-control" name="name"
                        value="{{ $badge->name }}" required><label class="form-label">Description</label>
                    <textarea name="description" required>{{ $badge->description }}</textarea><label class="form-label">Icon</label><input class="form-control"
                        name="icon" value="{{ $badge->icon }}" required><label class="form-label">Points
                        threshold</label><input class="form-control" type="number" name="points_required"
                        value="{{ $badge->points_required }}" min="1" required><button class="button">Save badge
                        rule</button>
                </form>
            @endforeach
        </div>
    </section>
@endsection
