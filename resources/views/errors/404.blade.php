<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Page Not Found | Archer Chess Academy</title>
    <link rel="icon" href="{{ asset('frontend/tcul_img/home/archer_favicon.png') }}" type="image/png">
    <style>
        :root {
            --ink: #17223b;
            --muted: #667085;
            --purple: #6f45e8;
            --purple-dark: #5430c7;
            --yellow: #ffc93c;
            --mint: #42b9a7;
            --surface: #fffdf7;
        }

        * { box-sizing: border-box; }
        html, body { min-height: 100%; margin: 0; }

        body {
            color: var(--ink);
            background:
                radial-gradient(circle at 8% 20%, rgba(255, 201, 60, .22) 0 7rem, transparent 7.1rem),
                radial-gradient(circle at 92% 84%, rgba(66, 185, 167, .18) 0 9rem, transparent 9.1rem),
                var(--surface);
            font-family: Nunito, "Segoe UI", Arial, sans-serif;
        }

        .page-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .site-header {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;
            padding: 24px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand img {
            display: block;
            width: 184px;
            max-width: 44vw;
            height: auto;
        }

        .header-link {
            color: var(--ink);
            font-size: 15px;
            font-weight: 800;
            text-decoration: none;
            transition: color .2s ease;
        }

        .header-link:hover, .header-link:focus-visible { color: var(--purple); }

        main {
            width: min(1180px, calc(100% - 40px));
            margin: auto;
            padding: 42px 0 72px;
            display: grid;
            grid-template-columns: minmax(0, .9fr) minmax(360px, 1.1fr);
            align-items: center;
            gap: clamp(36px, 7vw, 92px);
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            color: var(--purple);
            font-size: 14px;
            font-weight: 900;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            width: 34px;
            height: 4px;
            border-radius: 99px;
            background: var(--yellow);
            content: "";
        }

        h1 {
            max-width: 620px;
            margin: 0;
            font-size: clamp(42px, 6vw, 74px);
            line-height: 1.02;
            letter-spacing: -.045em;
        }

        .copy p {
            max-width: 560px;
            margin: 24px 0 32px;
            color: var(--muted);
            font-size: clamp(17px, 2vw, 20px);
            line-height: 1.65;
        }

        .actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
        }

        .button {
            min-height: 52px;
            padding: 0 24px;
            border: 2px solid transparent;
            border-radius: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #fff;
            background: var(--purple);
            box-shadow: 0 8px 0 var(--purple-dark);
            font-size: 16px;
            font-weight: 900;
            text-decoration: none;
            transform: translateY(0);
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .button:hover, .button:focus-visible {
            background: var(--purple-dark);
            box-shadow: 0 5px 0 #3d1fa0;
            transform: translateY(3px);
        }

        .button.secondary {
            color: var(--ink);
            border-color: #e9e5da;
            background: #fff;
            box-shadow: none;
        }

        .button.secondary:hover, .button.secondary:focus-visible {
            color: var(--purple);
            border-color: var(--purple);
            background: #fff;
            transform: none;
        }

        .illustration { position: relative; }

        .illustration::before, .illustration::after {
            position: absolute;
            border-radius: 50%;
            content: "";
        }

        .illustration::before {
            top: 2%;
            right: 6%;
            width: 38px;
            height: 38px;
            background: var(--yellow);
        }

        .illustration::after {
            bottom: 8%;
            left: 3%;
            width: 22px;
            height: 22px;
            background: var(--mint);
        }

        .illustration img {
            position: relative;
            z-index: 1;
            display: block;
            width: 100%;
            height: auto;
            filter: drop-shadow(0 24px 24px rgba(23, 34, 59, .08));
        }

        .site-footer {
            padding: 20px;
            color: #7c8495;
            font-size: 14px;
            text-align: center;
        }

        @media (max-width: 820px) {
            .site-header { padding-top: 18px; }
            main { padding-top: 28px; grid-template-columns: 1fr; text-align: center; }
            .copy { display: flex; flex-direction: column; align-items: center; }
            .illustration { width: min(620px, 100%); margin: 0 auto; order: -1; }
            .illustration img { max-height: 340px; object-fit: contain; }
            .eyebrow { margin-bottom: 12px; }
        }

        @media (max-width: 480px) {
            .site-header, main { width: min(100% - 28px, 1180px); }
            .header-link { display: none; }
            main { gap: 24px; padding-bottom: 44px; }
            .actions, .button { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition: none !important; }
        }
    </style>
</head>

<body>
    <div class="page-shell">
        <header class="site-header">
            <a class="brand" href="{{ url('/') }}" aria-label="Archer Chess Academy home">
                <img src="{{ asset('frontend1/tcul-img/img/archer-new-logo.png') }}" alt="Archer Chess Academy">
            </a>
            <a class="header-link" href="{{ url('/contact') }}">Need help? Contact us</a>
        </header>

        <main>
            <section class="copy" aria-labelledby="page-title">
                <span class="eyebrow">Error 404</span>
                <h1 id="page-title">Oops! This move went off the board.</h1>
                <p>
                    We could not find the page you were looking for. It may have moved, or the address may be incorrect.
                    Let&rsquo;s get you back into the game.
                </p>
                <div class="actions">
                    <a class="button" href="{{ url('/') }}">
                        <span>Return to homepage</span>
                        <span aria-hidden="true">&#8594;</span>
                    </a>
                    <a class="button secondary" href="javascript:history.back()">Go back</a>
                </div>
            </section>

            <div class="illustration" aria-hidden="true">
                <img src="{{ asset('frontend1/assets/images/thumbs/404-img1.png') }}" alt="">
            </div>
        </main>

        <footer class="site-footer">
            &copy; {{ date('Y') }} Archer Chess Academy. All rights reserved.
        </footer>
    </div>
</body>

</html>
