@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">STAY CONNECTED</p>
        <h1>Messages</h1>
        @if (auth()->user()->isAdmin())
            <p class="muted">Administrator view: all conversations. You can edit only your own messages. Only administrators
                can delete messages.
            </p>
        @endif
        @if (!auth()->user()->isAdmin())
            <p class="muted">Reply to received messages and edit only the messages you sent.</p>
        @endif
        <form class="card" method="post" action="{{ route('workspace.messages.send') }}">@csrf<label
                class="form-label">To</label><select name="recipient_id" required>
                @foreach ($recipients as $person)
                    <option value="{{ $person->id }}">{{ $person->name }} ({{ $person->role }})</option>
                @endforeach
            </select><label class="form-label">Message</label>
            <textarea name="body" maxlength="5000" required></textarea><button class="button">Send message</button>
        </form>
        @forelse ($messages as $message)
            <article class="card" style="margin-top:18px">
                <h3>{{ $message->sender }} → {{ $message->recipient }}</h3>
                @if ($message->reply_to_id)
                    <p class="muted">Replying to:
                        {{ $message->reply_deleted_at ? 'Original message removed by administrator.' : Str::limit($message->reply_body ?? 'Original message unavailable.', 180) }}
                    </p>
                @endif
                <p style="white-space:pre-wrap">{{ $message->body }}</p>
                <p class="muted">{{ $message->created_at }} · {{ $message->read_at ? 'Read' : 'Sent' }}</p>
                @if ($message->edited_at)
                    <p class="muted">Edited · {{ $message->edited_at }}</p>
                @endif
                @if ($message->recipient_id === auth()->id() && $recipients->contains('id', $message->sender_id))
                    <details style="margin-top:16px">
                        <summary class="button button-outline button-small">Reply to {{ $message->sender }}</summary>
                        <form method="post" action="{{ route('workspace.messages.send') }}" style="margin-top:15px">
                            @csrf
                            <input type="hidden" name="recipient_id" value="{{ $message->sender_id }}">
                            <input type="hidden" name="reply_to_id" value="{{ $message->id }}">
                            <label class="form-label">Your reply to {{ $message->sender }}
                                <textarea name="body" required maxlength="5000"></textarea>
                            </label>
                            <button class="button button-small">Send reply</button>
                        </form>
                    </details>
                @endif
                @if (auth()->user()->isAdmin() || $message->sender_id === auth()->id())
                    <div class="message-actions">
                        @if ($message->sender_id === auth()->id())
                            <details>
                                <summary>Edit message</summary>
                                <form method="post" action="{{ route('workspace.messages.edit', $message->id) }}">@csrf
                                    @method('PUT')
                                    <label class="form-label">Message
                                        <textarea name="body" required maxlength="5000">{{ $message->body }}</textarea>
                                    </label><button class="button button-small">Save message</button>
                                </form>
                            </details>
                        @endif
                        @if (auth()->user()->isAdmin())
                            <form method="post" action="{{ route('workspace.messages.delete', $message->id) }}"
                                onsubmit="return confirm('Remove this message from conversations? Its record will be retained for recovery.')">
                                @csrf @method('DELETE')<button class="button button-danger button-small">Delete
                                    message</button>
                            </form>
                        @endif
                    </div>
                @endif
        </article>@empty<p class="empty">No messages yet.</p>
        @endforelse{{ $messages->links() }}
    </section>
@endsection
