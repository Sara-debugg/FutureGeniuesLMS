@extends('layouts.app')
@section('content')
    <section class="page">
        <article class="blog-post">
            <p class="crumb"><a href="{{ route('blog') }}">Journal</a> / {{ $post->category }}</p><span
                class="badge">{{ $post->category }}</span>
            <h1 style="font-size:clamp(2.2rem,4vw,3.8rem);margin-top:14px">{{ $post->title }}</h1>
            <p class="muted">Published {{ $post->published_at?->format('M d, Y') }}</p>
            <hr style="border:0;border-top:1px solid var(--line);margin:28px 0">
            <p style="font-size:1.15rem;color:#45536c">{{ $post->excerpt }}</p>
            <div style="white-space:pre-line">{{ $post->body }}</div>
            <p style="margin-top:35px"><a class="button button-outline" href="{{ route('blog') }}">← All articles</a></p>
        </article>
    </section>
@endsection
