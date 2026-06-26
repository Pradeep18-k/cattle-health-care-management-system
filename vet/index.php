<?php
// index.php — Auto-loads as homepage when folder is opened in localhost.
// Place this file in your project root (e.g., htdocs/cattlecare/index.php)
$current_year = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CattleCare — Smart Livestock Health Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --green-deep:  #1a3c2e;
            --green-mid:   #2d6a4f;
            --green-light: #52b788;
            --green-pale:  #b7e4c7;
            --cream:       #f8f4ed;
            --cream-dark:  #ede8df;
            --brown:       #6b4c2a;
            --gold:        #d4a017;
            --text:        #1c1c1c;
            --muted:       #5a6657;
            --white:       #ffffff;
            --sans:        'Outfit', sans-serif;
            --serif:       'Playfair Display', Georgia, serif;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--sans);
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ── NAV ── */
        nav {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 48px;
            background: rgba(248, 244, 237, 0.88);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(45,106,79,.12);
            transition: box-shadow .3s;
        }
        nav.scrolled { box-shadow: 0 2px 24px rgba(26,60,46,.1); }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .logo-icon {
            width: 38px; height: 38px;
            background: var(--green-mid);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }
        .logo-text {
            font-family: var(--serif);
            font-size: 22px;
            color: var(--green-deep);
            font-weight: 700;
            letter-spacing: -.3px;
        }
        .logo-text span { color: var(--green-light); }

        .nav-actions { display: flex; align-items: center; gap: 12px; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: var(--sans);
            font-size: 14px;
            font-weight: 500;
            padding: 10px 24px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: all .22s ease;
            border: none;
            white-space: nowrap;
        }
        .btn-outline {
            background: transparent;
            border: 1.5px solid var(--green-mid);
            color: var(--green-mid);
        }
        .btn-outline:hover {
            background: var(--green-mid);
            color: var(--white);
            transform: translateY(-1px);
        }
        .btn-solid {
            background: var(--green-mid);
            color: var(--white);
            box-shadow: 0 4px 14px rgba(45,106,79,.3);
        }
        .btn-solid:hover {
            background: var(--green-deep);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(45,106,79,.35);
        }
        .btn-lg { font-size: 16px; padding: 14px 36px; border-radius: 10px; }

        /* ── HERO ── */
        .hero {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            padding: 110px 48px 70px;
            gap: 60px;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 60% 60% at 70% 40%, rgba(82,183,136,.13) 0%, transparent 70%),
                radial-gradient(ellipse 40% 50% at 10% 80%, rgba(45,106,79,.08) 0%, transparent 60%);
            pointer-events: none;
        }
        .hero::after {
            content: '';
            position: absolute;
            width: 520px; height: 520px;
            border-radius: 50%;
            border: 1px solid rgba(82,183,136,.18);
            top: 50%; right: -120px;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .hero-content {
            position: relative; z-index: 2;
            animation: fadeUp .7s ease both;
        }
        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(82,183,136,.12);
            border: 1px solid rgba(82,183,136,.3);
            color: var(--green-mid);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            padding: 6px 14px;
            border-radius: 100px;
            margin-bottom: 24px;
        }
        .hero-tag::before { content: '●'; font-size: 8px; color: var(--green-light); }

        h1 {
            font-family: var(--serif);
            font-size: clamp(38px, 5vw, 62px);
            line-height: 1.1;
            color: var(--green-deep);
            margin-bottom: 20px;
            letter-spacing: -.5px;
        }
        h1 em { font-style: normal; color: var(--green-light); }

        .hero-sub {
            font-size: 17px;
            font-weight: 300;
            color: var(--muted);
            line-height: 1.7;
            max-width: 480px;
            margin-bottom: 36px;
        }
        .hero-cta { display: flex; gap: 14px; flex-wrap: wrap; }

        .hero-stats {
            display: flex;
            gap: 32px;
            margin-top: 48px;
            padding-top: 36px;
            border-top: 1px solid var(--cream-dark);
        }
        .stat-num {
            font-family: var(--serif);
            font-size: 28px;
            font-weight: 700;
            color: var(--green-deep);
        }
        .stat-label { font-size: 12px; color: var(--muted); margin-top: 2px; }

        /* ── DASHBOARD MOCKUP ── */
        .hero-visual {
            position: relative; z-index: 2;
            animation: fadeUp .7s .2s ease both;
            display: flex; flex-direction: column; gap: 16px;
        }
        .dashboard-mock {
            background: var(--white);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(26,60,46,.04), 0 20px 60px rgba(26,60,46,.14), 0 0 0 1px rgba(45,106,79,.08);
        }
        .mock-bar {
            background: var(--green-deep);
            padding: 12px 18px;
            display: flex; align-items: center; gap: 8px;
        }
        .mock-dot { width: 10px; height: 10px; border-radius: 50%; }
        .mock-title { font-size: 12px; color: rgba(255,255,255,.4); margin-left: auto; }
        .mock-body { padding: 20px; }
        .mock-section-label {
            font-size: 11px; font-weight: 600;
            color: var(--muted); margin-bottom: 12px;
            letter-spacing: .05em; text-transform: uppercase;
        }
        .mock-row {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--cream-dark);
        }
        .mock-row:last-child { border-bottom: none; }
        .mock-avatar {
            width: 36px; height: 36px; border-radius: 8px;
            font-size: 18px; display: flex; align-items: center;
            justify-content: center; flex-shrink: 0;
        }
        .mock-info { flex: 1; min-width: 0; }
        .mock-name { font-size: 13px; font-weight: 500; color: var(--text); }
        .mock-detail { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .mock-badge {
            font-size: 10px; font-weight: 600;
            padding: 3px 8px; border-radius: 100px; flex-shrink: 0;
        }
        .badge-ok    { background: #d1fae5; color: #065f46; }
        .badge-warn  { background: #fef9c3; color: #854d0e; }
        .badge-alert { background: #fee2e2; color: #991b1b; }

        .mini-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .mini-card {
            background: var(--white);
            border-radius: 14px; padding: 16px 18px;
            box-shadow: 0 2px 12px rgba(26,60,46,.08), 0 0 0 1px rgba(45,106,79,.07);
        }
        .mini-card-label { font-size: 11px; color: var(--muted); font-weight: 500; }
        .mini-card-val {
            font-family: var(--serif); font-size: 26px;
            font-weight: 700; color: var(--green-deep); margin-top: 4px;
        }
        .mini-card-sub { font-size: 11px; color: var(--green-light); margin-top: 2px; font-weight: 500; }

        /* ── FEATURES ── */
        .features {
            padding: 100px 48px;
            background: var(--green-deep);
            position: relative; overflow: hidden;
        }
        .features::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px; border-radius: 50%;
            background: rgba(82,183,136,.06);
            top: -200px; right: -150px; pointer-events: none;
        }
        .section-label {
            font-size: 12px; font-weight: 600;
            letter-spacing: .12em; text-transform: uppercase;
            color: var(--green-pale); margin-bottom: 12px;
        }
        .section-title {
            font-family: var(--serif);
            font-size: clamp(28px, 3.5vw, 44px);
            color: var(--white); line-height: 1.2; margin-bottom: 16px;
        }
        .section-sub {
            font-size: 16px; font-weight: 300;
            color: rgba(255,255,255,.55);
            max-width: 500px; line-height: 1.7; margin-bottom: 56px;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .feature-card {
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 16px; padding: 28px;
            transition: all .3s ease;
            position: relative; overflow: hidden;
        }
        .feature-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, var(--green-light), transparent);
            opacity: 0; transition: opacity .3s;
        }
        .feature-card:hover {
            background: rgba(255,255,255,.07);
            transform: translateY(-4px);
            border-color: rgba(82,183,136,.25);
        }
        .feature-card:hover::before { opacity: 1; }
        .feature-icon { font-size: 28px; margin-bottom: 14px; display: block; }
        .feature-title { font-family: var(--serif); font-size: 19px; color: var(--white); margin-bottom: 10px; }
        .feature-desc { font-size: 14px; color: rgba(255,255,255,.5); line-height: 1.7; font-weight: 300; }

        /* ── CTA BAND ── */
        .cta-band {
            padding: 90px 48px; text-align: center; background: var(--cream);
        }
        .cta-band h2 {
            font-family: var(--serif);
            font-size: clamp(28px, 4vw, 48px);
            color: var(--green-deep); margin-bottom: 16px;
        }
        .cta-band p {
            font-size: 17px; color: var(--muted); font-weight: 300;
            max-width: 480px; margin: 0 auto 36px; line-height: 1.7;
        }
        .cta-buttons { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }

        /* ── FOOTER ── */
        footer {
            background: var(--green-deep);
            padding: 28px 48px;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 12px;
        }
        .footer-brand { font-family: var(--serif); font-size: 16px; color: rgba(255,255,255,.5); }
        .footer-brand strong { color: var(--white); }
        .footer-copy { font-size: 12px; color: rgba(255,255,255,.3); }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            nav { padding: 16px 24px; }
            .hero { grid-template-columns: 1fr; padding: 100px 24px 60px; text-align: center; }
            .hero-sub { max-width: 100%; }
            .hero-cta, .hero-stats { justify-content: center; }
            .hero-visual { display: none; }
            .features { padding: 70px 24px; }
            .features-grid { grid-template-columns: 1fr; gap: 14px; }
            .cta-band { padding: 70px 24px; }
            footer { padding: 24px; flex-direction: column; text-align: center; }
        }
        @media (max-width: 500px) {
            .btn { font-size: 13px; padding: 9px 18px; }
            .btn-lg { font-size: 15px; padding: 13px 28px; }
        }
    </style>
</head>
<body>

<!-- ══ NAVBAR ══ -->
<nav id="navbar">
    <a href="/cattlev2/" class="logo">
        <div class="logo-icon">🐄</div>
        <span class="logo-text">Cattle<span>Care</span></span>
    </a>
    <div class="nav-actions">
        <a href="/cattlev2/?page=login" class="btn btn-outline">Login</a>
        <a href="/cattlev2/?page=register" class="btn btn-solid">Register</a>
    </div>
</nav>

<!-- ══ HERO ══ -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-tag">Livestock Health Platform</div>
        <h1>Smart Care for<br>Your <em>Cattle</em> Herd</h1>
        <p class="hero-sub">
            Monitor health records, track vaccinations, manage treatments,
            and get early disease alerts — all from one powerful dashboard
            built for modern farmers.
        </p>
        <div class="hero-cta">
            <a href="/cattlev2/?page=register" class="btn btn-solid btn-lg">Get Started Free</a>
            <a href="/cattlev2/?page=login" class="btn btn-outline btn-lg">Login to Dashboard</a>
        </div>
        <div class="hero-stats">
            <div class="stat-item">
                <div class="stat-num">500+</div>
                <div class="stat-label">Farms using CattleCare</div>
            </div>
            <div class="stat-item">
                <div class="stat-num">98%</div>
                <div class="stat-label">Uptime reliability</div>
            </div>
            <div class="stat-item">
                <div class="stat-num">24/7</div>
                <div class="stat-label">Health monitoring</div>
            </div>
        </div>
    </div>

    <!-- Dashboard Preview Mockup -->
    <div class="hero-visual">
        <div class="dashboard-mock">
            <div class="mock-bar">
                <div class="mock-dot" style="background:#ff5f57;"></div>
                <div class="mock-dot" style="background:#febc2e;"></div>
                <div class="mock-dot" style="background:#28c840;"></div>
                <span class="mock-title">CattleCare — Dashboard</span>
            </div>
            <div class="mock-body">
                <div class="mock-section-label">Recent Health Records</div>
                <div class="mock-row">
                    <div class="mock-avatar" style="background:#d1fae5;">🐄</div>
                    <div class="mock-info">
                        <div class="mock-name">Bessie — Tag #A-104</div>
                        <div class="mock-detail">Last checkup: 2 days ago</div>
                    </div>
                    <span class="mock-badge badge-ok">Healthy</span>
                </div>
                <div class="mock-row">
                    <div class="mock-avatar" style="background:#fef9c3;">🐂</div>
                    <div class="mock-info">
                        <div class="mock-name">Bruno — Tag #B-211</div>
                        <div class="mock-detail">Vaccination due: Tomorrow</div>
                    </div>
                    <span class="mock-badge badge-warn">Due Soon</span>
                </div>
                <div class="mock-row">
                    <div class="mock-avatar" style="background:#fee2e2;">🐄</div>
                    <div class="mock-info">
                        <div class="mock-name">Dolly — Tag #A-089</div>
                        <div class="mock-detail">Fever detected: 39.8°C</div>
                    </div>
                    <span class="mock-badge badge-alert">Alert</span>
                </div>
                <div class="mock-row">
                    <div class="mock-avatar" style="background:#d1fae5;">🐃</div>
                    <div class="mock-info">
                        <div class="mock-name">Max — Tag #C-317</div>
                        <div class="mock-detail">Post-treatment recovery: Day 3</div>
                    </div>
                    <span class="mock-badge badge-ok">Recovering</span>
                </div>
            </div>
        </div>

        <div class="mini-cards">
            <div class="mini-card">
                <div class="mini-card-label">Total Cattle</div>
                <div class="mini-card-val">142</div>
                <div class="mini-card-sub">↑ 4 this month</div>
            </div>
            <div class="mini-card">
                <div class="mini-card-label">Active Alerts</div>
                <div class="mini-card-val" style="color:#dc2626;">3</div>
                <div class="mini-card-sub" style="color:#ef4444;">Needs attention</div>
            </div>
        </div>
    </div>
</section>

<!-- ══ FEATURES ══ -->
<section class="features">
    <div style="max-width:920px;margin:0 auto;">
        <div class="section-label">Why CattleCare</div>
        <h2 class="section-title">Everything you need to<br>keep your herd thriving</h2>
        <p class="section-sub">From individual animal profiles to herd-wide analytics — tools built for real farming conditions.</p>

        <div class="features-grid">
            <div class="feature-card">
                <span class="feature-icon">📋</span>
                <div class="feature-title">Health Records</div>
                <p class="feature-desc">Detailed medical histories per animal — treatments, diagnoses, weight logs, and vet notes all in one place.</p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">💉</span>
                <div class="feature-title">Vaccination Tracker</div>
                <p class="feature-desc">Never miss a scheduled vaccination. Get automated reminders before due dates with complete immunization logs.</p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">🚨</span>
                <div class="feature-title">Early Alerts</div>
                <p class="feature-desc">Instant alerts when an animal shows abnormal signs — temperature spikes, rapid weight loss, or missed feeds.</p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">📊</span>
                <div class="feature-title">Herd Analytics</div>
                <p class="feature-desc">Visualise health trends, mortality rates, treatment costs, and productivity metrics with intuitive reports.</p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">🔒</span>
                <div class="feature-title">Secure & Private</div>
                <p class="feature-desc">Your farm data is encrypted and stored securely. Role-based access lets you control who sees what information.</p>
            </div>
            <div class="feature-card">
                <span class="feature-icon">📱</span>
                <div class="feature-title">Works Anywhere</div>
                <p class="feature-desc">Access CattleCare from any device in the field or office. Fully responsive and built for real conditions.</p>
            </div>
        </div>
    </div>
</section>

<!-- ══ CTA ══ -->
<section class="cta-band">
    <h2>Ready to protect your herd?</h2>
    <p>Join hundreds of farmers managing their cattle health smarter with CattleCare. Setup takes under 5 minutes.</p>
    <div class="cta-buttons">
        <a href="/cattlev2/?page=register" class="btn btn-solid btn-lg">Create Free Account</a>
        <a href="/cattlev2/?page=login" class="btn btn-outline btn-lg">Already have an account</a>
    </div>
</section>

<!-- ══ FOOTER ══ 
<footer>
    <div class="footer-brand">🐄 <strong>CattleCare</strong> — Livestock Health Management</div>
    <div class="footer-copy">&copy; <?= $current_year ?> CattleCare. All rights reserved.</div>
</footer> -->

<script>
    // Navbar shadow on scroll
    const nav = document.getElementById('navbar');
    window.addEventListener('scroll', () => {
        nav.classList.toggle('scrolled', window.scrollY > 20);
    }, { passive: true });

    // Staggered scroll-reveal for feature cards
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                entry.target.style.animationDelay = (i * 0.09) + 's';
                entry.target.style.animation = 'fadeUp .55s ease both';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    document.querySelectorAll('.feature-card').forEach(card => observer.observe(card));
</script>

</body>
</html>