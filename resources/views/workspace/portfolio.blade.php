@extends('layouts.app')
@section('content')
    <section class="page">
        <p class="section-eyebrow">CREATED BY OUR COMMUNITY</p>
        <h1>Project showcase</h1>
        <p class="muted">Projects and learning stories selected by our team.</p>
        <div class="card-grid">
            @forelse($posts as $post)
                <article class="card">
                    @if ($post->cover_image)
                        <img src="{{ $post->cover_image }}" alt="{{ $post->title }}" loading="lazy"
                            style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:12px">
                    @endif
                    <h3>
                        {{ $post->title }}</h3>
                    <p>{{ $post->excerpt }}</p><a class="button button-outline"
                        href="{{ route('blog.show', $post) }}">Explore project</a>
            </article>@empty<p class="empty">The team will publish learner projects here.</p>
            @endforelse
        </div>{{ $posts->links() }}
    </section>
@endsection
