@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">ADMIN CONTENT</p>
        <h1>Blog publisher</h1>
        <div class="two-col" style="align-items:start;margin-top:28px">
            <form class="card" method="post" action="{{ route('admin.posts.store') }}">@csrf<h2>Write an article</h2><label
                    class="form-label">Title</label><input class="form-control" name="title" required><label
                    class="form-label">Category</label><input class="form-control" name="category" value="Learning"
                    required><label class="form-label">Short excerpt</label>
                <textarea name="excerpt" required></textarea><label class="form-label">Article body</label>
                <label class="form-label">Cover image URL (optional, HTTPS)</label><input class="form-control"
                    type="url" name="cover_image">
                <p class="muted">Use category “Showcase” for project stories. Obtain parent permission before publishing
                    learner photos or names.</p>
                <textarea name="body" required style="min-height:240px"></textarea><label style="display:flex;gap:8px;align-items:center;margin:12px 0"><input
                        type="checkbox" name="is_published" value="1"> Publish immediately</label><button
                    class="button">Save article</button>
            </form>
            <div>
                <h2>All articles</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($posts as $post)
                                <tr>
                                    <td><b>{{ $post->title }}</b><br><small class="muted">{{ $post->category }}</small>
                                    </td>
                                    <td><span
                                            class="status {{ $post->is_published ? '' : 'draft' }}">{{ $post->is_published ? 'Live' : 'Draft' }}</span>
                                    </td>
                                    <td>
                                        <form style="display:inline" method="post"
                                            action="{{ route('admin.posts.toggle', $post) }}">@csrf @method('PATCH')<button
                                                class="text-button">{{ $post->is_published ? 'Unpublish' : 'Publish' }}</button>
                                        </form>
                                        <form style="display:inline" method="post"
                                            action="{{ route('admin.posts.delete', $post) }}"
                                            onsubmit="return confirm('Delete article?')">@csrf @method('DELETE')<button
                                                class="text-button" style="color:#d13652">Delete</button></form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
