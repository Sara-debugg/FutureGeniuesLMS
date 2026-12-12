@extends('layouts.app')
@section('content')
    <section class="page">
        <div class="section-heading">
            <p class="section-eyebrow">LET'S TALK</p>
            <h1>Questions? We are here.</h1>
            <p>Ask us about courses, partnerships or the right learning path for your child.</p>
        </div>
        <div class="contact-grid" style="margin-top:30px">
            <aside class="contact-info">
                <h2>Start a conversation</h2>
                <p>Our friendly team will help you find the best next step.</p>
                <p><b>✉</b> hello@futuregenius.pk</p>
                <p><b>◉</b> Pakistan · Online & in-person</p>
                <p><b>◷</b> Monday to Saturday, 10am–6pm</p>
            </aside>
            <form class="card" style="padding:30px" method="post" action="{{ route('contact.send') }}">@csrf<div
                    class="form-grid">
                    <div><label class="form-label">Your name</label><input class="form-control" name="name"
                            value="{{ old('name') }}" required></div>
                    <div><label class="form-label">Email</label><input class="form-control" type="email" name="email"
                            value="{{ old('email') }}" required></div>
                </div><label class="form-label">Phone <small class="muted">(optional)</small></label><input
                    class="form-control" name="phone" value="{{ old('phone') }}"><label class="form-label">How can we
                    help?</label><input class="form-control" name="subject" value="{{ old('subject') }}" required
                    placeholder="Course enquiry"><label class="form-label">Message</label>
                <textarea name="message" required>{{ old('message') }}</textarea><button class="button">Send message</button>
            </form>
        </div>
    </section>
@endsection
