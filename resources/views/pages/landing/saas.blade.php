<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description"
        content="Illimi is a Nigeria-first multi-school management platform for admissions, fees, attendance, HR and analytics.">
    <title>Illimi | Open School Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Manrope:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --bg: #f8f7f2;
            --surface: #ffffff;
            --ink: #1f2937;
            --muted: #5b6472;
            --brand: #0f766e;
            --brand-dark: #115e59;
            --accent: #f59e0b;
            --line: #d8dee7;
            --radius: 18px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Manrope", "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                radial-gradient(1200px 600px at 10% -10%, #d1fae5 0%, transparent 65%),
                radial-gradient(900px 500px at 110% 0%, #fde68a 0%, transparent 55%),
                var(--bg);
        }

        .container {
            width: min(1160px, 92%);
            margin: 0 auto;
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 22px 0;
        }

        .logo {
            font-family: "Sora", sans-serif;
            font-size: 1.2rem;
            font-weight: 800;
            letter-spacing: .2px;
        }

        .logo span {
            color: var(--brand);
        }

        .nav a {
            text-decoration: none;
            color: var(--ink);
            font-weight: 600;
        }

        .btn {
            border: 0;
            border-radius: 12px;
            background: var(--brand);
            color: #fff;
            padding: 11px 16px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: transform .2s ease, background .2s ease;
        }

        .btn:hover {
            background: var(--brand-dark);
            transform: translateY(-1px);
        }

        .btn.alt {
            background: #fff;
            color: var(--ink);
            border: 1px solid var(--line);
        }

        .hero {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 34px;
            align-items: center;
            padding: 24px 0 44px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            border: 1px solid #a7f3d0;
            background: #ecfdf5;
            color: #065f46;
            font-size: .82rem;
            font-weight: 700;
        }

        h1 {
            margin: 14px 0 12px;
            font-family: "Sora", sans-serif;
            font-size: clamp(2rem, 4vw, 3.3rem);
            line-height: 1.08;
            letter-spacing: -1.1px;
        }

        .lead {
            color: var(--muted);
            font-size: 1.06rem;
            max-width: 52ch;
            line-height: 1.6;
        }

        .hero-cta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .hero-grid img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 14px;
            border: 1px solid rgba(15, 118, 110, 0.12);
            box-shadow: 0 8px 18px rgba(18, 32, 58, 0.08);
            animation: rise .55s ease both;
        }

        .hero-grid img:nth-child(2) {
            animation-delay: .08s;
        }

        .hero-grid img:nth-child(3) {
            animation-delay: .16s;
        }

        .hero-grid img:nth-child(4) {
            animation-delay: .24s;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin: 8px 0 42px;
        }

        .stat {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 16px;
        }

        .stat b {
            display: block;
            font-family: "Sora", sans-serif;
            font-size: 1.2rem;
            margin-bottom: 6px;
        }

        .stat span {
            color: var(--muted);
            font-size: .92rem;
        }

        .section {
            padding: 28px 0 54px;
        }

        .section h2 {
            font-family: "Sora", sans-serif;
            font-size: clamp(1.5rem, 2.4vw, 2.2rem);
            margin: 0 0 10px;
        }

        .section p {
            color: var(--muted);
            margin: 0;
        }

        .features {
            margin-top: 20px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .feature {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 16px;
        }

        .feature h3 {
            margin: 0 0 8px;
            font-size: 1rem;
        }

        .feature p {
            font-size: .93rem;
        }

        .showcase {
            margin-top: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .showcase .card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
        }

        .showcase img {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }

        .showcase .copy {
            padding: 14px;
        }

        .showcase h4 {
            margin: 0 0 6px;
            font-size: 1.03rem;
        }

        .showcase p {
            font-size: .92rem;
        }

        .news-grid {
            margin-top: 18px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .news-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 15px;
        }

        .news-card .meta {
            color: #6b7280;
            font-size: .78rem;
            margin-bottom: 8px;
            font-weight: 700;
            letter-spacing: .2px;
        }

        .news-card h4 {
            margin: 0 0 8px;
            font-size: .98rem;
            line-height: 1.35;
        }

        .news-card a {
            color: var(--brand-dark);
            text-decoration: none;
            font-weight: 700;
            font-size: .86rem;
        }

        .cta {
            margin: 24px 0 64px;
            background: linear-gradient(130deg, #0f766e, #0ea5a0);
            color: #fff;
            border-radius: var(--radius);
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .cta h3 {
            margin: 0 0 8px;
            font-family: "Sora", sans-serif;
            font-size: clamp(1.3rem, 2.2vw, 1.9rem);
        }

        .cta p {
            margin: 0;
            color: #d1fae5;
            max-width: 48ch;
        }

        .cta .btn {
            background: #fff;
            color: #115e59;
        }

        footer {
            padding: 18px 0 38px;
            color: #6b7280;
            font-size: .88rem;
            text-align: center;
        }

        @keyframes rise {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 980px) {
            .hero {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr 1fr;
            }

            .features {
                grid-template-columns: 1fr 1fr;
            }

            .showcase {
                grid-template-columns: 1fr;
            }

            .news-grid {
                grid-template-columns: 1fr;
            }

            .cta {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 640px) {

            .stats,
            .features {
                grid-template-columns: 1fr;
            }

            .hero-grid {
                grid-template-columns: 1fr;
            }

            .hero-grid img {
                height: 210px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <nav class="nav">
            <div class="logo">Illimi<span>.</span></div>
            <div style="display:flex; gap:10px; align-items:center;">
                <a href="#features">Features</a>
                <a href="#schools">Schools</a>
                <a href="#news">News</a>
                <a class="btn alt" href="{{ route('core.auth.login') }}">Sign in</a>
                {{-- <a class="btn" href="{{ route('platform-manager.onboarding') }}">Start free</a> --}}
            </div>
        </nav>

        <section class="hero">
            <div>
                <div class="badge">Built for Nigeria • school </div>
                <h1>Run Every School Campus from One Intelligent Platform</h1>
                <p class="lead">
                    Illimi helps proprietors, administrators and bursars manage admissions, timetables, attendance,
                    fees, staff payroll and parent communication across multiple schools from a single dashboard.
                </p>
                <p class="lead"><strong>Illimi means brilliance.</strong> We build for inclusive education where
                    learning opportunities serve both boys and girls equally.</p>
                <div class="hero-cta">
                    {{-- <a class="btn" href="{{ route('platform-manager.onboarding') }}">Launch Your School
                        Stack</a> --}}
                    <a class="btn alt" href="#schools">See Northern School Stories</a>
                </div>
            </div>
            <div class="hero-grid" aria-label="Northern Nigeria school images">
                <img src="https://commons.wikimedia.org/wiki/Special:FilePath/A_primary_school_in_Kano_state_of_Nigeria.jpg"
                    alt="Primary school in Kano State, Nigeria">
                <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Alnasry_basic_school_Kano_state.jpg"
                    alt="Alnasry basic school in Kano State">
                <img src="https://commons.wikimedia.org/wiki/Special:FilePath/LGEA_Primary_school%2C_Sabon_Tasha%2C_Kaduna%2C_Nigeria_01.jpg"
                    alt="LGEA Primary School, Sabon Tasha, Kaduna">
                <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Girls_Government_Secondary_Schools_Kaduna.jpg"
                    alt="Girls Government Secondary School, Kaduna">
            </div>
        </section>

        <section class="stats">
            <div class="stat"><b>150+</b><span>Schools managed across one account</span></div>
            <div class="stat"><b>99.9%</b><span>Cloud uptime for academic operations</span></div>
            <div class="stat"><b>60%</b><span>Faster fee reconciliation cycles</span></div>
            <div class="stat"><b>24/7</b><span>Realtime access for school owners</span></div>
        </section>

        <section class="section" id="features">
            <h2>Everything Multi-School Ops Needs</h2>
            <p>From a single nursery to a nationwide education group, standardize workflows and visibility across all
                campuses.</p>
            <div class="features">
                <article class="feature">
                    <h3>Multi-Tenant School Control</h3>
                    <p>Create and manage multiple schools, branches and departments with role-based access controls per
                        organization.</p>
                </article>
                <article class="feature">
                    <h3>Finance & Fee Intelligence</h3>
                    <p>Automate fee collection, receipts, balances and outstanding analytics with reconciliation-ready
                        reporting.</p>
                </article>
                <article class="feature">
                    <h3>Attendance & Academic Workflow</h3>
                    <p>Digitize class attendance, exam sessions, result publishing and parent alerts from one backend.
                    </p>
                </article>
                <article class="feature">
                    <h3>HR & Payroll</h3>
                    <p>Track staff records, leave, salaries and departmental approvals without spreadsheet dependency.
                    </p>
                </article>
                <article class="feature">
                    <h3>Parent & Guardian Communication</h3>
                    <p>Deliver notices, school updates and performance summaries to guardians in real-time.</p>
                </article>
                <article class="feature">
                    <h3>Nigeria-First Infrastructure</h3>
                    <p>Built for local school operational realities, from multi-campus administration to practical
                        reporting needs.</p>
                </article>
            </div>
        </section>

        <section class="section" id="news">
            <h2>Real Education Headlines</h2>
            <p>Current news and field updates shaping school operations across Nigeria.</p>
            <div class="news-grid">
                <article class="news-card">
                    <div class="meta">AP News • Nov 17, 2025</div>
                    <h4>Gunmen abduct 25 girls from a high school in northwestern Nigeria</h4>
                    <a href="https://apnews.com/article/9d288758bf1a57f3390c962f0a68596b" target="_blank"
                        rel="noopener">Read source</a>
                </article>
                <article class="news-card">
                    <div class="meta">ThisDay • Aug 1, 2025</div>
                    <h4>UNICEF equips 95,556 Katsina girls and boys with financial literacy and skills</h4>
                    <a href="https://www.thisdaylive.com/2025/08/01/unicef-equips-95556-katsina-girls-boys-with-financial-literacy-skills/"
                        target="_blank" rel="noopener">Read source</a>
                </article>
                <article class="news-card">
                    <div class="meta">The Guardian • Dec 15, 2025</div>
                    <h4>Enugu earmarks N30 billion for school feeding in 2026</h4>
                    <a href="https://guardian.ng/news/enugu-earmarks-n30-billion-for-school-feeding-in-2026/"
                        target="_blank" rel="noopener">Read source</a>
                </article>
            </div>
        </section>

        <section class="section" id="schools">
            <h2>Northern Nigeria School Context</h2>
            <p>Showcasing real school environments from Kano and Kaduna, aligned with the communities this platform is
                designed to serve.</p>
            <div class="showcase">
                <article class="card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Kaduna_Capital_School_01.jpg"
                        alt="Kaduna State secondary school environment">
                    <div class="copy">
                        <h4>Kaduna Secondary School Operations</h4>
                        <p>Coordinate admissions, timetables and staff workflows with visibility from headquarters to
                            each campus.</p>
                    </div>
                </article>
                <article class="card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Andal_academy_science_academy_kano.jpg"
                        alt="School in Kano State">
                    <div class="copy">
                        <h4>Kano School Growth Stack</h4>
                        <p>Scale from one school to multiple branches while preserving policy consistency and financial
                            control.</p>
                    </div>
                </article>
                <article class="card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Reaching_out_of_school_children,_Kaduna_State_04.jpg"
                        alt="Out-of-school children outreach in Kaduna State">
                    <div class="copy">
                        <h4>Kaduna Re-enrollment Focus</h4>
                        <p>Track interventions that bring out-of-school boys and girls back into classrooms with
                            measurable outcomes.</p>
                    </div>
                </article>
                <article class="card">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Two_Children_going_to_school.jpg"
                        alt="Two children going to school in Nigeria">
                    <div class="copy">
                        <h4>Education for Every Child</h4>
                        <p>Design systems that support safe, consistent school journeys and long-term retention for all
                            students.</p>
                    </div>
                </article>
            </div>
        </section>

        <section class="cta">
            <div>
                <h3>Ready to unify your schools under one operating system?</h3>
                <p>Start with one campus, then scale to many. Illimi gives your team a single source of truth for school
                    administration.</p>
            </div>
            {{-- <a class="btn" href="{{ route('platform-manager.onboarding') }}">Create Account</a> --}}
        </section>

        <footer>
            Illimi • Brilliance in Multi-School Management for Nigeria
        </footer>
    </div>
</body>

</html>
