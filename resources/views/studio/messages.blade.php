@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">ADMIN INBOX</p>
        <h1>Contact messages</h1>
        <div class="table-wrap" style="margin-top:28px">
            <table>
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $message)
                        <tr>
                            <td><b>{{ $message->name }}</b><br><small>{{ $message->email }}<br>{{ $message->phone }}</small>
                            </td>
                            <td><b>{{ $message->subject }}</b><br><span
                                    class="muted">{{ Str::limit($message->message, 120) }}</span></td>
                            <td><span
                                    class="status {{ $message->status === 'new' ? '' : 'draft' }}">{{ $message->status }}</span>
                            </td>
                            <td>
                                <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf
                                    @method('PATCH')<button
                                        class="button button-small">{{ $message->status === 'resolved' ? 'Reopen' : 'Resolve' }}</button>
                                </form>
                            </td>
                    </tr>@empty <tr>
                            <td colspan="4">No messages yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
