<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate — {{ $enrollment->certificate_no }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: DejaVu Sans, sans-serif; margin: 0; color: #25304b; }
        .frame { border: 6px solid #25304b; margin: 28px; padding: 60px 70px; position: relative; }
        .accent { position: absolute; top: 0; left: 0; width: 14px; height: 100%; background: #fcc9ce; }
        .brand { font-size: 13px; letter-spacing: 4px; text-transform: uppercase; color: #9ca5c4; }
        .brand strong { color: #25304b; }
        h1 { font-size: 42px; margin: 26px 0 8px; letter-spacing: -1px; }
        .subtitle { font-size: 14px; color: #53607b; margin-bottom: 34px; }
        .presented { font-size: 12px; text-transform: uppercase; letter-spacing: 2px; color: #9ca5c4; }
        .name { font-size: 34px; font-weight: bold; margin: 8px 0 18px; }
        .course { font-size: 20px; margin: 0 0 6px; }
        .details { font-size: 12px; color: #53607b; margin-top: 30px; }
        .details td { padding-right: 40px; }
        .certno { margin-top: 40px; font-size: 11px; color: #9ca5c4; letter-spacing: 2px; }
        .sign { margin-top: 60px; width: 220px; border-top: 2px solid #25304b; padding-top: 8px; font-size: 12px; color: #53607b; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="accent"></div>
        <div class="brand"><strong>Arkan Academy</strong> · Talent Pipeline</div>

        <h1>Certificate of Completion</h1>
        <p class="subtitle">Issued by the {{ config('app.name') }} learning &amp; placement platform</p>

        <div class="presented">Presented to</div>
        <div class="name">{{ $enrollment->candidate->first_name }} {{ $enrollment->candidate->last_name }}</div>

        <p class="course">for successfully completing <strong>{{ $enrollment->course->title }}</strong></p>
        <p class="subtitle" style="margin-bottom:0">{{ \App\Support\EnumLabel::of($enrollment->course->track) }} track · {{ $enrollment->course->lessons->count() }} lessons · {{ $enrollment->course->duration_weeks }} weeks</p>

        <table class="details" cellpadding="0" cellspacing="0">
            <tr>
                <td><strong>Date issued</strong><br>{{ $enrollment->certified_at?->translatedFormat('F j, Y') }}</td>
                <td><strong>Certificate no.</strong><br>{{ $enrollment->certificate_no }}</td>
                @if ($enrollment->course->instructor_name)
                    <td><strong>Instructor</strong><br>{{ $enrollment->course->instructor_name }}</td>
                @endif
                @if ($enrollment->final_grade)
                    <td><strong>Final grade</strong><br>{{ $enrollment->final_grade }}%</td>
                @endif
            </tr>
        </table>

        <div class="sign">Academic Director — Arkan Academy</div>
        <div class="certno">VERIFY: {{ $enrollment->certificate_no }} · This graduate is placement-ready in our real estate talent pool.</div>
    </div>
</body>
</html>
