@extends('layouts.app')
@section('content')
    <section class="page">
        <div class="section-heading">
            <p class="section-eyebrow">FUTUREGENIUS JOURNAL</p>
            <h1>For families who love to learn</h1>
            <p>Practical ideas, student stories and fresh ways to bring curiosity home.</p>
        </div>
        <div class="card-grid">
            @foreach ($posts as $post)
                <article class="card blog-card">
                    <div class="blog-cover"></div><span class="badge">{{ $post->category }}</span>
                    <h3 style="margin-top:12px">{{ $post->title }}</h3>
                    <p class="muted">{{ $post->excerpt }}</p><a style="color:var(--violet);font-weight:700;margin-top:auto"
                        href="{{ route('blog.show', $post) }}">Read article →</a>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $posts->links() }}</div>
    </section>
@endsection
