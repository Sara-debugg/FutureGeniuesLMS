<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>FutureGenius Certificate</title>
    <style>
        body {
            font-family: Georgia, serif;
            text-align: center;
            background: #f4f0fa;
            padding: 40px;
            color: #24213f
        }

        .certificate {
            max-width: 900px;
            margin: auto;
            padding: 70px 35px;
            background: white;
            border: 12px double #b69c61
        }

        h1 {
            font-size: 44px
        }

        h2 {
            font-size: 36px;
            color: #5e44a6
        }

        @media print {
            body {
                padding: 0;
                background: white
            }

            button {
                display: none
            }
        }
    </style>
</head>

<body>
    <main class="certificate">
        <p>FUTUREGENIUS · STEM & AI LEARNING</p>
        <h1>Certificate of Completion</h1>
        <p>This certificate is proudly presented to</p>
        <h2>{{ $enrollment->user->name }}</h2>
        <p>for completing</p>
        <h2>{{ $enrollment->course->title }}</h2>
        <p>{{ $enrollment->completed_at->format('d F Y') }}</p>
        <p>Certificate reference: FG-{{ str_pad($enrollment->id, 8, '0', STR_PAD_LEFT) }}</p>
    </main>
    <p><button onclick="window.print()">Print / save PDF</button></p>
</body>

</html>
