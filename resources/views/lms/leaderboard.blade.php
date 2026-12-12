@extends('layouts.app')
@section('content')
    <section class="page">
        <div class="section-heading">
            <p class="section-eyebrow">CELEBRATE PROGRESS</p>
            <h1>Our young creator stars</h1>
            <p>Points are earned by completing lessons, passing quizzes and seeing projects through.</p>
        </div>
        <div class="table-wrap" style="margin-top:28px">
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Creator</th>
                        <th>Learning level</th>
                        <th>Points</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td><b>#{{ $loop->iteration }}</b></td>
                            <td><span
                                    class="user-chip"><span>{{ strtoupper(substr($student->name, 0, 1)) }}</span><b>{{ $student->name }}</b></span>
                            </td>
                            <td>Future creator</td>
                            <td><span class="badge">★ {{ number_format($student->points) }}</span></td>
                    </tr>@empty <tr>
                            <td colspan="4">The leaderboard is waiting for its first learners.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
