<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description"
        content="Illimi — Nigeria's next-generation multi-school management suite for admissions, fees, attendance, results, CBT, HR and analytics.">
    <title>Illimi | Education Suite by Codizium</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=DM+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --bg: #f4f3ee;
            --ink: #0f1a17;
            --muted: #52635d;
            --brand: #0f766e;
            --brand-dark: #085954;
            --brand-light: #ccfbf1;
            --accent: #f59e0b;
            --accent2: #e05e2b;
            --surface: #ffffff;
            --line: #dde3df;
            --r: 16px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: "DM Sans", sans-serif;
            color: var(--ink);
            background: var(--bg);
            overflow-x: hidden;
        }

        /* ─── Grain overlay ─── */
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
            background-size: 200px 200px;
            pointer-events: none;
            z-index: 9999;
            opacity: 0.4;
        }

        .container {
            width: min(1160px, 92%);
            margin: 0 auto;
        }

        /* ─── NAV ─── */
        nav {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(244, 243, 238, 0.88);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--line);
        }

        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 0;
            gap: 20px;
        }

        .logo {
            font-family: "Sora", sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.5px;
            text-decoration: none;
            color: var(--ink);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .logo-dot {
            color: var(--brand);
        }

        .logo-by {
            font-size: .65rem;
            font-weight: 500;
            color: var(--muted);
            border-left: 1px solid var(--line);
            padding-left: 8px;
            font-family: "DM Sans", sans-serif;
            letter-spacing: .3px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            font-size: .92rem;
            font-weight: 600;
            color: var(--muted);
            transition: color .2s;
        }

        .nav-links a:hover {
            color: var(--ink);
        }

        .nav-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: none;
            border-radius: 10px;
            padding: 10px 18px;
            font-family: "DM Sans", sans-serif;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: transform .18s, box-shadow .18s, background .18s;
        }

        .btn-primary {
            background: var(--brand);
            color: #fff;
            box-shadow: 0 2px 12px rgba(15, 118, 110, .25);
        }

        .btn-primary:hover {
            background: var(--brand-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(15, 118, 110, .35);
        }

        .btn-ghost {
            background: transparent;
            color: var(--ink);
            border: 1.5px solid var(--line);
        }

        .btn-ghost:hover {
            border-color: var(--brand);
            color: var(--brand);
        }

        .btn-white {
            background: #fff;
            color: var(--brand-dark);
            font-weight: 800;
        }

        .btn-white:hover {
            background: var(--brand-light);
        }

        .btn-lg {
            padding: 13px 26px;
            font-size: 1rem;
            border-radius: 12px;
        }

        /* ─── HERO ─── */
        .hero {
            padding: 72px 0 64px;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 48px;
            align-items: center;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--brand-light);
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .4px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .hero-eyebrow::before {
            content: "●";
            font-size: .5rem;
        }

        h1 {
            font-family: "Sora", sans-serif;
            font-size: clamp(2.4rem, 5vw, 3.6rem);
            line-height: 1.06;
            letter-spacing: -1.5px;
            margin-bottom: 18px;
        }

        h1 em {
            font-style: normal;
            color: var(--brand);
            position: relative;
        }

        h1 em::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 2px;
            height: 3px;
            background: var(--accent);
            border-radius: 2px;
            transform: scaleX(0);
            transform-origin: left;
            animation: underline-in .6s .4s ease forwards;
        }

        @keyframes underline-in {
            to {
                transform: scaleX(1);
            }
        }

        .hero-lead {
            font-size: 1.08rem;
            color: var(--muted);
            line-height: 1.7;
            max-width: 50ch;
            margin-bottom: 28px;
        }

        .hero-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Hero visual */
        .hero-visual {
            position: relative;
        }

        .hero-img-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 180px 180px;
            gap: 10px;
        }

        .hero-img-grid img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 14px;
            border: 1px solid rgba(15, 118, 110, .1);
            box-shadow: 0 8px 24px rgba(0, 0, 0, .09);
            animation: img-rise .5s ease both;
        }

        .hero-img-grid img:nth-child(1) {
            animation-delay: .05s;
        }

        .hero-img-grid img:nth-child(2) {
            animation-delay: .15s;
            border-radius: 14px 80px 14px 14px;
        }

        .hero-img-grid img:nth-child(3) {
            animation-delay: .25s;
            border-radius: 14px 14px 14px 80px;
        }

        .hero-img-grid img:nth-child(4) {
            animation-delay: .35s;
        }

        @keyframes img-rise {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-badge {
            position: absolute;
            bottom: -18px;
            left: 50%;
            transform: translateX(-50%);
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .08);
            white-space: nowrap;
            font-size: .82rem;
        }

        .hero-badge strong {
            color: var(--brand);
            font-size: 1rem;
        }

        /* ─── STATS ─── */
        .stats-band {
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            background: var(--surface);
            margin: 56px 0 0;
        }

        .stats-inner {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            divide-x: 1px solid var(--line);
        }

        .stat-item {
            padding: 28px 24px;
            border-right: 1px solid var(--line);
            text-align: center;
            animation: fade-up .5s ease both;
        }

        .stat-item:last-child {
            border-right: none;
        }

        .stat-num {
            font-family: "Sora", sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: var(--brand);
            display: block;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: .85rem;
            color: var(--muted);
        }

        @keyframes fade-up {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
            }
        }

        /* ─── SECTIONS ─── */
        .section {
            padding: 88px 0;
        }

        .section-tag {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--brand);
            margin-bottom: 12px;
        }

        .section h2 {
            font-family: "Sora", sans-serif;
            font-size: clamp(1.8rem, 3vw, 2.6rem);
            letter-spacing: -.8px;
            line-height: 1.1;
            margin-bottom: 14px;
        }

        .section-lead {
            color: var(--muted);
            font-size: 1.05rem;
            max-width: 54ch;
            line-height: 1.65;
        }

        .section-header {
            margin-bottom: 48px;
        }

        /* ─── FEATURES ─── */
        #features {
            background: var(--surface);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
            background: var(--line);
            border: 1px solid var(--line);
            border-radius: 20px;
            overflow: hidden;
        }

        .feature-card {
            background: var(--surface);
            padding: 32px 28px;
            transition: background .2s;
        }

        .feature-card:hover {
            background: #f7fffe;
        }

        .feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--brand-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 16px;
        }

        .feature-card h3 {
            font-family: "Sora", sans-serif;
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .feature-card p {
            font-size: .9rem;
            color: var(--muted);
            line-height: 1.6;
        }

        /* ─── ABOUT ─── */
        #about {
            background: var(--bg);
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 64px;
            align-items: center;
        }

        .about-img-wrap {
            position: relative;
        }

        .about-img-wrap img {
            width: 100%;
            height: 420px;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .12);
        }

        .about-img-card {
            position: absolute;
            bottom: -20px;
            right: -20px;
            background: var(--brand);
            color: #fff;
            border-radius: 16px;
            padding: 18px 22px;
            box-shadow: 0 12px 32px rgba(15, 118, 110, .35);
        }

        .about-img-card p {
            font-size: .82rem;
            opacity: .8;
            margin-bottom: 4px;
        }

        .about-img-card strong {
            font-family: "Sora", sans-serif;
            font-size: 1.2rem;
        }

        .about-content h2 {
            margin-bottom: 16px;
        }

        .about-content p {
            color: var(--muted);
            font-size: 1.0rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .about-contact {
            margin-top: 28px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
        }

        .about-contact h4 {
            font-family: "Sora", sans-serif;
            font-size: .95rem;
            margin-bottom: 14px;
        }

        .contact-row {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: .88rem;
            color: var(--muted);
            margin-bottom: 9px;
        }

        .contact-row span:first-child {
            font-size: 1rem;
        }

        .contact-row a {
            color: var(--brand);
            text-decoration: none;
            font-weight: 600;
        }

        .contact-row a:hover {
            text-decoration: underline;
        }

        .contact-divider {
            border: none;
            border-top: 1px solid var(--line);
            margin: 14px 0;
        }

        .team-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 4px;
        }

        .team-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--brand), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: .9rem;
            flex-shrink: 0;
        }

        .team-info strong {
            display: block;
            font-size: .88rem;
        }

        .team-info span {
            font-size: .78rem;
            color: var(--muted);
        }

        /* ─── PRICING ─── */
        #pricing {
            background: var(--ink);
        }

        #pricing .section-tag {
            color: #6ee7b7;
        }

        #pricing h2 {
            color: #fff;
        }

        #pricing .section-lead {
            color: #9ca3af;
        }

        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            align-items: start;
        }

        .price-card {
            background: rgba(255, 255, 255, .05);
            border: 1px solid rgba(255, 255, 255, .1);
            border-radius: 20px;
            padding: 32px 28px;
            transition: border-color .2s, transform .2s;
        }

        .price-card:hover {
            border-color: rgba(255, 255, 255, .25);
            transform: translateY(-3px);
        }

        .price-card.featured {
            background: var(--brand);
            border-color: var(--brand);
            position: relative;
        }

        .price-card.featured::before {
            content: "Most Popular";
            position: absolute;
            top: -13px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--accent);
            color: #fff;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
            padding: 4px 14px;
            border-radius: 999px;
        }

        .price-tier {
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, .55);
            margin-bottom: 10px;
        }

        .price-featured .price-tier {
            color: rgba(255, 255, 255, .7);
        }

        .price-amount {
            font-family: "Sora", sans-serif;
            font-size: 2.6rem;
            font-weight: 800;
            color: #fff;
            line-height: 1;
            margin-bottom: 4px;
        }

        .price-amount sup {
            font-size: 1.2rem;
            vertical-align: super;
        }

        .price-cadence {
            font-size: .82rem;
            color: rgba(255, 255, 255, .5);
            margin-bottom: 22px;
        }

        .price-desc {
            font-size: .9rem;
            color: rgba(255, 255, 255, .65);
            margin-bottom: 24px;
            line-height: 1.6;
        }

        .price-card.featured .price-desc {
            color: rgba(255, 255, 255, .8);
        }

        .price-features {
            list-style: none;
            margin-bottom: 28px;
        }

        .price-features li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            font-size: .88rem;
            color: rgba(255, 255, 255, .7);
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, .07);
        }

        .price-features li:last-child {
            border-bottom: none;
        }

        .price-features li::before {
            content: "✓";
            color: #6ee7b7;
            font-weight: 700;
            margin-top: 1px;
            flex-shrink: 0;
        }

        .price-card.featured .price-features li {
            color: rgba(255, 255, 255, .88);
        }

        .price-note {
            margin-top: 32px;
            text-align: center;
            font-size: .85rem;
            color: rgba(255, 255, 255, .45);
            max-width: 56ch;
            margin-left: auto;
            margin-right: auto;
        }

        .price-note a {
            color: #6ee7b7;
            text-decoration: none;
            font-weight: 600;
        }

        /* ─── SCHOOLS SHOWCASE ─── */
        #schools {
            background: var(--surface);
        }

        .showcase-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }

        .showcase-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--line);
            position: relative;
            group: true;
        }

        .showcase-card img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            display: block;
            transition: transform .4s ease;
        }

        .showcase-card:hover img {
            transform: scale(1.04);
        }

        .showcase-body {
            padding: 18px 20px;
            background: var(--surface);
        }

        .showcase-body h4 {
            font-family: "Sora", sans-serif;
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .showcase-body p {
            font-size: .88rem;
            color: var(--muted);
            line-height: 1.55;
        }

        /* ─── NEWS ─── */
        #news {
            background: var(--bg);
        }

        .news-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .news-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
            transition: box-shadow .2s;
        }

        .news-card:hover {
            box-shadow: 0 8px 28px rgba(0, 0, 0, .07);
        }

        .news-meta {
            font-size: .73rem;
            font-weight: 700;
            letter-spacing: .3px;
            text-transform: uppercase;
            color: var(--brand);
            margin-bottom: 10px;
        }

        .news-card h4 {
            font-size: .97rem;
            line-height: 1.4;
            margin-bottom: 14px;
        }

        .news-card a {
            font-size: .82rem;
            font-weight: 700;
            color: var(--brand-dark);
            text-decoration: none;
        }

        .news-card a:hover {
            text-decoration: underline;
        }

        /* ─── CTA BANNER ─── */
        .cta-banner {
            margin: 0 0 80px;
            border-radius: 24px;
            background: linear-gradient(130deg, var(--brand-dark) 0%, #0ea5a0 100%);
            padding: 60px 48px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            position: relative;
            overflow: hidden;
        }

        .cta-banner::before {
            content: "";
            position: absolute;
            right: -60px;
            top: -60px;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .06);
        }

        .cta-banner::after {
            content: "";
            position: absolute;
            right: 80px;
            bottom: -80px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .04);
        }

        .cta-text {
            max-width: 56ch;
            position: relative;
        }

        .cta-text h3 {
            font-family: "Sora", sans-serif;
            font-size: clamp(1.5rem, 2.5vw, 2.1rem);
            color: #fff;
            line-height: 1.18;
            margin-bottom: 10px;
        }

        .cta-text p {
            color: #a7f3d0;
            font-size: 1rem;
            line-height: 1.6;
        }

        .cta-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: flex-start;
            position: relative;
        }

        .cta-contact {
            font-size: .8rem;
            color: rgba(255, 255, 255, .6);
        }

        .cta-contact a {
            color: #a7f3d0;
            text-decoration: none;
            font-weight: 600;
        }

        /* ─── FOOTER ─── */
        footer {
            border-top: 1px solid var(--line);
            background: var(--surface);
            padding: 36px 0;
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .footer-logo {
            font-family: "Sora", sans-serif;
            font-weight: 800;
            font-size: 1.05rem;
        }

        .footer-logo span {
            color: var(--brand);
        }

        .footer-copy {
            font-size: .82rem;
            color: var(--muted);
        }

        .footer-copy a {
            color: var(--brand);
            text-decoration: none;
        }

        .footer-links {
            display: flex;
            gap: 22px;
            list-style: none;
        }

        .footer-links a {
            font-size: .83rem;
            color: var(--muted);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-links a:hover {
            color: var(--brand);
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 1000px) {
            .hero {
                grid-template-columns: 1fr;
                padding: 48px 0 40px;
            }

            .hero-lead {
                max-width: 60ch;
            }

            .about-grid {
                grid-template-columns: 1fr;
            }

            .about-img-wrap {
                display: none;
            }

            .pricing-grid {
                grid-template-columns: 1fr;
                max-width: 460px;
            }

            .stats-inner {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-item:nth-child(2) {
                border-right: none;
            }

            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .showcase-grid {
                grid-template-columns: 1fr;
            }

            .news-grid {
                grid-template-columns: 1fr;
            }

            .cta-banner {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 640px) {
            .nav-links {
                display: none;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .stats-inner {
                grid-template-columns: 1fr;
            }

            .stat-item {
                border-right: none;
                border-bottom: 1px solid var(--line);
            }

            .hero-img-grid {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: 140px 140px;
            }

            .cta-banner {
                padding: 36px 24px;
            }
        }
    </style>
</head>

<body>

    <!-- NAV -->
    <nav>
        <div class="container">
            <div class="nav-inner">
                <a href="#" class="logo">
                    Illimi<span class="logo-dot">.</span>
                    <span class="logo-by">by Codizium</span>
                </a>
                <ul class="nav-links">
                    <li><a href="#features">Features</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                    <li><a href="#about">About</a></li>
                    <li><a href="#schools">Schools</a></li>
                    <li><a href="#news">News</a></li>
                </ul>
                <div class="nav-actions">
                    <a href="{{ route('core.auth.login') }}" class="btn btn-ghost">Sign in</a>
                    <a href="#pricing" class="btn btn-primary">Get Started</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO -->
    <div class="container">
        <section class="hero">
            <div>
                <div class="hero-eyebrow">Nigeria-First Education Platform</div>
                <h1>Run Every School<br>from One <em>Intelligent</em><br>Platform</h1>
                <p class="hero-lead">
                    Illimi helps proprietors, administrators and bursars manage admissions, timetables, fees,
                    results, CBT and payroll across multiple campuses — from a single unified dashboard.
                </p>
                <div class="hero-actions">
                    <a href="#pricing" class="btn btn-primary btn-lg">View Pricing →</a>
                    <a href="#features" class="btn btn-ghost btn-lg">Explore Features</a>
                </div>
            </div>
            <div class="hero-visual">
                <div class="hero-img-grid" aria-label="Northern Nigeria school images">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/A_primary_school_in_Kano_state_of_Nigeria.jpg"
                        alt="Primary school, Kano State">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Alnasry_basic_school_Kano_state.jpg"
                        alt="Alnasry Basic School, Kano">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/LGEA_Primary_school%2C_Sabon_Tasha%2C_Kaduna%2C_Nigeria_01.jpg"
                        alt="LGEA Primary School, Kaduna">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Girls_Government_Secondary_Schools_Kaduna.jpg"
                        alt="Girls Secondary School, Kaduna">
                </div>
                <div class="hero-badge">
                    <span>🏫</span>
                    <div><strong>150+</strong> Schools managed across one account</div>
                </div>
            </div>
        </section>
    </div>

    <!-- STATS BAND -->
    <div class="stats-band">
        <div class="container">
            <div class="stats-inner">
                <div class="stat-item">
                    <span class="stat-num">150+</span>
                    <span class="stat-label">Schools on one dashboard</span>
                </div>
                <div class="stat-item">
                    <span class="stat-num">99.9%</span>
                    <span class="stat-label">Cloud uptime for academic ops</span>
                </div>
                <div class="stat-item">
                    <span class="stat-num">60%</span>
                    <span class="stat-label">Faster fee reconciliation</span>
                </div>
                <div class="stat-item">
                    <span class="stat-num">24/7</span>
                    <span class="stat-label">Real-time access for owners</span>
                </div>
            </div>
        </div>
    </div>

    <!-- FEATURES -->
    <section class="section" id="features">
        <div class="container">
            <div class="section-header">
                <div class="section-tag">Platform Capabilities</div>
                <h2>Everything a Modern School Needs</h2>
                <p class="section-lead">From a single nursery to a nationwide education group — standardize workflows,
                    visibility and compliance across all campuses.</p>
            </div>
            <div class="features-grid">
                <article class="feature-card">
                    <div class="feature-icon">🏛️</div>
                    <h3>Multi-Tenant School Control</h3>
                    <p>Create and manage multiple schools, branches and departments with granular role-based access per
                        organization.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">💳</div>
                    <h3>Finance & Fee Intelligence</h3>
                    <p>Automate fee collection, receipts, outstanding balances and analytics with reconciliation-ready
                        financial reporting.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">📋</div>
                    <h3>Attendance & Timetables</h3>
                    <p>Digitize class attendance, exam sessions, smart timetabling and parent alerts from one unified
                        backend.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Result Management & Transcripts</h3>
                    <p>Advanced result entry, CGPA computations, auto-generated transcripts and result publication
                        workflows.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">🖥️</div>
                    <h3>Integrated CBT & Question Bank</h3>
                    <p>Conduct computer-based tests with a structured question bank, auto-marking, and detailed
                        performance analytics.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>HR & Staff Payroll</h3>
                    <p>Track staff records, leave management, salary processing and departmental approvals without
                        spreadsheet dependency.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3>Real-Time Communication</h3>
                    <p>Deliver notices, report cards and performance summaries to parents, staff and students in
                        real-time.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Security, Compliance & Audit</h3>
                    <p>Enhanced access control, comprehensive audit trails and compliance reporting to protect your
                        institutional data.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">🇳🇬</div>
                    <h3>Nigeria-First Infrastructure</h3>
                    <p>Built for local realities — from multi-campus administration in the North to practical
                        WAEC-aligned reporting.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- PRICING -->
    <section class="section" id="pricing">
        <div class="container">
            <div class="section-header">
                <div class="section-tag">Upgrade Investment</div>
                <h2>Simple, Transparent Pricing</h2>
                <p class="section-lead">One plan covers everything. Scale from one campus to a nationwide group without
                    surprises.</p>
            </div>
            <div class="pricing-grid">
                <!-- Starter -->
                <div class="price-card">
                    <div class="price-tier">Starter</div>
                    <div class="price-amount"><sup>₦</sup>100,000</div>
                    <div class="price-cadence">per term · single campus</div>
                    <p class="price-desc">For smaller schools getting started with digital school management.</p>
                    <ul class="price-features">
                        <li>Student & staff management</li>
                        <li>Fee processing & receipts</li>
                        <li>Attendance tracking</li>
                        <li>Basic result management</li>
                        <li>Parent SMS notifications</li>
                        <li>Email support</li>
                    </ul>
                    <a href="mailto:hello.codizium@gmail.com?subject=Illimi%20Starter%20Plan" class="btn btn-ghost"
                        style="width:100%;justify-content:center;">Contact Us</a>
                </div>

                <!-- Standard (featured) -->
                <div class="price-card featured">
                    <div class="price-tier">Standard</div>
                    <div class="price-amount"><sup>₦</sup>150,000</div>
                    <div class="price-cadence">per term · recommended</div>
                    <p class="price-desc">Complete suite for schools ready to modernize all operations end-to-end.</p>
                    <ul class="price-features">
                        <li>Everything in Starter</li>
                        <li>CBT & question bank</li>
                        <li>Transcript generation</li>
                        <li>Timetable management</li>
                        <li>HR & payroll module</li>
                        <li>Audit trails & compliance</li>
                        <li>Real-time communication hub</li>
                        <li>Dedicated onboarding support</li>
                    </ul>
                    <a href="mailto:hello.codizium@gmail.com?subject=Illimi%20Standard%20Plan" class="btn btn-white"
                        style="width:100%;justify-content:center;">Start Upgrade →</a>
                </div>

                <!-- Enterprise -->
                <div class="price-card">
                    <div class="price-tier">Multi-Campus</div>
                    <div class="price-amount" style="font-size:1.9rem;">Custom</div>
                    <div class="price-cadence">per term · 3+ campuses</div>
                    <p class="price-desc">Tailored for education groups managing multiple branches or schools across
                        states.</p>
                    <ul class="price-features">
                        <li>Everything in Standard</li>
                        <li>Unlimited school branches</li>
                        <li>Group-level analytics</li>
                        <li>Custom integrations & API</li>
                        <li>Dedicated account manager</li>
                        <li>On-site training & migration</li>
                        <li>Priority SLA support</li>
                    </ul>
                    <a href="mailto:hello.codizium@gmail.com?subject=Illimi%20Multi-Campus%20Enquiry"
                        class="btn btn-ghost" style="width:100%;justify-content:center;">Enquire Now</a>
                </div>
            </div>
            <p class="price-note">Pricing is reviewable based on scope and operational requirements. We recommend a
                structured migration approach to ensure a smooth transition. <a
                    href="mailto:hello.codizium@gmail.com">Contact us</a> to arrange a live demonstration.</p>
        </div>
    </section>

    <!-- ABOUT -->
    <section class="section" id="about">
        <div class="container">
            <div class="about-grid">
                <div class="about-img-wrap">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Kaduna_Capital_School_01.jpg"
                        alt="Kaduna school environment">
                    {{-- <div class="about-img-card">
                        <p>Registered in Nigeria</p>
                        <strong>RC-9248286</strong>
                    </div> --}}
                </div>
                <div class="about-content">
                    <div class="section-tag">About Codizium</div>
                    <h2>Built by Educators & Engineers, for Nigerian Schools</h2>
                    <p>Codizium Integrated Services is a Nigerian technology company committed to transforming how
                        schools operate across the country. We build practical, future-ready digital tools rooted in the
                        realities of Nigerian education — from rural primary schools in the North to urban secondary
                        institutions across all states.</p>
                    <p>Illimi — meaning <em>brilliance</em> — is our flagship education management suite, designed to
                        eliminate paperwork, improve financial accountability, and give every stakeholder real-time
                        visibility into school operations.</p>
                    <p>We believe inclusive education, where learning opportunities serve both boys and girls equally,
                        is the foundation of a prosperous Nigeria.</p>

                    <div class="about-contact">
                        <h4>📍 Get in Touch</h4>
                        <div class="contact-row"><span>🏢</span><span>Bukuru Low-Cost, Jos, Plateau State,
                                Nigeria</span></div>
                        <div class="contact-row"><span>📞</span><span>Office: <a href="tel:+2348023922707">+234 802
                                    392 2707</a></span></div>
                        <div class="contact-row"><span>✉️</span><span><a
                                    href="mailto:hello.codizium@gmail.com">hello.codizium@gmail.com</a></span></div>
                        <div class="contact-row"><span>🌐</span><span><a href="https://codizium.ng" target="_blank"
                                    rel="noopener">codizium.ng</a></span></div>

                    </div>
                </div>
            </div>
        </div>
        </div>
    </section>

    <!-- SCHOOLS SHOWCASE -->
    <section class="section" id="schools">
        <div class="container">
            <div class="section-header">
                <div class="section-tag">Northern Nigeria Context</div>
                <h2>Built for the Communities We Serve</h2>
                <p class="section-lead">Real school environments from Kano and Kaduna, aligned with the operational
                    realities this platform is designed to address.</p>
            </div>
            <div class="showcase-grid">
                <article class="showcase-card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Kaduna_Capital_School_01.jpg"
                        alt="Kaduna State secondary school">
                    <div class="showcase-body">
                        <h4>Kaduna Secondary School Operations</h4>
                        <p>Coordinate admissions, timetables and staff workflows with visibility from headquarters to
                            each campus.</p>
                    </div>
                </article>
                <article class="showcase-card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Andal_academy_science_academy_kano.jpg"
                        alt="School in Kano State">
                    <div class="showcase-body">
                        <h4>Kano School Growth Stack</h4>
                        <p>Scale from one school to multiple branches while preserving policy consistency and financial
                            control.</p>
                    </div>
                </article>
                <article class="showcase-card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Reaching_out_of_school_children,_Kaduna_State_04.jpg"
                        alt="Out-of-school children outreach, Kaduna">
                    <div class="showcase-body">
                        <h4>Kaduna Re-enrollment Tracking</h4>
                        <p>Track interventions that bring out-of-school boys and girls back into classrooms with
                            measurable outcomes.</p>
                    </div>
                </article>
                <article class="showcase-card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Two_Children_going_to_school.jpg"
                        alt="Two children going to school in Nigeria">
                    <div class="showcase-body">
                        <h4>Education for Every Child</h4>
                        <p>Design systems that support safe, consistent school journeys and long-term student retention
                            for all learners.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- NEWS -->
    <section class="section" id="news">
        <div class="container">
            <div class="section-header">
                <div class="section-tag">Education Headlines</div>
                <h2>Shaping School Operations in Nigeria</h2>
                <p class="section-lead">Current news and field updates from across the country.</p>
            </div>
            <div class="news-grid">
                <article class="news-card">
                    <div class="news-meta">AP News · Nov 17, 2025</div>
                    <h4>Gunmen abduct 25 girls from a high school in northwestern Nigeria</h4>
                    <a href="https://apnews.com/article/9d288758bf1a57f3390c962f0a68596b" target="_blank"
                        rel="noopener">Read source →</a>
                </article>
                <article class="news-card">
                    <div class="news-meta">ThisDay · Aug 1, 2025</div>
                    <h4>UNICEF equips 95,556 Katsina girls and boys with financial literacy and life skills</h4>
                    <a href="https://www.thisdaylive.com/2025/08/01/unicef-equips-95556-katsina-girls-boys-with-financial-literacy-skills/"
                        target="_blank" rel="noopener">Read source →</a>
                </article>
                <article class="news-card">
                    <div class="news-meta">The Guardian · Dec 15, 2025</div>
                    <h4>Enugu earmarks N30 billion for school feeding programme in 2026</h4>
                    <a href="https://guardian.ng/news/enugu-earmarks-n30-billion-for-school-feeding-in-2026/"
                        target="_blank" rel="noopener">Read source →</a>
                </article>
            </div>
        </div>
    </section>

    <!-- CTA BANNER -->
    <div class="container">
        <div class="cta-banner">
            <div class="cta-text">
                <h3>Ready to unify your schools under one operating system?</h3>
                <p>Start with one campus, scale to many. Illimi gives your team a single source of truth for every
                    aspect of school administration — from admissions to payroll.</p>
            </div>
            <div class="cta-actions">
                <a href="mailto:hello.codizium@gmail.com?subject=Illimi%20Demo%20Request"
                    class="btn btn-white btn-lg">Request a Live Demo →</a>
                <div class="cta-contact">
                    Or call us: <a href="tel:+2348023922707">+234 802 392 2707</a>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-inner">
                <div>
                    <div class="footer-logo">Illimi<span>.</span> <span
                            style="font-weight:400;color:var(--muted);font-size:.8rem;">by Codizium</span></div>
                    <div class="footer-copy" style="margin-top:6px;">Bukuru Low-Cost, Jos, Plateau · <a
                            href="https://codizium.ng">codizium.ng</a></div>
                </div>
                <ul class="footer-links">
                    <li><a href="#features">Features</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                    <li><a href="#about">About</a></li>
                    <li><a href="#schools">Schools</a></li>
                    <li><a href="mailto:hello.codizium@gmail.com">Contact</a></li>
                </ul>
            </div>
        </div>
    </footer>

</body>

</html>
