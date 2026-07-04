<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TravelMS — Explore. Book. Earn.</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{ --ink:#0f1b2d; --blue:#2a78d6; --deep:#0b3d91; --teal:#1baf7a; --gold:#eda100; }
        *{ scroll-behavior:smooth; }
        body{ font-family:system-ui,-apple-system,"Segoe UI",sans-serif; color:var(--ink); overflow-x:hidden; }
        a{ text-decoration:none; }

        /* Navbar */
        .nav-tms{ position:fixed; top:0; width:100%; z-index:1000; transition:.3s; padding:1rem 0; }
        .nav-tms.scrolled{ background:#fff; box-shadow:0 2px 20px rgba(0,0,0,.08); padding:.6rem 0; }
        .nav-tms .brand{ font-weight:800; font-size:1.4rem; color:#fff; transition:.3s; }
        .nav-tms.scrolled .brand{ color:var(--ink); }
        .nav-tms .nav-link{ color:rgba(255,255,255,.9); font-weight:500; }
        .nav-tms.scrolled .nav-link{ color:var(--ink); }

        /* Hero */
        .hero{ min-height:100vh; position:relative; display:flex; align-items:center;
            background:linear-gradient(120deg,var(--deep) 0%,var(--blue) 55%,#1c6fb8 100%); color:#fff; overflow:hidden; }
        .hero::after{ content:""; position:absolute; inset:0;
            background:radial-gradient(circle at 80% 20%,rgba(255,255,255,.12),transparent 45%),
                       radial-gradient(circle at 15% 85%,rgba(27,175,122,.22),transparent 40%); }
        .hero .content{ position:relative; z-index:2; }
        .hero h1{ font-weight:800; font-size:clamp(2.2rem,5vw,3.8rem); line-height:1.08; }
        .hero .lead{ font-size:1.2rem; opacity:.92; max-width:560px; }
        .blob{ position:absolute; border-radius:50%; filter:blur(2px); opacity:.15; background:#fff; animation:float 8s ease-in-out infinite; }
        .b1{ width:280px; height:280px; top:-60px; right:8%; } .b2{ width:160px; height:160px; bottom:10%; right:28%; animation-delay:2s; }
        @keyframes float{ 0%,100%{ transform:translateY(0);} 50%{ transform:translateY(-24px);} }
        .hero-card{ background:rgba(255,255,255,.1); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,.2);
            border-radius:18px; padding:1.25rem 1.5rem; }

        .btn-gold{ background:var(--gold); color:#3a2a00; font-weight:700; border:0; }
        .btn-gold:hover{ background:#ffb61a; color:#3a2a00; transform:translateY(-2px); }
        .btn-ghost{ border:1.5px solid rgba(255,255,255,.7); color:#fff; font-weight:600; }
        .btn-ghost:hover{ background:#fff; color:var(--deep); }
        .btn,.btn-gold,.btn-ghost{ transition:.25s; }

        /* Stat counters */
        .stat-num{ font-weight:800; font-size:2.6rem; color:var(--deep); line-height:1; }
        .stat-lbl{ color:#6c757d; font-weight:600; text-transform:uppercase; font-size:.78rem; letter-spacing:.05em; }

        /* Reveal on scroll */
        .reveal{ opacity:0; transform:translateY(28px); transition:.7s cubic-bezier(.2,.7,.2,1); }
        .reveal.in{ opacity:1; transform:none; }

        /* Type cards */
        .type-card{ border-radius:16px; padding:1.8rem 1.4rem; background:#fff; border:1px solid #eef1f5;
            transition:.3s; height:100%; }
        .type-card:hover{ transform:translateY(-8px); box-shadow:0 18px 40px rgba(11,61,145,.15); border-color:transparent; }
        .type-ic{ width:58px; height:58px; border-radius:14px; display:grid; place-items:center; font-size:1.6rem; color:#fff; margin-bottom:1rem; }

        /* Destinations carousel */
        .dest-slide{ min-height:440px; position:relative; display:flex; align-items:center; background:var(--g); overflow:hidden; }
        .dest-slide::before{ content:""; position:absolute; inset:0;
            background:radial-gradient(circle at 78% 25%,rgba(255,255,255,.16),transparent 42%); }
        .dest-slide::after{ content:""; position:absolute; right:-40px; bottom:-40px; font-size:16rem; opacity:.10;
            content:var(--emoji); }
        .dest-emoji{ position:absolute; right:4%; bottom:-10px; font-size:13rem; opacity:.18; line-height:1; user-select:none; }
        .dest-content{ position:relative; z-index:2; color:#fff; }
        .dest-content h3{ font-weight:800; font-size:clamp(1.8rem,4vw,3rem); }
        #destCarousel .carousel-indicators{ margin-bottom:.6rem; }
        #destCarousel .carousel-control-prev,#destCarousel .carousel-control-next{ width:6%; }

        /* Package cards */
        .pk-card{ border-radius:16px; overflow:hidden; background:#fff; border:1px solid #eef1f5; transition:.3s; height:100%; }
        .pk-card:hover{ transform:translateY(-6px); box-shadow:0 16px 36px rgba(0,0,0,.12); }
        .pk-img{ height:170px; background:linear-gradient(135deg,#2a78d6,#0b3d91); display:grid; place-items:center; color:rgba(255,255,255,.85); font-size:2.4rem; }
        .filter-btn{ border:1.5px solid #dce1e7; background:#fff; color:#5a6472; border-radius:30px; padding:.4rem 1.1rem; font-weight:600; font-size:.9rem; transition:.2s; }
        .filter-btn.active,.filter-btn:hover{ background:var(--deep); color:#fff; border-color:var(--deep); }

        /* Steps */
        .step-no{ width:44px; height:44px; border-radius:50%; background:var(--teal); color:#fff; font-weight:800; display:grid; place-items:center; }

        /* Agent CTA */
        .agent-band{ background:linear-gradient(120deg,#0b3d91,#2a78d6); color:#fff; border-radius:24px; overflow:hidden; position:relative; }
        .agent-band::after{ content:"\F1D8"; }
        .earn-pill{ background:rgba(255,255,255,.14); border-radius:12px; padding:.7rem 1rem; }

        footer{ background:var(--ink); color:#aeb7c2; }
        footer a{ color:#cfd6df; } footer a:hover{ color:#fff; }
        .to-top{ position:fixed; right:22px; bottom:22px; width:46px; height:46px; border-radius:50%; background:var(--deep); color:#fff;
            display:grid; place-items:center; opacity:0; pointer-events:none; transition:.3s; z-index:999; }
        .to-top.show{ opacity:1; pointer-events:auto; }
    </style>
</head>
<body>

@php
    $typeMeta = [
        'umrah' => ['icon' => 'bi-moon-stars', 'color' => '#0b3d91', 'label' => 'Umrah'],
        'flight' => ['icon' => 'bi-airplane', 'color' => '#2a78d6', 'label' => 'Flights'],
        'hotel' => ['icon' => 'bi-building', 'color' => '#1baf7a', 'label' => 'Hotels'],
        'tour' => ['icon' => 'bi-compass', 'color' => '#eda100', 'label' => 'Tours'],
    ];
@endphp

{{-- Navbar --}}
<nav class="nav-tms" id="nav">
    <div class="container d-flex align-items-center justify-content-between">
        <a href="#" class="brand">Travel<span style="color:var(--gold)">MS</span></a>
        <div class="d-none d-md-flex align-items-center gap-4">
            <a href="#types" class="nav-link">Explore</a>
            <a href="#packages" class="nav-link">Packages</a>
            <a href="#agents" class="nav-link">Earn</a>
            <a href="{{ route('login') }}" class="nav-link">Login</a>
            <a href="{{ route('register') }}" class="btn btn-gold btn-sm px-3">Join as Agent</a>
        </div>
        <a href="{{ route('packages.index') }}" class="btn btn-gold btn-sm d-md-none">Browse</a>
    </div>
</nav>

{{-- Hero --}}
<header class="hero">
    <div class="blob b1"></div><div class="blob b2"></div>
    <div class="container content">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge rounded-pill bg-white text-primary mb-3 px-3 py-2">✈ Umrah · Flights · Hotels · Tours</span>
                <h1>Explore the world.<br>Build your <span style="color:var(--gold)">network.</span></h1>
                <p class="lead mt-3">One platform to book unforgettable journeys — and to earn as a travel agent
                    through a multi-layer commission network you control.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ route('packages.index') }}" class="btn btn-gold btn-lg px-4">Browse Packages <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="#agents" class="btn btn-ghost btn-lg px-4">Become an Agent</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-card">
                    <div class="row g-3 text-center">
                        <div class="col-6"><div class="fs-2 fw-bold">{{ $stats['packages'] }}+</div><div class="small opacity-75">Packages</div></div>
                        <div class="col-6"><div class="fs-2 fw-bold">{{ $stats['agents'] }}</div><div class="small opacity-75">Active Agents</div></div>
                        <div class="col-6"><div class="fs-2 fw-bold">5</div><div class="small opacity-75">Commission Layers</div></div>
                        <div class="col-6"><div class="fs-2 fw-bold">24/7</div><div class="small opacity-75">Support</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- Stats counters --}}
<section class="py-5 bg-white">
    <div class="container">
        <div class="row text-center g-4">
            @foreach ([['n'=>$stats['packages'],'l'=>'Travel Packages','i'=>'bi-suitcase-rolling'],['n'=>$stats['agents'],'l'=>'Active Agents','i'=>'bi-people'],['n'=>$stats['bookings'],'l'=>'Bookings Made','i'=>'bi-check2-circle'],['n'=>$stats['destinations'],'l'=>'Product Types','i'=>'bi-geo-alt']] as $s)
                <div class="col-6 col-md-3 reveal">
                    <i class="bi {{ $s['i'] }} fs-2 text-primary"></i>
                    <div class="stat-num" data-count="{{ $s['n'] }}">0</div>
                    <div class="stat-lbl">{{ $s['l'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Product types --}}
<section id="types" class="py-5" style="background:#f6f8fb">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <h2 class="fw-bold">What would you like to book?</h2>
            <p class="text-muted">Four product lines, one seamless booking experience.</p>
        </div>
        <div class="row g-4">
            @foreach ($typeMeta as $key => $m)
                <div class="col-6 col-lg-3 reveal">
                    <a href="{{ route('packages.index', ['type' => $key]) }}" class="d-block text-dark">
                        <div class="type-card text-center">
                            <div class="type-ic mx-auto" style="background:{{ $m['color'] }}"><i class="bi {{ $m['icon'] }}"></i></div>
                            <h5 class="fw-bold mb-1">{{ $m['label'] }}</h5>
                            <p class="text-muted small mb-0">Browse {{ strtolower($m['label']) }} deals</p>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Featured destinations carousel --}}
@php
    $destinations = [
        ['name' => 'Makkah & Madinah', 'country' => 'Saudi Arabia', 'blurb' => 'Perform your Umrah with premium, fully-guided packages.', 'type' => 'umrah', 'emoji' => '🕋', 'g' => 'linear-gradient(120deg,#0b3d91,#1c6fb8)'],
        ['name' => 'Istanbul', 'country' => 'Türkiye', 'blurb' => 'Where two continents meet — history, bazaars and the Bosphorus.', 'type' => 'tour', 'emoji' => '🕌', 'g' => 'linear-gradient(120deg,#8a2b06,#eb6834)'],
        ['name' => 'Bali', 'country' => 'Indonesia', 'blurb' => 'Island of the gods — beaches, rice terraces and temples.', 'type' => 'tour', 'emoji' => '🌴', 'g' => 'linear-gradient(120deg,#0a6b4d,#1baf7a)'],
        ['name' => 'Dubai', 'country' => 'United Arab Emirates', 'blurb' => 'Luxury in the desert — skyline stays and world-class shopping.', 'type' => 'hotel', 'emoji' => '🏙️', 'g' => 'linear-gradient(120deg,#7a5a00,#eda100)'],
        ['name' => 'Bangkok', 'country' => 'Thailand', 'blurb' => 'Street food, grand palaces and vibrant night markets.', 'type' => 'flight', 'emoji' => '✈️', 'g' => 'linear-gradient(120deg,#3a2a7a,#4a3aa7)'],
    ];
@endphp
<section class="py-5 bg-white">
    <div class="container mb-4">
        <div class="text-center reveal">
            <h2 class="fw-bold">Popular destinations</h2>
            <p class="text-muted mb-0">Trending journeys our travelers love right now.</p>
        </div>
    </div>
    <div id="destCarousel" class="carousel slide dest-carousel" data-bs-ride="carousel" data-bs-interval="4500">
        <div class="carousel-indicators">
            @foreach ($destinations as $i => $d)
                <button type="button" data-bs-target="#destCarousel" data-bs-slide-to="{{ $i }}" @class(['active' => $i === 0]) aria-label="Slide {{ $i + 1 }}"></button>
            @endforeach
        </div>
        <div class="carousel-inner">
            @foreach ($destinations as $i => $d)
                <div class="carousel-item @if($i === 0) active @endif">
                    <div class="dest-slide" style="--g: {{ $d['g'] }}">
                        <span class="dest-emoji">{{ $d['emoji'] }}</span>
                        <div class="container">
                            <div class="dest-content col-lg-7">
                                <span class="badge rounded-pill bg-white text-dark mb-2 px-3 py-2">
                                    <i class="bi {{ $typeMeta[$d['type']]['icon'] ?? 'bi-geo-alt' }} me-1"></i>{{ $typeMeta[$d['type']]['label'] ?? ucfirst($d['type']) }}
                                </span>
                                <div class="small text-uppercase opacity-75" style="letter-spacing:.1em">{{ $d['country'] }}</div>
                                <h3>{{ $d['name'] }}</h3>
                                <p class="lead opacity-90">{{ $d['blurb'] }}</p>
                                <a href="{{ route('packages.index', ['type' => $d['type']]) }}" class="btn btn-gold px-4 mt-2">
                                    Explore {{ $typeMeta[$d['type']]['label'] ?? $d['type'] }} <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#destCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span><span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#destCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span><span class="visually-hidden">Next</span>
        </button>
    </div>
</section>

{{-- Featured packages with filter --}}
<section id="packages" class="py-5" style="background:#f6f8fb">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 reveal">
            <div><h2 class="fw-bold mb-0">Featured packages</h2><p class="text-muted mb-0">Hand-picked journeys ready to book.</p></div>
            <div class="d-flex flex-wrap gap-2 mt-3 mt-md-0" id="filters">
                <button class="filter-btn active" data-type="all">All</button>
                @foreach ($typeMeta as $key => $m)
                    <button class="filter-btn" data-type="{{ $key }}">{{ $m['label'] }}</button>
                @endforeach
            </div>
        </div>
        <div class="row g-4" id="pkgGrid">
            @forelse ($packages as $p)
                <div class="col-md-6 col-lg-3 pk-item reveal" data-type="{{ $p->type }}">
                    <div class="pk-card">
                        @if ($p->image)
                            <div class="pk-img" style="background-image:url('{{ asset('storage/'.$p->image) }}');background-size:cover;background-position:center"></div>
                        @else
                            <div class="pk-img"><i class="bi {{ $typeMeta[$p->type]['icon'] ?? 'bi-suitcase' }}"></i></div>
                        @endif
                        <div class="p-3">
                            <span class="badge rounded-pill" style="background:{{ $typeMeta[$p->type]['color'] ?? '#2a78d6' }}">{{ ucfirst($p->type) }}</span>
                            <h6 class="fw-bold mt-2 mb-1">{{ $p->name }}</h6>
                            <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($p->description, 55) }}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-primary">RM {{ number_format($p->price, 0) }}</span>
                                <a href="{{ route('packages.show', $p) }}" class="btn btn-sm btn-outline-primary">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">No packages published yet.</div>
            @endforelse
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('packages.index') }}" class="btn btn-outline-primary px-4">See all packages</a>
        </div>
    </div>
</section>

{{-- How it works --}}
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5 reveal"><h2 class="fw-bold">How it works</h2></div>
        <div class="row g-4">
            @foreach ([['1','Pick a package','Browse Umrah, flights, hotels and tours and choose your journey.'],['2','Book & pay','Secure checkout with FPX or bank transfer — even in instalments.'],['3','Travel happy','Get your e-receipt and enjoy a trip handled end-to-end.']] as $st)
                <div class="col-md-4 reveal">
                    <div class="d-flex gap-3">
                        <div class="step-no flex-shrink-0">{{ $st[0] }}</div>
                        <div><h5 class="fw-bold">{{ $st[1] }}</h5><p class="text-muted mb-0">{{ $st[2] }}</p></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Agent opportunity --}}
<section id="agents" class="py-5 bg-white">
    <div class="container">
        <div class="agent-band p-4 p-lg-5 reveal">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-warning text-dark mb-2">Agent Program</span>
                    <h2 class="fw-bold">Turn your network into income.</h2>
                    <p class="opacity-90 mb-4">Recruit sub-agents across multiple layers and earn commission every time
                        someone in your network makes a sale — automatically calculated and paid to your wallet.</p>
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="earn-pill"><i class="bi bi-diagram-3 me-1"></i> Multi-layer network</div></div>
                        <div class="col-sm-4"><div class="earn-pill"><i class="bi bi-wallet2 me-1"></i> Wallet & withdrawals</div></div>
                        <div class="col-sm-4"><div class="earn-pill"><i class="bi bi-graph-up-arrow me-1"></i> Live earnings</div></div>
                    </div>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="{{ route('register') }}" class="btn btn-gold btn-lg px-4">Join as an Agent <i class="bi bi-arrow-right ms-1"></i></a>
                    <p class="small opacity-75 mt-2 mb-0">Free to join · Start earning on your first referral</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Footer --}}
<footer class="pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="fs-4 fw-bold text-white mb-2">Travel<span style="color:var(--gold)">MS</span></div>
                <p class="small">A hybrid travel booking + multi-layer agent platform. Explore, book, and earn — all in one place.</p>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="text-white">Explore</h6>
                <div class="d-flex flex-column gap-2 small">
                    <a href="{{ route('packages.index') }}">All packages</a>
                    @foreach ($typeMeta as $key => $m)<a href="{{ route('packages.index', ['type' => $key]) }}">{{ $m['label'] }}</a>@endforeach
                </div>
            </div>
            <div class="col-6 col-md-4">
                <h6 class="text-white">Account</h6>
                <div class="d-flex flex-column gap-2 small">
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">Become an agent</a>
                    <a href="{{ url('/admin/dashboard') }}">Admin panel</a>
                </div>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="small text-center">&copy; {{ date('Y') }} Travel Management System · All rights reserved</div>
    </div>
</footer>

<a href="#" class="to-top" id="toTop"><i class="bi bi-arrow-up"></i></a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Navbar + back-to-top on scroll
    const nav = document.getElementById('nav'), toTop = document.getElementById('toTop');
    addEventListener('scroll', () => {
        nav.classList.toggle('scrolled', scrollY > 40);
        toTop.classList.toggle('show', scrollY > 500);
    });

    // Reveal on scroll
    const revIO = new IntersectionObserver((es) => es.forEach(e => { if (e.isIntersecting){ e.target.classList.add('in'); revIO.unobserve(e.target); } }), { threshold:.15 });
    document.querySelectorAll('.reveal').forEach(el => revIO.observe(el));

    // Animated counters
    const animate = (el) => {
        const target = +el.dataset.count, dur = 1400, t0 = performance.now();
        const tick = (t) => { const p = Math.min((t - t0)/dur, 1); el.textContent = Math.floor(p*target).toLocaleString() + (p===1 && target>=0 ? '' : ''); if (p<1) requestAnimationFrame(tick); };
        requestAnimationFrame(tick);
    };
    const cntIO = new IntersectionObserver((es) => es.forEach(e => { if (e.isIntersecting){ animate(e.target.querySelector('.stat-num')); cntIO.unobserve(e.target); } }), { threshold:.5 });
    document.querySelectorAll('[data-count]').forEach(el => cntIO.observe(el.closest('.reveal') || el));

    // Package filter
    document.getElementById('filters').addEventListener('click', (e) => {
        const btn = e.target.closest('.filter-btn'); if (!btn) return;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const type = btn.dataset.type;
        document.querySelectorAll('.pk-item').forEach(item => {
            item.style.display = (type === 'all' || item.dataset.type === type) ? '' : 'none';
        });
    });
</script>
</body>
</html>
