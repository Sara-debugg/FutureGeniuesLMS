@extends('layouts.app')
@section('content')
    <section class="page">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:15px">
            <div>
                <p class="section-eyebrow">ADMIN CONTROL CENTER</p>
                <h1>Good to see you, admin</h1>
                <p class="muted">A live view of the FutureGenius learning community.</p>
            </div><a class="button" href="{{ route('studio.courses') }}">Manage courses</a>
        </div>
        <div class="metric-grid" style="margin:28px 0">
            @foreach ($metrics as $label => $value)
                <div class="metric"><b>{{ number_format($value) }}</b><span class="muted">{{ $label }}</span></div>
            @endforeach
        </div>
        <div class="two-col" style="align-items:start">
            <div>
                <h2>Newest community members</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentUsers as $user)
                                <tr>
                                    <td><b>{{ $user->name }}</b><br><small>{{ $user->email }}</small></td>
                                    <td><span class="badge">{{ ucfirst($user->role) }}</span></td>
                                    <td>{{ $user->created_at->format('M d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div>
                <h2>Recent payments</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayments as $payment)
                                <tr>
                                    <td>{{ $payment->user?->name ?? 'Deleted user' }}</td>
                                    <td>PKR {{ number_format($payment->amount) }}</td>
                            </tr>@empty <tr>
                                    <td colspan="2">No payments recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p style="margin-top:16px"><a class="button button-outline" href="{{ route('admin.users') }}">Manage
                        users</a> <a class="button button-outline" href="{{ route('admin.messages') }}">View messages</a>
                </p>
            </div>
        </div>
    </section>
@endsection
