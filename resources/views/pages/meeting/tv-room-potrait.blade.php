<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $roommeet->room_name ?? $roommeet->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; height: 100vh; overflow: hidden; color: #f6f9ff; font-family: Inter, sans-serif; background: radial-gradient(ellipse at 0 0, #104b8d 0, transparent 25%), radial-gradient(ellipse at 100% 100%, #073c80 0, transparent 24%), #001333; }
        .wrapper { height: 100vh; padding: 7vh 2.3vw 5vh; display: flex; flex-direction: column; gap: 4vh; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 3vw; padding: 0 1vw; }
        .room { min-width: 0; }
        h1 { margin: 0; font-size: clamp(26px, 5.2vw, 72px); line-height: 1.08; letter-spacing: -.04em; font-weight: 900; overflow-wrap: anywhere; }
        .subtitle { margin: .6vh 0 0; color: #bdd5f3; font-size: clamp(14px, 2.7vw, 34px); }
        .datetime { flex-shrink: 0; text-align: right; border-left: 1px solid #8bb3db; padding-left: 3vw; }
        .date { font-size: clamp(12px, 2.3vw, 30px); font-weight: 700; }
        .clock { color: #12baf3; font-size: clamp(38px, 8vw, 100px); font-weight: 900; line-height: 1; margin-top: .5vh; }
        .panel { flex: 1; min-height: 0; display: flex; flex-direction: column; position: relative; overflow: hidden; border: 2px solid #31b9ff; border-radius: clamp(22px, 4vw, 42px); padding: 4vh 4.8vw; background: radial-gradient(ellipse at 100% 0, #093b7d 0, transparent 25%), rgba(0, 20, 53, .9); box-shadow: inset 0 0 25px #0077d5, 0 0 24px rgba(0, 145, 255, .5); }
        .heading { display: flex; align-items: center; gap: 3vw; margin: 0 0 4vh; font-size: clamp(25px, 4.8vw, 62px); font-weight: 800; letter-spacing: -.03em; }
        .heading svg { width: clamp(30px, 5.5vw, 64px); flex: none; }
        .timeline-space { flex: 1; min-height: 0; overflow: hidden; }
        .timeline { transform-origin: top left; position: relative; display: flex; flex-direction: column; gap: 3.2vh; }
        .timeline::before { content: ''; position: absolute; top: 1.5em; bottom: 1.5em; left: calc(14vw - 1px); width: 3px; background: linear-gradient(#c5e2ff, #a5c9ec 85%, transparent); }
        .entry { display: grid; grid-template-columns: 11vw 1fr; gap: 5.5vw; align-items: start; position: relative; }
        .entry::before { content: ''; position: absolute; left: calc(14vw - 1.25vw); top: 1.1em; width: 2.5vw; height: 2.5vw; min-width: 12px; min-height: 12px; border-radius: 50%; background: #c5e2ff; }
        .entry.current::before { background: #ffe3e8; box-shadow: 0 0 18px #ff6982; }
        .time { padding-top: .5em; text-align: right; font-size: clamp(16px, 3.3vw, 40px); font-weight: 600; }
        .card { position: relative; min-width: 0; padding: 2.2vh 3vw; border: 1px solid #4b7cb4; border-radius: clamp(16px, 2.8vw, 30px); background: linear-gradient(125deg, #1a365c, #0d274d); }
        .current .card { border: 2px solid #ff9aa9; background: linear-gradient(150deg, #0756ad, #002458 65%); box-shadow: inset 0 0 18px #1688e9, 0 0 25px rgba(255, 80, 115, .5); padding: 3vh 3vw; }
        .card-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1vw; }
        .card-header h2 { min-width: 0; flex: 1; }
        .card h2 { margin: 0 0 .7vh; font-size: clamp(19px, 3.8vw, 50px); line-height: 1.14; font-weight: 800; overflow-wrap: anywhere; }
        .card p { margin: .3vh 0 0; color: #c5defa; font-size: clamp(15px, 3vw, 37px); }
        .current .card h2 { font-size: clamp(23px, 4.6vw, 60px); }
        .current .card p { font-size: clamp(18px, 3.5vw, 43px); }
        .badge { display: inline-flex; align-items: center; gap: .6em; margin-top: 1.4vh; padding: .4em .8em; border: 1px solid #ff8799; border-radius: 999px; color: #ff9aa9; background: #5c203d99; font-size: clamp(12px, 2vw, 24px); font-weight: 800; }
        .card-header .badge { flex: none; margin-top: 0; white-space: nowrap; }
        .badge.completed::before { content: none; }
        .badge.completed { color: #68e4bc; border-color: #68e4bc; background: #164e4a99; }
        .badge::before { content: ''; width: .6em; height: .6em; border-radius: 50%; background: currentColor; }
        .empty { color: #c5defa; font-size: clamp(18px, 3vw, 36px); padding: 3vh 0; }
        @media (max-width: 480px) { .wrapper { padding-top: 4vh; } .topbar { align-items: flex-start; } .datetime { padding-left: 2vw; } .panel { padding: 3vh 3vw; } .entry { grid-template-columns: 13vw 1fr; gap: 5vw; } .timeline::before { left: 15.5vw; } .entry::before { left: calc(15.5vw - 6px); } }
    </style>
</head>
<body>
<div class="wrapper">
    <header class="topbar">
        <div class="room">
            <h1>{{ $roommeet->room_name ?? $roommeet->name }}</h1>
            <p class="subtitle">Meeting Room Schedule Display</p>
        </div>
        <div class="datetime"><div class="date" id="dateNow"></div><div class="clock" id="clockNow"></div></div>
    </header>
    <main class="panel">
        <h2 class="heading"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>Today’s Timeline</h2>
        @if ($meetings->isEmpty())
            <p class="empty">No meetings scheduled today.</p>
        @else
            <div class="timeline-space">
            <div class="timeline">
                @foreach ($meetings as $item)
                    @php
                        $startAt = \Carbon\Carbon::parse($item->start_meeting_time);
                        $endAt = \Carbon\Carbon::parse($item->end_meeting_time);
                        $isCurrent = $startAt->lte(now()) && $endAt->gte(now());
                        $isPast = $endAt->lt(now());
                        $start = $startAt->format('H:i');
                        $end = $endAt->format('H:i');
                    @endphp
                    <article class="entry {{ $isCurrent ? 'current' : '' }}">
                        <div class="time">{{ $start }}</div>
                        <div class="card">
                            <div class="card-header">
                                <h2>{{ $item->meeting_title }}</h2>
                                @if ($isCurrent)<span class="badge">IN USE</span>@elseif ($isPast)<span class="badge completed" aria-label="Completed">&#10003;</span>@endif
                            </div>
                            <p>{{ $start }} – {{ $end }} &nbsp;|&nbsp; PIC: {{ $item->user_peminta }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            </div>
        @endif
    </main>
</div>
<script>
    function updateClock() {
        const now = new Date();
        document.getElementById('clockNow').textContent = now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        document.getElementById('dateNow').textContent = now.toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
    }
    function fitTimeline() {
        const space = document.querySelector('.timeline-space');
        const timeline = document.querySelector('.timeline');
        if (!space || !timeline || !space.clientHeight) return;

        function fits(scale) {
            timeline.style.width = (100 / scale) + '%';
            timeline.style.transform = 'scale(' + scale + ')';
            return timeline.offsetHeight * scale <= space.clientHeight;
        }

        if (fits(1)) return;
        let low = 0.01;
        let high = 1;
        for (let i = 0; i < 20; i++) {
            const middle = (low + high) / 2;
            if (fits(middle)) low = middle;
            else high = middle;
        }
        fits(low);
    }
    window.addEventListener('resize', fitTimeline);
    window.addEventListener('load', fitTimeline);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitTimeline);
    fitTimeline();
    updateClock();
    setInterval(updateClock, 1000);
    setInterval(function () { location.reload(); }, 60000);
</script>
</body>
</html>
