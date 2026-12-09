<!DOCTYPE html>
{{-- My APP sign-in: the form on top, two colleagues walking in at the bottom. Time of day (the phone's clock) sets the sky and the greeting.
     Forgot / reset pages keep using pages.my-page.auth-layout. --}}
@php($quick = $errors->any() || session('error') || session('status'))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-t="morning">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'My APP')</title>
    <link rel="manifest" href="{{ route('my-page.manifest') }}">
    <meta name="theme-color" content="#ffe3b8">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="My APP">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa/myapp-180.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/pwa/myapp-192.png') }}">

    <style>
/* ---------- phone ---------- */
.scene{position:fixed;inset:0;overflow:hidden;transition:background 1s;z-index:0}

/* time of day palette */
html{--sky1:#6ec1f7;--sky2:#cdeeff;--card:#ffffff30;--cardline:#ffffff99;--fg:#0f172a;--muted:#475569;--field:#ffffff4d;--line:#ffffff99;--accent:#f43f5e;--accent2:#fb7185;--bubble:#fff;--bubblefg:#0f172a;--ground:#c9d3e3;--bld:#9fb4d3;--win:#e8f3ff}
html[data-t=evening],html[data-t=night]{--atext:#ffc2d1;--fieldfocus:#ffffff2e}
html[data-t=afternoon]{--sky1:#7cc8ff;--sky2:#d8f1ff;--bld:#8aa6cc}
html[data-t=evening]{--sky1:#7a6fd0;--sky2:#ffb48a;--card:#231a6a73;--cardline:#ffffff40;--fg:#ffffff;--muted:#e4e1ff;--field:#ffffff1a;--line:#ffffff40;--bubble:#241f55;--bubblefg:#fff;--ground:#3a3377;--bld:#4a3f94;--win:#ffc27a}
html[data-t=night]{--sky1:#070d2e;--sky2:#26276b;--card:#10164f80;--cardline:#ffffff36;--fg:#ffffff;--muted:#dcdcff;--field:#ffffff17;--line:#ffffff38;--bubble:#1b1e52;--bubblefg:#fff;--ground:#1b1f5c;--bld:#1d2260;--win:#ffd76a}
.scene{background:linear-gradient(180deg,var(--sky1),var(--sky2))}


/* ---------- content ---------- */

.head{display:flex;align-items:center;justify-content:center;gap:14px;margin:4px 0 20px}
.brand{text-align:center;font-size:30px;font-weight:800;letter-spacing:-.02em;line-height:1;margin:0}
.brand b{color:var(--atext,var(--accent));font-weight:800}
.brand::after{content:"";display:block;width:34px;height:4px;margin:10px auto 0;border-radius:4px;background:var(--accent);opacity:.9}

/* card: clean frosted sheet, boxed floating-label fields, one solid button */
.card{position:relative;width:100%;max-width:26rem;margin:0 auto;padding:22px 18px 18px;border-radius:30px;background:var(--card);border:1px solid var(--cardline);backdrop-filter:blur(26px) saturate(1.7);-webkit-backdrop-filter:blur(26px) saturate(1.7);box-shadow:inset 0 1px 0 #ffffffcc,inset 0 -1px 0 #ffffff33,0 24px 50px -24px #0f172a59;animation:up .7s .15s both cubic-bezier(.2,.9,.3,1)}
.fl{position:relative;margin-bottom:12px;border-radius:18px;background:var(--field);border:1.5px solid var(--line);box-shadow:inset 0 1px 2px #0f172a0f;transition:border-color .2s,box-shadow .2s,background .2s}
.fl:focus-within{border-color:var(--accent);background:var(--fieldfocus,#ffffff8c);box-shadow:none}
.fl svg.ic{position:absolute;left:14px;top:50%;width:34px;height:34px;padding:7px;margin-top:-17px;border-radius:11px;background:color-mix(in srgb,var(--accent) 10%,transparent);color:var(--muted);pointer-events:none;transition:color .2s,background .2s}
.fl:focus-within svg.ic{color:#fff;background:var(--accent)}
.fl input{width:100%;height:62px;padding:22px 46px 4px 58px;border:0;background:transparent;color:var(--fg);font:inherit;font-size:16px;font-weight:600;outline:none}
.fl label{position:absolute;left:58px;top:50%;margin-top:-10px;font-size:15px;font-weight:500;color:var(--muted);pointer-events:none;transition:all .18s cubic-bezier(.2,.9,.3,1)}
.fl input:focus+label,.fl input:not(:placeholder-shown)+label{top:9px;margin-top:0;font-size:11px;font-weight:700;color:var(--atext,var(--accent))}
.eye{all:unset;cursor:pointer;position:absolute;right:8px;top:50%;width:36px;height:36px;margin-top:-18px;display:grid;place-items:center;border-radius:10px;color:var(--muted)}
.eye svg{width:20px;height:20px}
.eye .off{display:none}.eye.on .off{display:block}.eye.on .open{display:none}
.row{display:flex;justify-content:space-between;align-items:center;margin:16px 2px 18px;font-size:13.5px}
.row .keep{display:flex;gap:10px;align-items:center;font-weight:600;cursor:pointer}
.sw{appearance:none;position:relative;flex:none;width:38px;height:22px;border-radius:99px;background:var(--line);transition:background .2s;cursor:pointer}
.sw::after{content:'';position:absolute;left:3px;top:3px;width:16px;height:16px;border-radius:50%;background:#fff;box-shadow:0 1px 3px #0f172a44;transition:transform .2s cubic-bezier(.3,1.5,.5,1)}
.sw:checked{background:var(--accent)}.sw:checked::after{transform:translateX(16px)}
.row a{color:var(--atext,var(--accent));font-weight:700;text-decoration:none}
.row a:hover{text-decoration:underline}
.go{all:unset;box-sizing:border-box;cursor:pointer;width:100%;height:58px;border-radius:20px;background:linear-gradient(180deg,color-mix(in srgb,var(--accent) 82%,#fff),var(--accent));color:#fff;font-size:17px;font-weight:800;letter-spacing:.01em;display:flex;align-items:center;justify-content:center;gap:10px;box-shadow:inset 0 1px 0 #ffffff66,0 14px 24px -12px var(--accent);transition:transform .15s,box-shadow .2s,filter .2s}
.go:hover{box-shadow:inset 0 1px 0 #ffffff66,0 18px 28px -12px var(--accent)}
.go:hover{filter:brightness(1.06)}
.go:active{transform:scale(.98)}
.go i{display:grid;place-items:center;transition:transform .25s}
.go:hover i{transform:translateX(4px)}
.go svg{width:20px;height:20px}
.go.busy i svg{display:none}
.go.busy{pointer-events:none;opacity:.9}
.go.busy i::before{content:'';width:18px;height:18px;border-radius:50%;border:3px solid #ffffff66;border-top-color:#fff;animation:spin .7s linear infinite}

/* ---------- the stage at the bottom: two colleagues walk in, say hello ---------- */
.stage{position:relative;z-index:1;flex:none;height:clamp(210px,34vh,300px);overflow:hidden}
.foot{position:absolute;left:0;right:0;bottom:12px;text-align:center;font-size:11px;color:var(--muted);z-index:4}

.walker{--ww:clamp(92px,8vw,130px);position:absolute;bottom:38px;width:var(--ww);z-index:3}
.walker.w{left:calc(50% - var(--ww) - 4px)}.walker.m{left:calc(50% + 4px)}
.walker.fromL{--x:calc(-50vw - 140px)}.walker.fromR{--x:calc(50vw + 140px)}
.walker.walking{animation:enter 4.6s steps(46) both}
.walker svg{display:block;width:100%;height:auto;overflow:visible;shape-rendering:crispEdges}
.walker .bub{position:absolute;bottom:calc(100% - 6px);padding:6px 10px;border-radius:16px 16px 16px 5px;background:var(--bubble);color:var(--bubblefg);box-shadow:0 8px 18px -12px #0f172a88;white-space:nowrap;opacity:0;transform:scale(.3);transform-origin:0 100%}
.walker.w .bub{left:-34px}
.walker.m .bub{right:-30px;left:auto;border-radius:16px 16px 5px 16px;transform-origin:100% 100%}
.walker .bub b{display:block;font-size:13px;line-height:1.2}
.walker .bub span{display:block;margin-top:2px;font-size:10px;opacity:.7;white-space:normal;width:118px}
.walker.hello .bub{animation:pop .5s both cubic-bezier(.3,1.6,.5,1)}
.walker.m.hello .bub{animation-delay:.5s}

/* pixel sprite (letter grids -> rectangles, see the script) */
.walker .c-B{fill:var(--shirt,var(--accent))}.walker .c-T{fill:var(--tie)}.walker .c-H{fill:var(--hair)}.walker .c-S{fill:var(--skin)}.walker .c-s{fill:var(--skin2)}
.walker .c-W{fill:#fff}.walker .c-P{fill:var(--bottom)}.walker .c-K{fill:#0b1020}.walker .c-E{fill:#14213d}.walker .c-C{fill:#f58a9a}.walker .c-M{fill:#9a3b2b}
.walker .c-L{fill:#facc15}.walker .c-e{fill:#94a3b8}.walker .c-N{fill:#6366f1}.walker .c-Q{fill:#e0e7ff}.walker .c-h{fill:var(--skin2)}.walker .c-o{fill:#1b1f3b}.walker .c-X{fill:#1b1f3b}
.walker .c-G{fill:var(--bag)}.walker .c-g{fill:var(--bag2)}
.walker .shadow{fill:#0f172a;opacity:.2}
.walker .bob{animation:bob 1.2s steps(1) infinite}
.walker.walking .bob{animation:bob .5s steps(1) infinite}
.walker.walking .legL{animation:stepL .5s steps(1) infinite}
.walker.walking .legR{animation:stepR .5s steps(1) infinite}
.walker .wA{animation:fA .9s steps(1) infinite}.walker .wB{animation:fB .9s steps(1) infinite}
.walker.walking .wA,.walker.walking .wB,.walker.shy .wA,.walker.shy .wB{display:none}
.walker .blinkable{animation:eyes 4.4s steps(1) infinite}
.walker .look{transition:transform .1s steps(2)}
.walker .cover{opacity:0;transform:translateY(8px);transition:transform .3s steps(4),opacity 0s .3s}
.walker.shy .cover{opacity:1;transform:none;transition:transform .3s steps(4),opacity 0s}
.walker .cap,.walker .shades,.walker .zz{display:none}
html[data-t=night] .walker .cap,html[data-t=night] .walker .zz{display:block}
html[data-t=afternoon] .walker .shades{display:block}
.walker.shy .shades{display:none}
.walker .zz rect{fill:#c7d2fe;animation:zz 2.4s steps(4) infinite}.walker .zz rect:nth-child(n+4){animation-delay:1.1s}

/* ---------- keyframes ---------- */
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes tw{50%{opacity:.2;transform:scale(.6)}}
@keyframes drift{from{transform:translateX(-160px)}to{transform:translateX(calc(100vw + 160px))}}
@keyframes lane{to{background-position:-46px 0}}
@keyframes pop{from{opacity:0;transform:scale(.3)}to{opacity:1;transform:none}}
@keyframes up{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:none}}
@keyframes enter{from{transform:translateX(var(--x))}to{transform:none}}
@keyframes bob{50%{transform:translateY(-1px)}}
@keyframes stepL{0%{transform:translateY(-1px)}50%{transform:none}}
@keyframes stepR{50%{transform:translateY(-1px)}}
@keyframes fA{0%{opacity:1}50%{opacity:0}}
@keyframes fB{0%{opacity:0}50%{opacity:1}}
@keyframes eyes{0%,94%{opacity:1}95%,97%{opacity:0}98%,100%{opacity:1}}
@keyframes zz{0%{transform:translate(0,0);opacity:0}30%{opacity:1}100%{transform:translate(1px,-3px);opacity:0}}
@keyframes shine{0%,60%{left:-80px}100%{left:120%}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.walker .bub{opacity:1;transform:none}}

/* ---------- page shell + messages ---------- */
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html,body{margin:0;min-height:100%}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--sky1);color:var(--fg);overflow-x:hidden}
.ui{position:relative;z-index:1;min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;color:var(--fg);padding-top:env(safe-area-inset-top)}
.main{flex:1;display:flex;flex-direction:column;justify-content:center;padding:1.5rem 1rem}
.card{animation:up .7s .1s both cubic-bezier(.2,.9,.3,1)}
.kb .stage{display:none}
.err,.ok{margin:0 0 14px;padding:10px 12px;border-radius:14px;font-size:13px;line-height:1.4}
.err{color:#b91c1c;background:#fee2e2cc;border:1px solid #fca5a5;animation:shake .4s}
.ok{color:#047857;background:#d1fae5cc;border:1px solid #6ee7b7}
html[data-t=evening] .err,html[data-t=night] .err{color:#ffd1d1;background:#7f1d1d73;border-color:#f8717180}
html[data-t=evening] .ok,html[data-t=night] .ok{color:#b7f5dc;background:#064e3b73;border-color:#34d39980}
@keyframes shake{20%,60%{transform:translateX(-5px)}40%,80%{transform:translateX(5px)}}
.go[disabled]{opacity:.7}
.fl input:-webkit-autofill+label{top:9px;margin-top:0;font-size:11px;font-weight:700}
.fl input:-webkit-autofill{-webkit-text-fill-color:var(--fg);transition:background-color 9999s}
@media (max-height:640px){.stage{height:180px}.walker{--ww:74px}}

    /* ---------- pixel world: flat sky bands, pixel clouds / sun / hills / towers, brick ground ---------- */
:root{--px:4px;--gh:64px;--sf:none;--cf:none}
@media (min-width:900px){:root{--px:5px;--gh:80px}}
html[data-t=evening]{--sf:brightness(.8) saturate(1.1) sepia(.18);--cf:brightness(.9) sepia(.35) saturate(1.4)}
html[data-t=night]{--sf:brightness(.42) saturate(1.25) hue-rotate(12deg);--cf:brightness(.5) saturate(.8) opacity(.7)}
.scene{background:linear-gradient(180deg,var(--sky1),var(--sky2))}
.scene svg{display:block;shape-rendering:crispEdges}
.stars{position:absolute;inset:0;opacity:0;transition:opacity 1.2s}
html[data-t=night] .stars,html[data-t=evening] .stars{opacity:1}
html[data-t=evening] .stars{opacity:.45}
.stars i{position:absolute;width:4px;height:4px;background:#fff;animation:tw 2.8s steps(2) infinite}
.psun{position:absolute;left:7vw;top:5vh;transition:all 1.2s}
.psun .rayA{animation:rayA 1.4s steps(1) infinite}.psun .rayB{animation:rayB 1.4s steps(1) infinite}
html[data-t=afternoon] .psun{left:auto;right:6vw;top:5vh}
html[data-t=evening] .psun{left:auto;right:-14px;top:58vh;filter:hue-rotate(-22deg) saturate(1.3)}
html[data-t=night] .psun{opacity:0;top:90vh}
.pmoon{position:absolute;right:6vw;top:5vh;opacity:0;transform:translateY(60px);transition:all 1.2s}
html[data-t=night] .pmoon{opacity:1;transform:none}
.pcloud{position:absolute;left:0;filter:var(--cf);animation:pdrift linear infinite}
.scenery{position:absolute;left:0;right:0;bottom:var(--gh);height:0;filter:var(--sf)}
.scenery>*{position:absolute;bottom:0}
.ground{position:absolute;left:0;right:0;bottom:0;height:var(--gh);background-image:var(--gimg);background-size:calc(16 * var(--px)) calc(16 * var(--px));background-repeat:repeat-x;image-rendering:pixelated;filter:var(--sf)}
.p-G{fill:#5fbf63}.p-g{fill:#3f9e4f}.p-O{fill:#2c7a3e}
.p-W{fill:#fff}.p-w{fill:#cfe0f5}
.p-T{fill:#8fa6c9}.p-t{fill:#7089b3}.p-U{fill:#5d7399}.p-Y{fill:var(--win)}.p-y{fill:#6f86ab}
.p-S{fill:#ffd34d}.p-s{fill:#f2a31b}.p-R{fill:#ffd34d}
.p-M{fill:#fff3c4}.p-m{fill:#e4d38a}
.bk-K{fill:#f5a524}.bk-N{fill:#8a4b12}.bk-H{fill:#ffd88a}.bk-V{fill:#fff}
.cn-Y{fill:#ffd34d}.cn-O{fill:#e29a0e}.cn-L{fill:#fff3b0}
.foot{color:#ffffffd9;text-shadow:0 1px 0 #00000066;bottom:calc(var(--gh) * .14)}
.walker{bottom:calc(var(--gh) - 14px)}

/* item blocks above the colleagues (tall screens only): they bump and pop a coin when the two arrive */
.blocks{position:absolute;top:8px;left:50%;transform:translateX(-50%);display:none;gap:6px;z-index:2}
@media (min-height:99999px){.blocks{display:flex}.stage{height:clamp(300px,40vh,400px)}}
.blk{position:relative;width:36px;height:36px}
.blk>svg{display:block;width:36px;height:36px;shape-rendering:crispEdges}
.blk.hit{animation:bump .36s steps(4)}
.coin{position:absolute;left:50%;top:-6px;width:16px;height:24px;margin-left:-8px;opacity:0;pointer-events:none}
.coin.go{animation:coinpop 1s steps(10) forwards}
.coin svg{position:absolute;inset:0;width:16px;height:24px;shape-rendering:crispEdges}
.coin .c0{animation:cf0 .48s steps(1) infinite}.coin .c1{animation:cf1 .48s steps(1) infinite}.coin .c2{animation:cf2 .48s steps(1) infinite}
@keyframes bump{40%{transform:translateY(-8px)}}
@keyframes coinpop{0%{opacity:1;transform:translateY(0)}60%{opacity:1;transform:translateY(-36px)}100%{opacity:0;transform:translateY(-24px)}}
@keyframes cf0{0%{opacity:1}25%{opacity:0}}
@keyframes cf1{0%{opacity:0}25%{opacity:1}50%{opacity:0}75%{opacity:1}}
@keyframes cf2{0%{opacity:0}50%{opacity:1}75%{opacity:0}}
@keyframes rayA{0%{opacity:1}50%{opacity:0}}
@keyframes rayB{0%{opacity:0}50%{opacity:1}}
@keyframes pdrift{from{transform:translateX(-220px)}to{transform:translateX(calc(100vw + 220px))}}

/* centred, roomier card; the colleagues' stage floats over the bottom */
:root{--sh:clamp(215px,30vh,280px)}
.stage{position:absolute;left:0;right:0;bottom:0;height:var(--sh);overflow-x:clip;overflow-y:visible}
.main{position:relative;z-index:2;padding-bottom:calc(var(--sh) * 1.3 + 1rem)}
@media (max-height:960px){.stage{position:relative}.main{padding-bottom:1rem}}
@media (max-height:700px){.bub span{display:none}}
.main{padding:1.5rem 1rem 1rem}
.card{padding:34px 22px 28px}
.head{margin:2px 0 28px}
.fl{margin-bottom:16px}
.fl input{height:68px;padding-top:24px}
.row{margin:22px 2px 24px}
.go{height:62px}
.lead{margin:0 2px 20px;font-size:14px;line-height:1.55;color:var(--muted);text-align:center}
.lead strong{color:var(--fg)}
.title{margin:0 0 8px;text-align:center;font-size:21px;font-weight:800;letter-spacing:-.01em}
.back{display:block;margin:20px 0 0;text-align:center;font-size:13.5px;font-weight:700;color:var(--atext,var(--accent));text-decoration:none}
.back:hover{text-decoration:underline}
.meter{display:flex;gap:6px;margin:-6px 4px 6px}
.meter span{flex:1;height:5px;border-radius:9px;background:var(--line);transition:background .2s}
.meter[data-s="1"] span:nth-child(-n+1){background:#ef4444}
.meter[data-s="2"] span:nth-child(-n+2){background:#f59e0b}
.meter[data-s="3"] span:nth-child(-n+3){background:#84cc16}
.meter[data-s="4"] span{background:#22c55e}
.hint{margin:0 4px 16px;min-height:1em;font-size:12px;color:var(--muted)}
.hint.good{color:#16a34a}.hint.bad{color:#dc2626}
/* roomier on tall phones */
@media (min-height:760px){.main{padding-left:.75rem;padding-right:.75rem}.card{max-width:30rem;padding:40px 26px 34px}.brand{font-size:36px}.head{margin-bottom:34px}.fl{margin-bottom:18px}.fl input{height:76px;font-size:17px;padding-top:28px;padding-left:64px}.fl label{left:64px;font-size:16px}.fl svg.ic{width:38px;height:38px;margin-top:-19px;left:16px}.row{font-size:15px;margin:26px 2px 28px}.go{height:68px;font-size:19px;border-radius:22px}.walker{--ww:clamp(96px,21vw,124px)}.lead{font-size:15px}.title{font-size:24px}}
@media (max-height:700px){.main{padding-top:1rem}.card{padding:24px 18px 20px}.head{margin-bottom:18px}.fl input{height:62px}}

</style>
    <script>
        // set the part of the day before the first paint, so the sky never flashes the wrong colour
        (function () {
            var h = new Date().getHours();
            document.documentElement.dataset.t = h >= 5 && h < 11 ? 'morning' : h >= 11 && h < 17 ? 'afternoon' : h >= 17 && h < 21 ? 'evening' : 'night';
        })();
    </script>
</head>

<body data-quick="{{ $quick ? 1 : 0 }}">
    <div class="scene" aria-hidden="true">
        <div id="sky"></div><div class="stars" id="stars"></div><div class="scenery" id="scenery"></div><div class="ground"></div>
    </div>

    <div class="ui">
        <main class="main">
            @yield('card')
        </main>

        <div class="stage" id="stage" aria-hidden="true">
            
            <div class="foot">&copy; {{ now()->year }} Pakuwon System</div>
        </div>
    </div>

    <script>

const $ = s => document.querySelector(s);
const stage = $('#stage');

/* ---- time of day -> greeting ---- */
const GREET = {
  morning:   ['Good morning!',   'Fresh start — let’s clear your approvals.'],
  afternoon: ['Good afternoon!', 'Keep it rolling, you’re doing great.'],
  evening:   ['Good evening!',   'Wrapping up? I’ll keep it quick.'],
  night:     ['Hi, night owl!',  'Working late? Don’t forget to rest.']
};
const nowPart = () => { const h = new Date().getHours(); return h >= 5 && h < 11 ? 'morning' : h >= 11 && h < 17 ? 'afternoon' : h >= 17 && h < 21 ? 'evening' : 'night'; };
let part = nowPart();
const THEME = {morning: '#6ec1f7', afternoon: '#7cc8ff', evening: '#7a6fd0', night: '#070d2e'};
const applyPart = () => {
  document.documentElement.dataset.t = part;
  const m = document.querySelector('meta[name="theme-color"]'); if (m) m.content = THEME[part];
};
applyPart();
document.getElementById('stars').innerHTML = Array.from({length: 26}, () => `<i style="left:${Math.random()*100}%;top:${Math.random()*46}%;animation-delay:${(Math.random()*3).toFixed(1)}s"></i>`).join('');
/* ---- pixel scenery: sprites drawn from shapes / letter grids; the colours come from CSS classes (p-*, bk-*, cn-*) ---- */
const runs = (rows, pre = 'p') => { let o = ''; rows.forEach((r, y) => { for (let x = 0; x < r.length;) { const ch = r[x]; if (ch === '.') { x++; continue; } let e = x; while (r[e] === ch) e++; o += `<rect class="${pre}-${ch}" x="${x}" y="${y}" width="${e - x}" height="1"/>`; x = e; } }); return o; };
const spr = (rows, cls = '', scale = 'var(--px)', pre = 'p') => `<svg class="${cls}" viewBox="0 0 ${rows[0].length} ${rows.length}" style="width:calc(${rows[0].length} * ${scale});height:calc(${rows.length} * ${scale})">${runs(rows, pre)}</svg>`;
const grid = (w, h) => Array.from({length: h}, () => Array(w).fill('.'));
const disc = (g, cx, cy, r, ch) => { for (let y = 0; y < g.length; y++) for (let x = 0; x < g[0].length; x++) { const dx = x + .5 - cx, dy = y + .5 - cy; if (dx * dx + dy * dy <= r * r) g[y][x] = ch; } };
const edged = (g, from, to, dirs) => g.map((row, y) => row.map((c, x) => (c === from && dirs.some(([dx, dy]) => ((g[y + dy] || [])[x + dx] || '.') === '.')) ? to : c));
const rowsOf = g => g.map(r => r.join(''));

const cloudRows = (W, H, cs) => { const g = grid(W, H); cs.forEach(([cx, cy, r]) => disc(g, cx, cy, r, 'W')); for (let x = 0; x < W; x++) if (g[H - 1][x] === 'W') g[H - 1][x] = 'w'; return rowsOf(g); };
const CLOUD = {
  s: cloudRows(16, 7, [[4.5, 4.5, 3], [8, 3.5, 3.5], [12, 4.5, 3]]),
  m: cloudRows(24, 9, [[6, 6.5, 4], [11, 4.5, 4.5], [17, 5.5, 4.5], [20, 7, 3]]),
  l: cloudRows(32, 11, [[7, 8, 5], [14, 5.5, 5.5], [21, 6.5, 5.5], [27, 8.5, 4]])
};
const hillRows = (rx, H) => {
  const g = grid(rx * 2, H);
  for (let y = 0; y < H; y++) { const half = rx * Math.sqrt(Math.max(0, 1 - Math.pow((H - y - .5) / H, 2))); for (let x = 0; x < rx * 2; x++) if (Math.abs(x + .5 - rx) <= half) g[y][x] = 'G'; }
  const o = edged(g, 'G', 'O', [[0, -1], [-1, 0], [1, 0]]);
  const x1 = Math.round(rx * .7), y1 = Math.round(H * .38);
  [[x1, y1], [x1, y1 + 1], [rx * 2 - x1 - 1, y1], [rx * 2 - x1 - 1, y1 + 1]].forEach(([x, y]) => { if (o[y] && o[y][x] === 'G') o[y][x] = 'g'; });
  return rowsOf(o);
};
const bushRows = (W, H) => { const g = grid(W, H); [[W * .22, H - 2.2, 2.7], [W * .5, H - 3.2, 3.4], [W * .78, H - 2.2, 2.7]].forEach(([cx, cy, r]) => disc(g, cx, cy, r, 'G')); const o = edged(g, 'G', 'O', [[0, -1], [-1, 0], [1, 0]]); return rowsOf(o); };
const towerRows = (w, h, seed) => {
  const H = h + 3, g = grid(w, H);
  for (let y = 3; y < H; y++) for (let x = 0; x < w; x++) g[y][x] = x === w - 1 ? 't' : 'T';
  for (let x = 0; x < w; x++) g[3][x] = 'U';
  for (let y = 0; y < 3; y++) g[y][Math.floor(w / 2)] = 'U';
  for (let y = 6; y + 2 <= H - 1; y += 4) for (let x = 2; x + 2 <= w - 1; x += 4) { const c = ((x * 7 + y * 13 + seed * 5) % 3 === 0) ? 'y' : 'Y'; g[y][x] = g[y][x + 1] = g[y + 1][x] = g[y + 1][x + 1] = c; }
  return rowsOf(g);
};
const sunParts = () => {
  const body = grid(19, 19); disc(body, 9.5, 9.5, 5.2, 'S'); const b = rowsOf(edged(body, 'S', 's', [[0, 1], [1, 0], [-1, 0], [0, -1]]));
  const A = grid(19, 19), B = grid(19, 19), put = (g, x, y, w, h) => { for (let j = 0; j < h; j++) for (let i = 0; i < w; i++) g[y + j][x + i] = 'R'; };
  put(A, 9, 0, 2, 2); put(A, 9, 17, 2, 2); put(A, 0, 9, 2, 2); put(A, 17, 9, 2, 2);
  put(B, 2, 2, 2, 2); put(B, 15, 2, 2, 2); put(B, 2, 15, 2, 2); put(B, 15, 15, 2, 2);
  return `<svg viewBox="0 0 19 19" style="width:calc(19 * var(--px));height:calc(19 * var(--px))">${runs(b)}<g class="rayA">${runs(rowsOf(A))}</g><g class="rayB">${runs(rowsOf(B))}</g></svg>`;
};
const moonRows = () => { const g = grid(15, 15); disc(g, 7.5, 7.5, 6.6, 'M'); disc(g, 10.6, 6, 5.3, '.'); [[3, 8], [4, 11], [6, 4]].forEach(([x, y]) => { if (g[y][x] === 'M') g[y][x] = 'm'; }); return rowsOf(g); };
const BLOCK = ['NNNNNNNNNNNN', 'NHKKKKKKKKHN', 'NKKKKKKKKKKN', 'NKKKKKKKKKKN', 'NKKKKKKKKVKN', 'NKKKKKKKVKKN', 'NKKVKKKVKKKN', 'NKKKVKVKKKKN', 'NKKKKVKKKKKN', 'NKKKKKKKKKKN', 'NHKKKKKKKKHN', 'NNNNNNNNNNNN'];
const coinRows = rx => { const g = grid(8, 12); for (let y = 0; y < 12; y++) for (let x = 0; x < 8; x++) { const dx = (x + .5 - 4) / rx, dy = (y + .5 - 6) / 6; if (dx * dx + dy * dy <= 1) g[y][x] = 'Y'; } const o = edged(g, 'Y', 'O', [[1, 0], [-1, 0], [0, 1], [0, -1]]); if (rx > 3) for (let y = 3; y <= 7; y++) if (o[y][2] === 'Y') o[y][2] = 'L'; return rowsOf(o); };

/* brick ground tile, 16 x 16 pixels, painted with fixed colours because it is a CSS background */
const groundTile = () => {
  const P = {h: '#8fdc5f', g: '#6cc24a', d: '#3f9d3a', k: '#9a5428', b: '#c8743c', B: '#d98a4c', m: '#6e3b1f'};
  const rows = [];
  rows.push('h'.repeat(16)); rows.push('g'.repeat(16)); rows.push('dgdddgdddgdddgdd'); rows.push('k'.repeat(16));
  const brick = (mortarX, hi) => { let r = ''; for (let x = 0; x < 16; x++) r += mortarX.includes(x) ? 'm' : (hi ? 'B' : 'b'); return r; };
  [[[0, 8]], [[4, 12]], [[0, 8]]].forEach(([mx]) => { rows.push(brick(mx, true)); rows.push(brick(mx)); rows.push(brick(mx)); rows.push('m'.repeat(16)); });
  const rects = rows.map((r, y) => { let o = ''; for (let x = 0; x < 16;) { let e = x; while (r[e] === r[x]) e++; o += `<rect x='${x}' y='${y}' width='${e - x}' height='1' fill='${P[r[x]]}'/>`; x = e; } return o; }).join('');
  const svg = `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' shape-rendering='crispEdges'>${rects}</svg>`;
  return 'url("data:image/svg+xml,' + svg.replace(/</g, '%3C').replace(/>/g, '%3E').replace(/#/g, '%23') + '")';
};

function buildScene() {
  document.documentElement.style.setProperty('--gimg', groundTile());
  const clouds = [['m', '20vh', 120, -40], ['s', '11vh', 150, -100], ['l', '34vh', 180, -70], ['s', '44vh', 140, -20]];
  $('#sky').innerHTML = `<div class="psun">${sunParts()}</div><div class="pmoon">${spr(moonRows())}</div>` +
    clouds.map(([k, top, dur, delay]) => `<div class="pcloud" style="top:${top};animation-duration:${dur}s;animation-delay:${delay}s;animation-timing-function:steps(${dur * 3})">${spr(CLOUD[k])}</div>`).join('');
  const tower = (l, w, h, seed) => `<div style="left:${l}">${spr(towerRows(w, h, seed))}</div>`;
  $('#scenery').innerHTML =
    tower('18%', 12, 20, 1) + tower('66%', 14, 28, 2) + tower('86%', 10, 16, 3) +
    `<div style="left:-36px">${spr(hillRows(22, 14))}</div><div style="right:-44px">${spr(hillRows(26, 17))}</div>` +
    `<div style="left:13%">${spr(bushRows(18, 7))}</div><div style="left:60%">${spr(bushRows(13, 6))}</div><div style="right:9%">${spr(bushRows(16, 7))}</div>`;
  const blk = spr(BLOCK, '', '3px', 'bk');
  const coin = `<div class="coin" id="coin"><svg class="c0" viewBox="0 0 8 12">${runs(coinRows(4), 'cn')}</svg><svg class="c1" viewBox="0 0 8 12">${runs(coinRows(2.6), 'cn')}</svg><svg class="c2" viewBox="0 0 8 12">${runs(coinRows(1.2), 'cn')}</svg></div>`;
  }
let blockTimer;
function scheduleBlocks() {
  clearInterval(blockTimer);
  const hit = () => { const m = $('#blkMid'), c = $('#coin'); if (!m || !m.offsetParent) return; m.classList.remove('hit'); c.classList.remove('go'); void m.offsetWidth; m.classList.add('hit'); c.classList.add('go'); };
  setTimeout(hit, 700); blockTimer = setInterval(hit, 7000);
}
buildScene();

/* ---- pixel sprites: letter grids -> SVG cells (30 rows x 20 cols, shared head / body layout) ---- */
const TOP_BLANK = '....................';
const BASE = {
  man: [TOP_BLANK, TOP_BLANK,
    '......HHHHHHHH......', '.....HHHHHHHHHH.....', '.....HHHHHHHHHH.....', '.....HHSSSSSSHH.....', '.....HSSSSSSSSH.....',
    '.....SSSSSSSSSS.....', '.....SSSSSSSSSS.....', '.....SSSSSSSSSS.....', '......SSSSSSSS......', '.......SSSSSS.......',
    '........ssss........', '....BBBWWWWWWBBB....', '....BBBBWTTWBBBB....', '....BBBBBTTBBBBB....', '....BBBBBTTBBBBB....',
    '....BBBBBTTBBBBB....', '....BBBBBTTBBBBB....', '....BBBBBTTBBBBB....', '....BBBBBBBBBBBB....', '....BBBBBBBBBBBB....',
    '....PPPPPPPPPPPP....', '....PPPPPPPPPPPP....', '....PPPPP..PPPPP....', '....PPPPP..PPPPP....', '....PPPPP..PPPPP....',
    '....PPPPP..PPPPP....', '...KKKKKK..KKKKKK...', '...KKKKKK..KKKKKK...'],
  woman: ['........HHHH........', '.......HHHHHH.......',
    '......HHHHHHHH......', '.....HHHHHHHHHH.....', '....HHHHHHHHHHHH....', '....HHHSSSSSSHHH....', '....HHSSSSSSSSHH....',
    '....HHSSSSSSSSHH....', '....HHSSSSSSSSHH....', '....HHSSSSSSSSHH....', '....HHHSSSSSSHHH....', '....HHHHSSSSHHHH....',
    '....HHHHHssHHHHH....', '....HHBBWWWWBBHH....', '....HHBBBTTBBBHH....', '....HHBBBBBBBBHH....', '....HHBBBBBBBBHH....',
    '....BBBBBBBBBBBB....', '....BBBBBBBBBBBB....', '....BBBBBBBBBBBB....', '....BBBBBBBBBBBB....', '...PPPPPPPPPPPPPP...',
    '..PPPPPPPPPPPPPPPP..', '......SS....SS......', '......SS....SS......', '......SS....SS......', '......SS....SS......',
    '....KKKK....KKKK....', '....KKKK....KKKK....']
};
const LOOK = {
  man:   {'--hair': '#3a2a22', '--skin': '#f0bf97', '--skin2': '#d9a07a', '--bottom': '#1e293b', '--tie': '#0f172a', '--shirt': '#2563eb', '--bag': '#0d9488', '--bag2': '#0f766e'},
  woman: {'--hair': '#6b3f2a', '--skin': '#f6cfae', '--skin2': '#e0aa86', '--bottom': '#334155', '--tie': '#fb7185', '--shirt': 'var(--accent)', '--bag': '#f59e0b', '--bag2': '#b45309'}
};
const cellsOf = rows => { const o = []; rows.forEach((r, y) => [...r].forEach((ch, x) => { if (ch !== '.') o.push([x, y, ch]); })); return o; };
const lay = cells => cells.map(([x, y, c]) => `<rect class="c-${c}" x="${x}" y="${y}" width="1" height="1"/>`).join('');
const outline = (cells, solid) => {
  const has = new Set([...cells, ...solid].map(([x, y]) => x + ',' + y)), out = new Set();
  cells.forEach(([x, y]) => [[1,0],[-1,0],[0,1],[0,-1]].forEach(([dx, dy]) => { const k = (x+dx) + ',' + (y+dy); if (!has.has(k)) out.add(k); }));
  return [...out].map(k => { const [x, y] = k.split(',').map(Number); return [x, y, 'X']; });
};
const box = (x0, y0, x1, y1, ch) => { const o = []; for (let y = y0; y <= y1; y++) for (let x = x0; x <= x1; x++) o.push([x, y, ch]); return o; };
const pts = (ch, ...p) => p.map(([x, y]) => [x, y, ch]);

function buildBuddy(kind) {
  const all = cellsOf(BASE[kind]);
  const upper = all.filter(c => c[1] < 24), legL = all.filter(c => c[1] >= 24 && c[0] < 10), legR = all.filter(c => c[1] >= 24 && c[0] >= 10);
  const armL = [...box(2, 14, 3, 20, 'B'), ...box(2, 21, 3, 22, 'S')];
  // backpack: the sides peek out behind the body, straps run over the shoulders
  const bag = [...box(0, 15, 3, 22, 'G'), ...box(16, 15, 19, 22, 'G'), ...box(16, 19, 19, 21, 'g'), ...box(0, 19, 1, 21, 'g')];
  const straps = [...box(6, 13, 6, 20, 'g'), ...box(13, 13, 13, 20, 'g')];
  const badge = [...pts('L', [13, 16]), ...box(12, 17, 14, 19, 'W'), ...pts('e', [12, 19], [13, 19])];
  const eyes = pts('E', [7, 7], [7, 8], [12, 7], [12, 8]);
  const face = [...pts('C', [6, 9], [13, 9]), ...pts('M', [8, 10], [11, 10], [9, 11], [10, 11])];
  const frameA = [...box(16, 12, 17, 14, 'B'), ...box(16, 9, 17, 11, 'S')];
  const frameB = [...pts('B', [16, 14], [17, 14], [17, 13], [18, 13], [18, 12], [19, 12]), ...box(18, 10, 19, 11, 'S')];
  const shades = [...box(6, 7, 8, 8, 'E'), ...box(11, 7, 13, 8, 'E'), ...pts('E', [9, 7], [10, 7])];
  const cap = [...box(7, 2, 12, 2, 'N'), ...box(5, 3, 14, 3, 'N'), ...box(5, 4, 14, 4, 'Q'), ...pts('N', [15, 4], [16, 5], [16, 6]), ...box(16, 7, 17, 7, 'Q')];
  const hands = [...box(5, 6, 9, 10, 'h'), ...box(10, 6, 14, 10, 'h')];
  const handsEdge = outline(hands, []).map(([x, y]) => [x, y, 'o']);
  const solid = [...all, ...armL, ...bag, ...badge];
  const wave = (f, cls) => `<g class="${cls}">${lay(outline(f, solid))}${lay(f)}</g>`;
  const leg = (cells, cls) => `<g class="${cls}">${lay(outline(cells, solid.filter(c => !cells.includes(c))))}${lay(cells)}</g>`;
  return `<svg viewBox="-1 -1 22 33" aria-label="A colleague with a backpack">
    <rect class="shadow" x="3" y="30" width="14" height="1"/>
    <g class="bob">
      ${leg(legL, 'legL')}${leg(legR, 'legR')}
      ${lay(outline([...upper, ...armL, ...bag], solid.filter(c => c[1] >= 24)))}${lay(bag)}${lay(upper)}${lay(straps)}${lay(armL)}${lay(badge)}
      <g class="blinkable"><g class="look eyes">${lay(eyes)}</g></g>
      ${lay(face)}
      <g class="shades">${lay(shades)}</g>
      <g class="cap">${lay(outline(cap, all))}${lay(cap)}</g>
      ${wave(frameA, 'wA')}${wave(frameB, 'wB')}
      <g class="cover">${lay(handsEdge)}${lay(hands)}</g>
      <g class="zz"><rect x="18" y="3" width="2" height="1"/><rect x="19" y="4" width="1" height="1"/><rect x="18" y="5" width="2" height="1"/>
        <rect x="19" y="-1" width="1" height="1"/><rect x="20" y="0" width="1" height="1"/><rect x="19" y="1" width="2" height="1"/></g>
    </g></svg>`;
}

/* ---- the walk-in: from the left / right edge to the centre, then hello ---- */
let timers = [];
function play() {
  timers.forEach(clearTimeout); timers = [];
  stage.querySelectorAll('.walker').forEach(n => n.remove());
  const [t, s] = GREET[part];
  const kinds = ['woman', 'man'];
  const els = kinds.map(kind => {
    const w = document.createElement('div');
    const side = kind === 'woman' ? 'w' : 'm';
    w.className = 'walker ' + side + ' ' + (kind === 'woman' ? 'fromL' : 'fromR') + ' walking';
    Object.entries(LOOK[kind]).forEach(([k, v]) => w.style.setProperty(k, v));
    const said = kind === 'woman' ? `<b>${t}</b><span>${s}</span>` : `<b>${part === 'night' ? 'Hello, owl!' : 'Hello!'}</b>`;
    w.innerHTML = `<div class="bub">${said}</div>` + buildBuddy(kind);
    stage.append(w);
    return w;
  });
  const arrive = () => { els.forEach(w => { w.classList.remove('walking'); w.classList.add('hello'); }); scheduleBlocks(); };
  els[0].addEventListener('animationend', e => { if (e.animationName === 'enter') { arrive(); timers.forEach(clearTimeout); } });
  timers.push(setTimeout(arrive, 4800)); // also when animations are off
}
stage.addEventListener('click', e => { if (e.target === stage) play(); }); // tap the scene to replay

/* ---- eyes: follow the pointer, or the text being typed (one pixel at a time) ---- */
const look = (dx, dy) => stage.querySelectorAll('.eyes').forEach(e => e.style.transform = `translate(${dx}px,${dy}px)`);
const step = (v, t) => v > t ? 1 : v < -t ? -1 : 0;
const user = $('#login'), pass = $('#password');
addEventListener('pointermove', e => {
  if (document.activeElement === user) return;
  const r = stage.getBoundingClientRect();
  look(step(e.clientX - (r.left + r.width / 2), 60), step(e.clientY - (r.top + r.height * .3), 60));
});
const shy = on => stage.querySelectorAll('.walker').forEach(w => w.classList.toggle('shy', on));
const typing = () => look(user.value.length > 22 ? 1 : user.value.length > 8 ? 0 : -1, -1);
if (user) { user.addEventListener('focus', typing); user.addEventListener('input', typing); user.addEventListener('blur', () => look(0, 0)); }

/* ---- password: they cover their eyes; "Show" lets them look again ---- */
if (pass) { pass.addEventListener('focus', () => { if (pass.type === 'password') shy(true); look(0, 0); }); pass.addEventListener('blur', () => shy(false)); }
if ($('#togglePw')) $('#togglePw').addEventListener('click', () => {
  const show = pass.type === 'password';
  pass.type = show ? 'text' : 'password';
  $('#togglePw').classList.toggle('on', show);
  shy(!show && document.activeElement === pass);
});

/* ---- submit: the form posts for real, show the spinner ---- */
const form = document.querySelector('form.card');
if (form) form.addEventListener('submit', () => { const b = form.querySelector('.go'); if (b) setTimeout(() => b.classList.add('busy'), 0); });
addEventListener('pageshow', e => { if (e.persisted) document.querySelectorAll('.go.busy').forEach(b => b.classList.remove('busy')); });

/* ---- on-screen keyboard: hide the scene while typing so the form keeps the room ---- */
if (window.visualViewport) {
  const kb = () => document.documentElement.classList.toggle('kb', window.innerHeight - visualViewport.height > 140);
  visualViewport.addEventListener('resize', kb); kb();
}
/* the part of the day can change while the page stays open */
const recheck = () => { const p = nowPart(); if (p !== part) { part = p; applyPart(); play(); } };
setInterval(recheck, 60000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) recheck(); });

play();

    </script>
    @stack('scripts')
</body>

</html>
