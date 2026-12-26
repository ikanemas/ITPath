<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#111D5E">
        <meta name="description" content="Connect your interests to a world of IT possibilities. Discover yourself, take the RIASEC assessment, and explore your career direction with ITPath.">
        <title>ITPath — A world of possibilities</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
        <link rel="preload" href="{{ asset('earth-natural.png') }}" as="image" fetchpriority="high">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="welcome-page" data-welcome-page>
        <a class="welcome-skip-link" href="#journey">Skip to how it works</a>

        <header class="welcome-header">
            <a class="welcome-brand" href="{{ url('/') }}" aria-label="ITPath home">
                <svg class="welcome-brand-mark" width="30" height="32" viewBox="0 0 30 32" fill="none" aria-hidden="true">
                    <path d="M6 25V16L23 7M6 16L23 25" stroke="currentColor" stroke-width="2"/>
                    <circle cx="6" cy="26" r="4" fill="currentColor"/>
                    <circle cx="6" cy="15" r="4" fill="currentColor"/>
                    <circle cx="23" cy="6" r="4" fill="currentColor"/>
                    <circle cx="23" cy="26" r="4" fill="currentColor"/>
                </svg>
                <span>IT<span class="welcome-brand-light">Path</span><span class="welcome-brand-period">.</span></span>
            </a>
            <nav class="welcome-nav" aria-label="Main navigation">
                <a class="welcome-nav-link" href="#journey">How it works</a>
                <button class="welcome-motion-button" type="button" data-motion-toggle aria-label="Pause signal animation" aria-pressed="false" title="Pause signal animation" hidden>
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path data-pause-icon d="M5 3V13M11 3V13" stroke="currentColor" stroke-width="2"/>
                        <path data-play-icon d="M5 3L12 8L5 13V3Z" fill="currentColor" hidden/>
                    </svg>
                </button>
                @auth
                    <a class="welcome-nav-link welcome-login" href="{{ route('dashboard') }}">My dashboard</a>
                    <a class="welcome-button welcome-button-small" href="{{ route('dashboard') }}">Continue your journey <span aria-hidden="true">↗</span></a>
                @else
                    <a class="welcome-nav-link welcome-login" href="{{ route('login') }}">Log in</a>
                    <a class="welcome-button welcome-button-small" href="{{ route('register') }}">Find your path <span aria-hidden="true">↗</span></a>
                @endauth
            </nav>
        </header>

        <main>
            <div class="welcome-experience" data-welcome-experience>
                <div class="earth-stage" aria-hidden="true">
                    <div class="earth-positioner" data-earth-positioner>
                        <div class="earth-orbit earth-orbit-one"></div>
                        <div class="earth-orbit earth-orbit-two"></div>
                        <div class="earth-frame" data-earth-frame>
                            <div class="earth-atmosphere"></div>
                            <img class="earth-image" src="{{ asset('earth-natural.png') }}" alt="" width="1254" height="1254" fetchpriority="high" draggable="false">
                            <canvas class="earth-signals" data-earth-signals width="900" height="900"></canvas>
                        </div>
                        <div class="earth-label earth-label-one"><span></span>Curiosity</div>
                        <div class="earth-label earth-label-two"><span></span>Creativity</div>
                        <div class="earth-label earth-label-three"><span></span>Possibility</div>
                        <div class="earth-coordinate">CONNECTED BY POSSIBILITY</div>
                    </div>
                </div>

                <section class="welcome-hero" aria-labelledby="welcome-heading">
                    <div class="welcome-hero-copy">
                        <p class="welcome-eyebrow"><span class="welcome-status-dot"></span> YOUR FUTURE, CONNECTED</p>
                        <h1 id="welcome-heading">A world of<br>possibilities.<br><span>A path that's yours.</span></h1>
                        <p class="welcome-hero-description">There’s a place for your curiosity in tech.<br>Let’s find where it could take you.</p>
                        <a class="welcome-text-link" href="#journey">Explore your possibilities <span class="welcome-round-arrow" aria-hidden="true">↓</span></a>
                    </div>
                    <div class="welcome-hero-bottom">
                        <a class="welcome-scroll-cue" href="#journey"><span class="welcome-scroll-line" aria-hidden="true"></span>SCROLL TO FIND YOUR DIRECTION</a>
                        <p>One connection can<br>change your direction.</p>
                        <span class="welcome-section-index" aria-hidden="true">01 — 04</span>
                    </div>
                </section>

                <section class="welcome-journey" id="journey" aria-label="Your path in three steps" data-welcome-journey>
                    <div class="welcome-journey-stage">
                        <div class="welcome-journey-intro">
                            <p class="welcome-eyebrow">A LITTLE CURIOSITY. A NEW DIRECTION.</p>
                            <span class="welcome-journey-line" aria-hidden="true"></span>
                        </div>
                        <div class="welcome-journey-panels">
                            <article class="welcome-journey-panel" id="discover" data-journey-panel>
                                <p class="welcome-step-label"><span>01</span> THE CONNECTION STARTS WITH YOU</p>
                                <h2>Discover<br><em>yourself.</em></h2>
                                <p class="welcome-step-description">The things you enjoy are signals. Explore your interests, what sparks your curiosity, and the kind of work that feels like you.</p>
                                <div class="welcome-interest-words" aria-label="Examples of interests"><span>Creating</span><span>Investigating</span><span>Connecting</span></div>
                                <a class="welcome-text-link" href="#take-assessment" data-step-link="1">Follow your curiosity <span aria-hidden="true">↗</span></a>
                            </article>
                            <article class="welcome-journey-panel" id="take-assessment" data-journey-panel>
                                <p class="welcome-step-label"><span>02</span> TURN YOUR INTERESTS INTO INSIGHT</p>
                                <h2>Take the<br><em>assessment.</em></h2>
                                <p class="welcome-step-description">Tell us which activities you enjoy. The RIASEC interest assessment connects your responses across six interest areas to help you see your direction more clearly.</p>
                                <p class="welcome-step-note"><span aria-hidden="true">✳</span> No right or wrong answers. Just your interests.</p>
                                @auth
                                    <form method="POST" action="{{ route('assessment.start') }}">
                                        @csrf
                                        <button class="welcome-text-link" type="submit">Start my assessment <span aria-hidden="true">↗</span></button>
                                    </form>
                                @else
                                    <a class="welcome-text-link" href="{{ route('register') }}">Start my assessment <span aria-hidden="true">↗</span></a>
                                @endauth
                            </article>
                            <article class="welcome-journey-panel" id="explore-results" data-journey-panel>
                                <p class="welcome-step-label"><span>03</span> SEE WHERE YOUR SIGNALS LEAD</p>
                                <h2>Explore<br><em>your results.</em></h2>
                                <p class="welcome-step-description">Meet your interest profile and explore IT careers that connect with it. Discover what those roles involve, then take your next step with a little more clarity.</p>
                                <div class="welcome-results-preview" aria-label="Your results include an interest profile, career matches, and career information">
                                    <span><i aria-hidden="true"></i>Your interest profile</span>
                                    <span><i aria-hidden="true"></i>IT career matches</span>
                                    <span><i aria-hidden="true"></i>Career information</span>
                                </div>
                                <a class="welcome-text-link" href="#your-next-step">Your next chapter starts here <span aria-hidden="true">↗</span></a>
                            </article>
                        </div>
                        <nav class="welcome-step-navigation" aria-label="Assessment journey steps">
                            <a href="#discover" data-step-link="0" aria-current="step"><span class="welcome-step-track"><span></span></span><span>01</span><span>Discover yourself</span></a>
                            <a href="#take-assessment" data-step-link="1"><span class="welcome-step-track"><span></span></span><span>02</span><span>Take the assessment</span></a>
                            <a href="#explore-results" data-step-link="2"><span class="welcome-step-track"><span></span></span><span>03</span><span>Explore your results</span></a>
                        </nav>
                    </div>
                </section>
            </div>

            <section class="welcome-next-step" id="your-next-step" aria-labelledby="next-step-heading">
                <p class="welcome-eyebrow">THE NEXT CONNECTION IS YOURS TO MAKE</p>
                <h2 id="next-step-heading">Your future isn't<br>far away.<br><em>It starts with you.</em></h2>
                <p>A little self-discovery can open up a world of possibilities.</p>
                @auth
                    <form method="POST" action="{{ route('assessment.start') }}">
                        @csrf
                        <button class="welcome-button welcome-button-large" type="submit">Find my direction <span aria-hidden="true">↗</span></button>
                    </form>
                @else
                    <a class="welcome-button welcome-button-large" href="{{ route('register') }}">Find my direction <span aria-hidden="true">↗</span></a>
                    <p class="welcome-existing-account">Already exploring? <a href="{{ route('login') }}">Log in</a></p>
                @endauth
                <span class="welcome-next-orbit welcome-next-orbit-one" aria-hidden="true"></span>
                <span class="welcome-next-orbit welcome-next-orbit-two" aria-hidden="true"></span>
            </section>
        </main>

        <footer class="welcome-footer">
            <a class="welcome-footer-brand" href="{{ url('/') }}">ITPath<span>.</span></a>
            <p>Connecting who you are to what you could become.</p>
            <a href="#welcome-heading">Back to the world <span aria-hidden="true">↑</span></a>
        </footer>
    </body>
</html>
