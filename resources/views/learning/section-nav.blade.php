<nav class="learning-sections" aria-label="Learning sections">
    @foreach (\App\Models\Lesson::SECTION_LABELS as $key => $label)
        <a href="{{ route('learning.section', [$course, $key]) }}" class="{{ $activeSection === $key ? 'active' : '' }}"
            @if ($activeSection === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
