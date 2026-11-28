<?php /* Guest-only marketing homepage; the / route redirects signed-in users to /dashboard. */ ?>
<!doctype html>
<html lang="en" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AIFL — Intelligence meets opportunity</title>
  <meta name="description" content="AIFL connects organisations with specialised AI freelancers across machine learning, generative AI, NLP, computer vision, deep learning and data analytics.">
  <meta name="theme-color" content="#08090D">
  <link rel="icon" href="<?= e(asset_url('marketing/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="preload" href="/assets/marketing/fonts/InterVariable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/assets/marketing/fonts/InstrumentSerif-Italic.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset_url('marketing/site.css')) ?>">
  <script>document.documentElement.classList.replace('no-js', 'js');</script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header" data-header>
    <div class="nav-shell">
      <a class="brand" href="#top" aria-label="AIFL home">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 32 32" width="22" height="22" fill="none">
            <path d="M16 27V13" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M16 17 9 11M16 13.5 23 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <circle cx="8.5" cy="9.5" r="3" fill="#F18C62"/>
            <circle cx="23.5" cy="7.5" r="3" fill="#608BFF"/>
            <circle cx="16" cy="13" r="1.8" fill="currentColor"/>
          </svg>
        </span>
        <span class="brand-word">AIFL<span class="brand-dot">.</span></span>
      </a>

      <nav class="nav-primary" aria-label="Primary">
        <a href="#marketplace">Find talent</a>
        <a href="#audiences">Find work</a>
        <a href="#expertise">Explore services</a>
        <a href="#workflow">How it works</a>
      </nav>

      <div class="nav-actions">
        <a class="nav-login" href="/login">Log in</a>
        <a class="btn btn-primary btn-sm" href="/register">Get started</a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu">
          <span></span><span></span>
        </button>
      </div>
    </div>

    <div class="mobile-menu" id="mobile-menu" hidden>
      <nav aria-label="Mobile">
        <a href="#marketplace">Find talent</a>
        <a href="#audiences">Find work</a>
        <a href="#expertise">Explore services</a>
        <a href="#workflow">How it works</a>
        <a href="#faq">FAQ</a>
      </nav>
      <div class="mobile-menu-actions">
        <a class="btn btn-ghost" href="/login">Log in</a>
        <a class="btn btn-primary" href="/register">Get started</a>
      </div>
      <p class="mobile-menu-note">Marketplace pages open after sign-in. Payments are simulated.</p>
    </div>
  </header>

  <main id="main">
    <!-- A. Hero ------------------------------------------------------------ -->
    <section class="hero" id="top">
      <div class="hero-media" aria-hidden="true">
        <svg class="hero-constellation" viewBox="0 0 900 760" preserveAspectRatio="xMidYMid slice">
          <defs>
            <linearGradient id="heroLine" x1="0" y1="1" x2="1" y2="0">
              <stop offset="0" stop-color="#608BFF" stop-opacity=".55"/>
              <stop offset=".55" stop-color="#8FA4FF" stop-opacity=".25"/>
              <stop offset="1" stop-color="#F18C62" stop-opacity=".55"/>
            </linearGradient>
            <radialGradient id="heroHalo" cx=".5" cy=".5" r=".5">
              <stop offset="0" stop-color="#608BFF" stop-opacity=".20"/>
              <stop offset=".55" stop-color="#608BFF" stop-opacity=".05"/>
              <stop offset="1" stop-color="#608BFF" stop-opacity="0"/>
            </radialGradient>
          </defs>
          <circle cx="640" cy="330" r="330" fill="url(#heroHalo)"/>
          <g stroke="url(#heroLine)" stroke-width="1" fill="none" opacity=".8">
            <path d="M640 150 736 205 764 292 742 385 672 456 580 470 500 420 472 330 504 240 570 186Z"/>
            <path d="M640 150 764 292 672 456 504 240Z"/>
            <path d="M736 205 580 470M742 385 500 420M764 292 504 240"/>
          </g>
          <g fill="#F5F5F7">
            <circle cx="640" cy="150" r="2.4"/><circle cx="736" cy="205" r="3.4" fill="#608BFF"/>
            <circle cx="764" cy="292" r="2.2"/><circle cx="742" cy="385" r="3.6" fill="#F18C62"/>
            <circle cx="672" cy="456" r="2.4"/><circle cx="580" cy="470" r="2"/><circle cx="500" cy="420" r="3"/>
            <circle cx="472" cy="330" r="2.2"/><circle cx="504" cy="240" r="3.8" fill="#608BFF"/>
            <circle cx="570" cy="186" r="2.2"/><circle cx="640" cy="330" r="4.6" fill="#F18C62"/>
          </g>
        </svg>
        <canvas id="hero-canvas"></canvas>
      </div>

      <div class="container hero-inner">
        <div class="hero-copy">
          <p class="eyebrow" data-reveal><span class="signal-dot"></span>AI projects &amp; services marketplace</p>
          <h1 data-reveal>Intelligence<br>meets <em>opportunity</em>.</h1>
          <p class="lede" data-reveal>Connect with specialised AI freelancers, discover professional services and bring ambitious projects to life.</p>
          <div class="hero-actions" data-reveal>
            <a class="btn btn-primary" href="/register">
              Find AI talent
              <svg viewBox="0 0 16 16" width="15" height="15" fill="none" aria-hidden="true"><path d="M3 8h9M8.5 3.5 13 8l-4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a class="btn btn-ghost" href="/projects">
              Explore projects
              <svg viewBox="0 0 16 16" width="15" height="15" fill="none" aria-hidden="true"><path d="M3 8h9M8.5 3.5 13 8l-4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
          </div>
          <p class="hero-note" data-reveal>Marketplace pages open after sign-in. Payments are simulated.</p>
        </div>

        <dl class="hero-facts" data-reveal>
          <div><dt>Disciplines</dt><dd>6 specialisms</dd></div>
          <div><dt>Engagements</dt><dd>1:1 ownership</dd></div>
          <div><dt>Record</dt><dd>Brief to review</dd></div>
        </dl>
      </div>

      <div class="hero-scroll" aria-hidden="true"><span></span>Scroll to explore</div>
    </section>

    <!-- B. Expertise ------------------------------------------------------- -->
    <section class="section expertise" id="expertise">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>01</span> Expertise</p>
          <div class="section-head-grid">
            <h2 data-reveal>Six disciplines.<br>One standard of craft.</h2>
            <p class="section-lede" data-reveal>AIFL is built around the AI work teams actually commission &mdash; from generative systems to production analytics. Every engagement follows the same accountable structure.</p>
          </div>
        </div>

        <div class="bento">
          <!-- Generative AI: feature -->
          <article class="disc disc-feature" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 560 380">
                <defs>
                  <linearGradient id="gv1" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0" stop-color="#608BFF"/><stop offset="1" stop-color="#F18C62"/>
                  </linearGradient>
                  <radialGradient id="gvGlow" cx=".5" cy=".5" r=".5">
                    <stop offset="0" stop-color="#F18C62" stop-opacity=".55"/><stop offset="1" stop-color="#F18C62" stop-opacity="0"/>
                  </radialGradient>
                </defs>
                <g class="cat-grid">
                  <path d="M40 40H520M40 100H520M40 160H520M40 220H520M40 280H520M40 340H520"/>
                  <path d="M40 40V340M136 40V340M232 40V340M328 40V340M424 40V340M520 40V340"/>
                </g>
                <circle cx="280" cy="190" r="150" fill="none" stroke="url(#gv1)" stroke-opacity=".22" stroke-dasharray="2 9"/>
                <circle cx="280" cy="190" r="106" fill="none" stroke="url(#gv1)" stroke-opacity=".30" stroke-dasharray="2 7"/>
                <circle cx="280" cy="190" r="66" fill="none" stroke="url(#gv1)" stroke-opacity=".45"/>
                <g fill="#F5F5F7">
                  <circle cx="280" cy="48" r="1.8"/><circle cx="330" cy="74" r="1.5"/><circle cx="372" cy="112" r="2"/>
                  <circle cx="402" cy="160" r="1.5"/><circle cx="414" cy="212" r="2"/><circle cx="392" cy="268" r="1.5"/>
                  <circle cx="350" cy="310" r="1.8"/><circle cx="298" cy="332" r="1.5"/><circle cx="242" cy="328" r="2"/>
                  <circle cx="192" cy="300" r="1.5"/><circle cx="158" cy="256" r="1.8"/><circle cx="144" cy="204" r="1.5"/>
                  <circle cx="160" cy="148" r="2"/><circle cx="196" cy="102" r="1.5"/><circle cx="240" cy="72" r="1.8"/>
                  <circle cx="280" cy="132" r="1.6"/><circle cx="322" cy="156" r="2.2" fill="#608BFF"/><circle cx="332" cy="204" r="1.6"/>
                  <circle cx="306" cy="246" r="2" fill="#F18C62"/><circle cx="262" cy="256" r="1.6"/><circle cx="232" cy="224" r="1.8"/>
                  <circle cx="232" cy="176" r="1.6"/><circle cx="254" cy="146" r="1.6"/>
                </g>
                <path d="M254 146 322 156 332 204 306 246 262 256 232 224 232 176Z" fill="none" stroke="url(#gv1)" stroke-width="1.1" opacity=".8"/>
                <circle cx="280" cy="190" r="26" fill="url(#gvGlow)"/>
                <circle cx="280" cy="190" r="3.6" fill="#F5F5F7"/>
                <path d="M40 340h18M40 340v-18M520 40h-18M520 40v18" stroke="rgba(245,245,247,.22)" stroke-width="1"/>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">01 <span>Generative AI</span></p>
              <h3>Systems that hold up in production.</h3>
              <p>Prompt systems, retrieval augmentation and evaluation &mdash; scoped and reviewed like any other engineering deliverable.</p>
            </div>
          </article>

          <!-- Machine Learning: wide -->
          <article class="disc disc-wide" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 560 260">
                <defs>
                  <linearGradient id="gv2" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#608BFF"/><stop offset="1" stop-color="#F18C62"/>
                  </linearGradient>
                </defs>
                <g class="cat-grid">
                  <path d="M30 40H530M30 110H530M30 180H530M30 250H530"/>
                  <path d="M30 40V250M130 40V250M230 40V250M330 40V250M430 40V250M530 40V250"/>
                </g>
                <ellipse cx="170" cy="150" rx="96" ry="54" fill="#608BFF" opacity=".07"/>
                <ellipse cx="392" cy="110" rx="96" ry="54" fill="#F18C62" opacity=".07"/>
                <path d="M30 232C150 226 190 196 246 156S352 74 530 58" fill="none" stroke="url(#gv2)" stroke-width="1.4" opacity=".9"/>
                <g fill="#F5F5F7">
                  <circle cx="86" cy="206" r="2.2"/><circle cx="118" cy="190" r="1.8"/><circle cx="140" cy="214" r="2.2"/>
                  <circle cx="166" cy="176" r="1.8"/><circle cx="196" cy="192" r="2"/><circle cx="214" cy="164" r="1.8"/>
                  <circle cx="236" cy="182" r="2.2"/><circle cx="102" cy="160" r="1.6"/><circle cx="258" cy="150" r="1.8"/>
                  <circle cx="300" cy="164" r="2"/><circle cx="276" cy="132" r="1.6"/><circle cx="324" cy="142" r="1.8"/>
                  <circle cx="352" cy="120" r="2"/><circle cx="382" cy="132" r="1.8"/><circle cx="404" cy="104" r="2.2"/>
                  <circle cx="430" cy="120" r="1.8"/><circle cx="462" cy="92" r="2"/><circle cx="492" cy="104" r="1.8"/>
                  <circle cx="508" cy="76" r="2.2"/><circle cx="342" cy="98" r="1.6"/><circle cx="368" cy="86" r="1.6"/>
                </g>
                <g fill="#F18C62">
                  <circle cx="226" cy="146" r="3"/><circle cx="368" cy="150" r="3"/><circle cx="470" cy="120" r="3"/>
                </g>
                <path d="M470 120h18M470 120v-18" stroke="#F18C62" stroke-width="1" opacity=".5"/>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">02 <span>Machine Learning</span></p>
              <p>Predictive models, classification and evaluation &mdash; with decision boundaries your team can question.</p>
            </div>
          </article>

          <!-- Deep Learning -->
          <article class="disc" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 360 240">
                <defs>
                  <linearGradient id="gv3" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0" stop-color="#608BFF"/><stop offset="1" stop-color="#F18C62"/>
                  </linearGradient>
                </defs>
                <g class="cat-grid"><path d="M30 30H330M30 90H330M30 150H330M30 210H330M90 30V210M180 30V210M270 30V210"/></g>
                <g stroke="#F5F5F7" stroke-opacity=".14" stroke-width="1">
                  <path d="M76 74 166 56M76 74 166 104M76 74 166 152M76 116 166 56M76 116 166 104M76 116 166 152M76 166 166 56M76 166 166 104M76 166 166 152"/>
                  <path d="M180 56 268 80M180 56 268 130M180 56 268 176M180 104 268 80M180 104 268 130M180 104 268 176M180 152 268 80M180 152 268 130M180 152 268 176"/>
                </g>
                <g fill="#F5F5F7">
                  <circle cx="76" cy="74" r="4"/><circle cx="76" cy="116" r="4"/><circle cx="76" cy="166" r="4"/>
                  <circle cx="180" cy="56" r="4"/><circle cx="180" cy="104" r="4"/><circle cx="180" cy="152" r="4"/>
                  <circle cx="268" cy="80" r="4"/><circle cx="268" cy="130" r="4"/><circle cx="268" cy="176" r="4"/>
                </g>
                <g stroke="url(#gv3)" stroke-width="1.6" fill="none">
                  <path d="M76 116 180 104 268 130"/><path d="M76 166 180 152 268 176"/>
                </g>
                <circle cx="180" cy="104" r="8" fill="none" stroke="#F18C62" stroke-opacity=".7"/>
                <circle cx="268" cy="130" r="3.4" fill="#F18C62"/>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">03 <span>Deep Learning</span></p>
              <p>Layered networks for vision, language and structured data.</p>
            </div>
          </article>

          <!-- NLP -->
          <article class="disc" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 360 240">
                <defs><linearGradient id="gv4" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#608BFF"/><stop offset="1" stop-color="#F18C62"/></linearGradient></defs>
                <g class="cat-grid"><path d="M30 30H330M30 90H330M30 150H330M30 210H330M90 30V210M180 30V210M270 30V210"/></g>
                <path d="M58 140C110 112 150 168 196 140S282 112 310 132" fill="none" stroke="url(#gv4)" stroke-width="1.2" opacity=".55"/>
                <g fill="none" stroke="rgba(245,245,247,.55)" stroke-width="1">
                  <rect x="58" y="112" width="44" height="26" rx="4"/>
                  <rect x="110" y="122" width="30" height="26" rx="4"/>
                  <rect x="148" y="104" width="56" height="26" rx="4"/>
                  <rect x="212" y="118" width="24" height="26" rx="4"/>
                  <rect x="244" y="108" width="38" height="26" rx="4"/>
                  <rect x="290" y="120" width="20" height="26" rx="4"/>
                </g>
                <g fill="#F5F5F7" opacity=".7">
                  <rect x="70" y="122" width="20" height="2.4" rx="1.2"/><rect x="118" y="132" width="14" height="2.4" rx="1.2"/>
                  <rect x="162" y="114" width="30" height="2.4" rx="1.2"/><rect x="218" y="128" width="12" height="2.4" rx="1.2"/>
                  <rect x="254" y="118" width="20" height="2.4" rx="1.2"/>
                </g>
                <g fill="#F18C62"><circle cx="196" cy="88" r="2.6"/><circle cx="252" cy="72" r="2"/></g>
                <g fill="#608BFF"><circle cx="118" cy="182" r="2.6"/><circle cx="88" cy="70" r="2"/></g>
                <path d="M196 88 252 72M118 182 196 140" stroke="url(#gv4)" stroke-width="1" opacity=".4"/>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">04 <span>Natural Language Processing</span></p>
              <p>Document extraction, search and language workflows.</p>
            </div>
          </article>

          <!-- Computer Vision -->
          <article class="disc" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 360 240">
                <defs><linearGradient id="gv5" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#608BFF"/><stop offset="1" stop-color="#F18C62"/></linearGradient></defs>
                <g class="cat-grid"><path d="M30 30H330M30 90H330M30 150H330M30 210H330M90 30V210M180 30V210M270 30V210"/></g>
                <g fill="none" stroke="rgba(245,245,247,.5)" stroke-width="1.2">
                  <path d="M64 86V64h22M296 64h-22M64 154v22h22M296 176h-22"/>
                </g>
                <g fill="none" stroke="url(#gv5)" stroke-width="1.1">
                  <rect x="78" y="78" width="76" height="58" rx="3"/>
                  <rect x="182" y="94" width="104" height="62" rx="3"/>
                  <rect x="150" y="46" width="56" height="34" rx="3"/>
                </g>
                <g fill="#F18C62"><rect x="78" y="70" width="22" height="3" rx="1.5"/><rect x="182" y="86" width="30" height="3" rx="1.5"/><rect x="150" y="38" width="18" height="3" rx="1.5"/></g>
                <path d="M60 168h240" stroke="#F5F5F7" stroke-opacity=".18"/>
                <path d="M60 120h240" stroke="url(#gv5)" stroke-opacity=".25"/>
                <g fill="#F5F5F7" opacity=".5">
                  <circle cx="96" cy="200" r="1.4"/><circle cx="132" cy="204" r="1.4"/><circle cx="168" cy="200" r="1.4"/>
                  <circle cx="204" cy="204" r="1.4"/><circle cx="240" cy="200" r="1.4"/><circle cx="276" cy="204" r="1.4"/>
                </g>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">05 <span>Computer Vision</span></p>
              <p>Image understanding, inspection and classification.</p>
            </div>
          </article>

          <!-- Data Analytics -->
          <article class="disc" data-reveal data-spotlight>
            <div class="disc-art" aria-hidden="true">
              <svg viewBox="0 0 360 240">
                <defs>
                  <linearGradient id="gv6" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#608BFF" stop-opacity=".4"/><stop offset="1" stop-color="#F18C62" stop-opacity=".9"/></linearGradient>
                  <linearGradient id="gv6fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#608BFF" stop-opacity=".22"/><stop offset="1" stop-color="#608BFF" stop-opacity="0"/></linearGradient>
                </defs>
                <g class="cat-grid"><path d="M30 54H330M30 114H330M30 174H330M30 54V210M90 54V210M150 54V210M210 54V210M270 54V210M330 54V210"/></g>
                <path d="M48 186 90 170 132 176 174 148 216 132 258 104 312 72V210H48Z" fill="url(#gv6fill)"/>
                <path d="M48 186 90 170 132 176 174 148 216 132 258 104 312 72" fill="none" stroke="url(#gv6)" stroke-width="1.6"/>
                <g fill="#F5F5F7">
                  <circle cx="48" cy="186" r="2.4"/><circle cx="90" cy="170" r="2.4"/><circle cx="132" cy="176" r="2.4"/>
                  <circle cx="174" cy="148" r="2.4"/><circle cx="216" cy="132" r="2.4"/><circle cx="258" cy="104" r="2.4"/>
                  <circle cx="312" cy="72" r="3.4" fill="#F18C62"/>
                </g>
                <g fill="#F5F5F7" opacity=".28">
                  <rect x="60" y="192" width="8" height="10" rx="1"/><rect x="102" y="184" width="8" height="18" rx="1"/>
                  <rect x="144" y="190" width="8" height="12" rx="1"/><rect x="186" y="176" width="8" height="26" rx="1"/>
                  <rect x="228" y="168" width="8" height="34" rx="1"/><rect x="270" y="158" width="8" height="44" rx="1"/>
                </g>
              </svg>
            </div>
            <div class="disc-copy">
              <p class="disc-index">06 <span>Data Analytics</span></p>
              <p>Dashboards, forecasting and decision-support analysis.</p>
            </div>
          </article>
        </div>

        <p class="section-foot" data-reveal>Services are listed by active AIFL specialists. <a href="/register">Create an account</a> to browse the live catalogue.</p>
      </div>
    </section>

    <!-- C. Workspace ------------------------------------------------------- -->
    <section class="section showcase" id="product">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>02</span> The workspace</p>
          <div class="section-head-grid">
            <h2 data-reveal>The whole engagement,<br>in one calm workspace.</h2>
            <p class="section-lede" data-reveal>Discovery, proposals, delivery and payment stay side by side. The interface keeps the record straight so the conversation can stay about the work.</p>
          </div>
        </div>

        <figure class="workspace-frame" data-reveal>
          <div class="workspace-bar">
            <span class="ws-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="ws-url">aifl / client workspace</span>
            <span class="ws-demo">Demonstration</span>
          </div>
          <div class="workspace-body" aria-hidden="true">
            <aside class="ws-side">
              <div class="ws-brand"><span class="brand-word">AIFL<span class="brand-dot">.</span></span></div>
              <ul class="ws-nav">
                <li class="is-active">Dashboard</li>
                <li>My projects</li>
                <li>Find talent</li>
                <li>Gigs</li>
                <li>Orders</li>
                <li>Assignments</li>
                <li>Payments</li>
              </ul>
              <div class="ws-user"><span class="ws-avatar">NP</span><span><strong>Nethmi Perera</strong><small>Client</small></span></div>
            </aside>
            <div class="ws-main">
              <div class="ws-head">
                <div><h3>Good morning, Nethmi.</h3><p>Two proposals are waiting for your review.</p></div>
                <span class="ws-btn">Post a project</span>
              </div>
              <div class="ws-metrics">
                <div><span>Open projects</span><strong>2</strong></div>
                <div><span>Proposals to review</span><strong>2</strong></div>
                <div><span>Active orders</span><strong>1</strong></div>
                <div><span>Confirmed (simulated)</span><strong>$920</strong></div>
              </div>
              <div class="ws-table">
                <div class="ws-row ws-row-head"><span>Project</span><span>Status</span><span>Budget</span><span>Proposals</span></div>
                <div class="ws-row">
                  <span><strong>Build a Sinhala learning-content classifier</strong><small>Natural Language Processing</small></span>
                  <span><em class="chip chip-open">OPEN</em></span>
                  <span class="num">$600 – $1,100</span>
                  <span class="num">2</span>
                </div>
                <div class="ws-row">
                  <span><strong>Evaluate an AI tutor response assistant</strong><small>Generative AI</small></span>
                  <span><em class="chip chip-open">OPEN</em></span>
                  <span class="num">$500 – $950</span>
                  <span class="num">1</span>
                </div>
                <div class="ws-row">
                  <span><strong>Evaluate a customer support classification model</strong><small>Machine Learning</small></span>
                  <span><em class="chip chip-assigned">ASSIGNED</em></span>
                  <span class="num">$400 – $700</span>
                  <span class="num">3</span>
                </div>
              </div>
            </div>
          </div>
          <figcaption>Interface demonstration with seeded sample data. No live account information is shown.</figcaption>
          <div class="ws-float" aria-hidden="true">
            <span class="ws-float-dot"></span>
            <div><strong>Proposal accepted</strong><small>Assignment created &middot; status history updated</small></div>
          </div>
        </figure>
      </div>
    </section>

    <!-- D. Workflow -------------------------------------------------------- -->
    <section class="section workflow" id="workflow">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>03</span> How it works</p>
          <div class="section-head-grid">
            <h2 data-reveal>From brief to handover,<br>without guesswork.</h2>
            <p class="section-lede" data-reveal>Five steps, visible to both sides of the engagement. Select a step to see the interface that supports it.</p>
          </div>
        </div>

        <div class="workflow-grid" data-tabs>
          <div class="wf-steps" role="tablist" aria-label="Project workflow" aria-orientation="vertical">
            <button class="wf-step is-active" role="tab" id="wf-tab-post" aria-selected="true" aria-controls="wf-panel-post" data-target="post">
              <span class="wf-num">01</span><span class="wf-label">Post a project<small>Scope, budget and requirements</small></span>
            </button>
            <button class="wf-step" role="tab" id="wf-tab-compare" aria-selected="false" aria-controls="wf-panel-compare" data-target="compare" tabindex="-1">
              <span class="wf-num">02</span><span class="wf-label">Compare proposals<small>Bids, timelines and notes</small></span>
            </button>
            <button class="wf-step" role="tab" id="wf-tab-select" aria-selected="false" aria-controls="wf-panel-select" data-target="select" tabindex="-1">
              <span class="wf-num">03</span><span class="wf-label">Select a freelancer<small>Accept one proposal</small></span>
            </button>
            <button class="wf-step" role="tab" id="wf-tab-track" aria-selected="false" aria-controls="wf-panel-track" data-target="track" tabindex="-1">
              <span class="wf-num">04</span><span class="wf-label">Track delivery<small>Milestones and revisions</small></span>
            </button>
            <button class="wf-step" role="tab" id="wf-tab-pay" aria-selected="false" aria-controls="wf-panel-pay" data-target="pay" tabindex="-1">
              <span class="wf-num">05</span><span class="wf-label">Payment &amp; reviews<small>Simulated ledger, one review each</small></span>
            </button>
            <p class="wf-note">Previews are safe demonstrations. They do not create records.</p>
          </div>

          <div class="wf-stage">
            <div class="wf-panel is-active" role="tabpanel" id="wf-panel-post" aria-labelledby="wf-tab-post" data-panel="post">
              <div class="mock mock-form" aria-hidden="true">
                <p class="mock-label">New project</p>
                <div class="mock-field"><span>Project title</span><b>Build a Sinhala learning-content classifier</b></div>
                <div class="mock-two">
                  <div class="mock-field"><span>Primary service</span><b>Natural Language Processing</b></div>
                  <div class="mock-field"><span>Target date</span><b>28 days</b></div>
                </div>
                <div class="mock-two">
                  <div class="mock-field"><span>Minimum budget</span><b>$600</b></div>
                  <div class="mock-field"><span>Maximum budget</span><b>$1,100</b></div>
                </div>
                <div class="mock-field"><span>Requirements</span><b>Include Sinhala and English examples with a reviewable confusion matrix.</b></div>
                <div class="mock-actions"><span class="mock-btn">Save draft</span><span class="mock-hint">Publishing moves the project to OPEN.</span></div>
              </div>
              <p class="panel-copy">A client publishes a scoped brief. The project starts as a draft and becomes visible to freelancers when published.</p>
            </div>

            <div class="wf-panel" role="tabpanel" id="wf-panel-compare" aria-labelledby="wf-tab-compare" data-panel="compare" hidden>
              <div class="mock" aria-hidden="true">
                <p class="mock-label">Proposals &middot; Build a Sinhala learning-content classifier</p>
                <div class="mock-proposals">
                  <div class="mock-proposal is-best">
                    <div><strong>Sachini Ranasinghe</strong><small>NLP and automation specialist</small></div>
                    <div class="mock-proposal-meta"><b>$920</b><small>14 days</small></div>
                    <span class="chip chip-submitted">SUBMITTED</span>
                  </div>
                  <div class="mock-proposal">
                    <div><strong>Malsha Gunawardena</strong><small>Generative AI product designer</small></div>
                    <div class="mock-proposal-meta"><b>$860</b><small>12 days</small></div>
                    <span class="chip chip-submitted">SUBMITTED</span>
                  </div>
                  <p class="mock-note">Each proposal carries a bid amount, estimated days and a cover note.</p>
                </div>
              </div>
              <p class="panel-copy">Proposals arrive with a price, a timeline and a cover note, so clients can compare offers on the same terms.</p>
            </div>

            <div class="wf-panel" role="tabpanel" id="wf-panel-select" aria-labelledby="wf-tab-select" data-panel="select" hidden>
              <div class="mock" aria-hidden="true">
                <p class="mock-label">Select a freelancer</p>
                <div class="mock-accept">
                  <span class="mock-check">&#10003;</span>
                  <div><strong>Proposal accepted</strong><p>Sachini Ranasinghe &middot; $920 &middot; 14 days</p></div>
                </div>
                <div class="mock-kv">
                  <div><span>Project status</span><b>ASSIGNED</b></div>
                  <div><span>Other proposals</span><b>REJECTED</b></div>
                  <div><span>Recorded in</span><b>Status history</b></div>
                </div>
                <p class="mock-note">Accepting one proposal records an assignment and closes the others.</p>
              </div>
              <p class="panel-copy">One proposal is accepted. An assignment is created and the project moves to ASSIGNED with a full status trail.</p>
            </div>

            <div class="wf-panel" role="tabpanel" id="wf-panel-track" aria-labelledby="wf-tab-track" data-panel="track" hidden>
              <div class="mock" aria-hidden="true">
                <p class="mock-label">Assignment &middot; delivery history</p>
                <ol class="mock-timeline">
                  <li class="is-done"><span>IN_PROGRESS</span><small>Work started</small></li>
                  <li class="is-done"><span>SUBMITTED_FOR_REVIEW</span><small>Delivery note submitted</small></li>
                  <li class="is-done is-accent"><span>REVISION_REQUESTED</span><small>Client asked for a change</small></li>
                  <li class="is-current"><span>SUBMITTED_FOR_REVIEW</span><small>Updated delivery submitted</small></li>
                </ol>
                <div class="mock-actions"><span class="mock-btn">Confirm completion</span><span class="mock-btn ghost">Request revisions</span></div>
              </div>
              <p class="panel-copy">Freelancers start work and submit delivery notes. Clients either confirm completion or request revisions with a reason.</p>
            </div>

            <div class="wf-panel" role="tabpanel" id="wf-panel-pay" aria-labelledby="wf-tab-pay" data-panel="pay" hidden>
              <div class="mock" aria-hidden="true">
                <p class="mock-label">Payment record &middot; simulated ledger</p>
                <div class="mock-kv mock-kv-lg">
                  <div><span>Agreed total</span><b>$920.00</b></div>
                  <div><span>Status</span><b class="ok">CONFIRMED</b></div>
                  <div><span>Decided by</span><b>Platform administrator</b></div>
                  <div><span>Reference</span><b class="num">SIM-2026-000184</b></div>
                </div>
                <div class="mock-review">
                  <span class="chip chip-done">COMPLETED</span>
                  <p>Both sides can leave one review after completion.</p>
                </div>
                <p class="mock-note">No real funds move. Payment records are simulated analytical entries.</p>
              </div>
              <p class="panel-copy">Payments are recorded and confirmed by an administrator, without transferring funds. After completion, each side may leave one review.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- E. Audiences ------------------------------------------------------- -->
    <section class="section audiences" id="audiences">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>04</span> Two audiences</p>
          <div class="section-head-grid">
            <h2 data-reveal>Built for both sides<br>of the brief.</h2>
            <p class="section-lede" data-reveal>One marketplace, two working rhythms. Choose the side you are on to see the tools that matter.</p>
          </div>
        </div>

        <div class="audience" data-tabs>
          <div class="audience-switch" role="tablist" aria-label="Choose audience">
            <button class="aud-btn is-active" role="tab" id="aud-tab-clients" aria-selected="true" aria-controls="aud-panel-clients" data-target="clients">For clients</button>
            <button class="aud-btn" role="tab" id="aud-tab-freelancers" aria-selected="false" aria-controls="aud-panel-freelancers" data-target="freelancers" tabindex="-1">For freelancers</button>
          </div>

          <div class="audience-panel is-active is-blue" role="tabpanel" id="aud-panel-clients" aria-labelledby="aud-tab-clients" data-panel="clients">
            <div class="audience-copy">
              <p class="aud-eyebrow"><span class="signal-dot blue"></span>Client workspace</p>
              <h3>Hire with a clear trail.</h3>
              <p>Turn a requirement into a published brief, compare specialists on the same terms and keep every decision on record.</p>
              <ul>
                <li>Publish scoped briefs with requirements and budget range</li>
                <li>Compare proposals side by side</li>
                <li>Track assignments from start to completion</li>
                <li>Keep simulated payments and reviews in one place</li>
              </ul>
              <a class="btn btn-primary" href="/register">Start hiring
                <svg viewBox="0 0 16 16" width="15" height="15" fill="none" aria-hidden="true"><path d="M3 8h9M8.5 3.5 13 8l-4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </a>
            </div>
            <div class="audience-art" aria-hidden="true">
              <div class="flow">
                <div class="flow-node"><span>Brief</span><small>OPEN</small></div>
                <div class="flow-line"></div>
                <div class="flow-node"><span>Proposals</span><small>SUBMITTED</small></div>
                <div class="flow-line"></div>
                <div class="flow-node"><span>Assignment</span><small>ASSIGNED</small></div>
              </div>
              <p class="flow-caption">Client side of the engagement &middot; blue signal</p>
            </div>
          </div>

          <div class="audience-panel" role="tabpanel" id="aud-panel-freelancers" aria-labelledby="aud-tab-freelancers" data-panel="freelancers" hidden>
            <div class="audience-copy">
              <p class="aud-eyebrow"><span class="signal-dot orange"></span>Freelancer workspace</p>
              <h3>Do the work you are known for.</h3>
              <p>Find projects that match your specialism, present a clear proposal and run delivery without leaving the workspace.</p>
              <ul>
                <li>Find projects across six AI disciplines</li>
                <li>Submit a proposal with budget and timeline</li>
                <li>Publish service gigs with packages</li>
                <li>Manage orders, delivery and revisions</li>
              </ul>
              <a class="btn btn-orange" href="/register">Find freelance work
                <svg viewBox="0 0 16 16" width="15" height="15" fill="none" aria-hidden="true"><path d="M3 8h9M8.5 3.5 13 8l-4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </a>
            </div>
            <div class="audience-art" aria-hidden="true">
              <div class="flow flow-orange">
                <div class="flow-node"><span>Profile</span><small>AVAILABLE</small></div>
                <div class="flow-line"></div>
                <div class="flow-node"><span>Proposal</span><small>SUBMITTED</small></div>
                <div class="flow-line"></div>
                <div class="flow-node"><span>Delivery</span><small>IN_PROGRESS</small></div>
              </div>
              <p class="flow-caption">Freelancer side of the engagement &middot; orange signal</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- F. Marketplace ----------------------------------------------------- -->
    <section class="section marketplace" id="marketplace">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>05</span> Marketplace</p>
          <div class="section-head-grid">
            <h2 data-reveal>Professional texture,<br>not a listings wall.</h2>
            <p class="section-lede" data-reveal>Projects, service gigs and specialist profiles are presented with the detail needed to make a real decision.</p>
          </div>
        </div>

        <div class="market-grid">
          <article class="market-card market-project" data-reveal data-spotlight>
            <div class="market-top"><span class="chip chip-open">OPEN</span><span class="market-type">Project</span></div>
            <h3>Build a Sinhala learning-content classifier</h3>
            <p class="market-desc">Classify learning questions by topic and difficulty, with a transparent evaluation set for educators.</p>
            <div class="market-tags"><span>Natural Language Processing</span><span>Python</span><span>Model Evaluation</span></div>
            <dl class="market-meta">
              <div><dt>Budget</dt><dd class="num">$600 – $1,100</dd></div>
              <div><dt>Target</dt><dd>28 days</dd></div>
            </dl>
            <a class="market-link" href="/login">Sign in to view project <span aria-hidden="true">&#8594;</span></a>
          </article>

          <article class="market-card market-gig" data-reveal data-spotlight>
            <div class="market-top"><span class="chip chip-published">PUBLISHED</span><span class="market-type">Service gig</span></div>
            <h3>I will build an image classification prototype</h3>
            <p class="market-desc">A practical image classification prototype with dataset checks, baseline metrics and a clear handoff.</p>
            <div class="market-tags"><span>Computer Vision</span><span>Deep Learning</span></div>
            <dl class="market-meta">
              <div><dt>From</dt><dd class="num">$320</dd></div>
              <div><dt>Delivery</dt><dd>10 days</dd></div>
            </dl>
            <a class="market-link" href="/login">Sign in to view gig <span aria-hidden="true">&#8594;</span></a>
          </article>

          <article class="market-card market-profile" data-reveal data-spotlight>
            <div class="market-top"><span class="chip chip-available">AVAILABLE</span><span class="market-type">Freelancer</span></div>
            <div class="profile-id">
              <span class="profile-avatar" aria-hidden="true">DF</span>
              <div><h3>Dinuka Fernando</h3><p>Computer vision engineer</p></div>
            </div>
            <p class="market-desc">Reliable visual inspection and image classification workflows for growing teams.</p>
            <div class="market-tags"><span>Computer Vision</span><span>Deep Learning</span><span>Python</span></div>
            <dl class="market-meta">
              <div><dt>Rate</dt><dd class="num">$48 / hr</dd></div>
              <div><dt>Level</dt><dd>EXPERT</dd></div>
              <div><dt>Timezone</dt><dd>Asia/Colombo</dd></div>
            </dl>
            <a class="market-link" href="/login">Sign in to view profile <span aria-hidden="true">&#8594;</span></a>
          </article>
        </div>
        <p class="section-foot" data-reveal>Demonstration records from the seeded catalogue. Live listings require an account.</p>
      </div>
    </section>

    <!-- G. Transparency ---------------------------------------------------- -->
    <section class="section transparency" id="transparency">
      <div class="container">
        <div class="section-head">
          <p class="kicker" data-reveal><span>06</span> The record</p>
          <div class="section-head-grid">
            <h2 data-reveal>Every step<br>leaves a record.</h2>
            <p class="section-lede" data-reveal>Status changes, proposals, payments and reviews are stored against the project, so both sides can see how the engagement reached its current state.</p>
          </div>
        </div>

        <ol class="timeline" data-reveal>
          <li>
            <span class="tl-status">OPEN</span>
            <h3>Brief published</h3>
            <p>Category, budget range, target date and requirements are visible to freelancers.</p>
          </li>
          <li>
            <span class="tl-status">SUBMITTED</span>
            <h3>Proposals arrive</h3>
            <p>Each proposal carries a bid, estimated days and a cover note from one specialist.</p>
          </li>
          <li>
            <span class="tl-status">ACCEPTED</span>
            <h3>Freelancer selected</h3>
            <p>One proposal is accepted; an assignment and a status-history entry are created.</p>
          </li>
          <li>
            <span class="tl-status">SUBMITTED_FOR_REVIEW</span>
            <h3>Delivery and revisions</h3>
            <p>Work moves through IN_PROGRESS and SUBMITTED_FOR_REVIEW until the client completes it.</p>
          </li>
          <li>
            <span class="tl-status">COMPLETED</span>
            <h3>Payment and reviews</h3>
            <p>A simulated payment is confirmed; each side may leave one review for the engagement.</p>
          </li>
        </ol>

        <aside class="payment-note" data-reveal>
          <span class="payment-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none"><rect x="3" y="6" width="18" height="12" rx="2.5" stroke="currentColor" stroke-width="1.5"/><path d="M3 10h18" stroke="currentColor" stroke-width="1.5"/><circle cx="7" cy="14.5" r="1.2" fill="currentColor"/></svg>
          </span>
          <div><strong>Payments are simulated.</strong> AIFL records and confirms USD payment entries against assignments. No funds are transferred and no payment provider is contacted.</div>
        </aside>
      </div>
    </section>

    <!-- H. FAQ ------------------------------------------------------------- -->
    <section class="section faq" id="faq">
      <div class="container faq-grid">
        <div class="faq-intro">
          <p class="kicker" data-reveal><span>07</span> FAQ</p>
          <h2 data-reveal>Questions,<br>answered plainly.</h2>
          <p class="section-lede" data-reveal>Answers describe what the platform actually does. If something is missing, the marketplace pages are the source of truth.</p>
        </div>

        <div class="faq-list" data-reveal>
          <details class="faq-item">
            <summary>How do I find AI freelancers?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>Sign in as a client and open <strong>Find talent</strong> to browse specialist profiles, services, skills, availability and rates. Hiring happens through a project: publish a brief, receive proposals and accept the one that fits.</p></div>
          </details>
          <details class="faq-item">
            <summary>How do I submit a project?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>From the client workspace, choose <strong>Post a project</strong> and provide a title, primary AI service, description and outcome, budget range and requested date. It is saved as a draft and can be published to OPEN when it is ready.</p></div>
          </details>
          <details class="faq-item">
            <summary>How are freelancers selected?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>Freelancers submit proposals with a bid amount, estimated days and a cover note. The client reviews them against the same brief and accepts one. The accepted proposal creates the assignment; the remaining proposals are rejected.</p></div>
          </details>
          <details class="faq-item">
            <summary>How do service gigs work?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>Freelancers can publish packaged services with defined packages, prices, delivery days and revision counts. A client orders a package, then the order moves through acceptance, delivery, optional revisions and completion.</p></div>
          </details>
          <details class="faq-item">
            <summary>How are projects tracked?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>Projects move through recorded statuses &mdash; OPEN, ASSIGNED, IN_PROGRESS, SUBMITTED_FOR_REVIEW and COMPLETED. Freelancers submit delivery notes; clients confirm completion or request revisions with a reason, and every transition is kept in the status history.</p></div>
          </details>
          <details class="faq-item">
            <summary>How do simulated payments work?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>Payments are analytical records attached to an assignment, held in USD. A client can submit a payment entry; an administrator confirms or rejects it. No funds are transferred and no external payment provider is involved.</p></div>
          </details>
          <details class="faq-item">
            <summary>When can users provide reviews?<span class="faq-icon" aria-hidden="true"></span></summary>
            <div class="faq-answer"><p>After a project is completed, each side can leave one review for the engagement: a client review of the freelancer and a freelancer review of the client. Ratings are one to five with an optional comment.</p></div>
          </details>
        </div>
      </div>
    </section>

    <!-- I. Conversion ------------------------------------------------------ -->
    <section class="section cta" id="get-started">
      <div class="cta-media" aria-hidden="true">
        <svg viewBox="0 0 1200 520" preserveAspectRatio="xMidYMid slice">
          <defs>
            <linearGradient id="ctaLine" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#608BFF" stop-opacity=".55"/><stop offset="1" stop-color="#F18C62" stop-opacity=".55"/></linearGradient>
            <radialGradient id="ctaGlow" cx=".5" cy=".55" r=".55"><stop offset="0" stop-color="#608BFF" stop-opacity=".18"/><stop offset="1" stop-color="#608BFF" stop-opacity="0"/></radialGradient>
          </defs>
          <ellipse cx="600" cy="300" rx="520" ry="220" fill="url(#ctaGlow)"/>
          <g stroke="url(#ctaLine)" stroke-width="1" fill="none" opacity=".7">
            <path d="M280 340 380 250 500 300 600 220 720 280 820 200 930 270"/>
            <path d="M380 250 480 180 600 220 700 140 820 200"/>
            <path d="M280 340 420 380 560 340 720 380 900 330"/>
          </g>
          <g fill="#F5F5F7">
            <circle cx="280" cy="340" r="3" fill="#608BFF"/><circle cx="380" cy="250" r="2.4"/><circle cx="500" cy="300" r="2.4"/>
            <circle cx="600" cy="220" r="4" fill="#F18C62"/><circle cx="720" cy="280" r="2.4"/><circle cx="820" cy="200" r="3" fill="#608BFF"/>
            <circle cx="930" cy="270" r="2.4" fill="#F18C62"/><circle cx="480" cy="180" r="2.4"/><circle cx="700" cy="140" r="2.4"/>
            <circle cx="420" cy="380" r="2.4"/><circle cx="560" cy="340" r="2.4"/><circle cx="900" cy="330" r="2.4"/>
          </g>
        </svg>
      </div>
      <div class="container cta-inner">
        <p class="kicker" data-reveal><span>08</span> Get started</p>
        <h2 data-reveal>Your next breakthrough<br>starts here.</h2>
        <p class="section-lede" data-reveal>Bring a brief or bring your expertise. AIFL gives both sides of the work a clear, accountable place to start.</p>
        <div class="cta-actions" data-reveal>
          <a class="btn btn-primary" href="/register">Hire AI talent
            <svg viewBox="0 0 16 16" width="15" height="15" fill="none" aria-hidden="true"><path d="M3 8h9M8.5 3.5 13 8l-4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
          <a class="btn btn-ghost" href="/register">Find freelance work</a>
        </div>
        <p class="cta-note" data-reveal>Create a client or freelancer account. Marketplace access follows sign-in.</p>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <a class="brand" href="#top" aria-label="AIFL home">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="20" height="20" fill="none">
              <path d="M16 27V13" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
              <path d="M16 17 9 11M16 13.5 23 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <circle cx="8.5" cy="9.5" r="3" fill="#F18C62"/><circle cx="23.5" cy="7.5" r="3" fill="#608BFF"/>
              <circle cx="16" cy="13" r="1.8" fill="currentColor"/>
            </svg>
          </span>
          <span class="brand-word">AIFL<span class="brand-dot">.</span></span>
        </a>
        <p>AI projects and services, built by specialists.</p>
        <p class="footer-disclaimer">Simulated marketplace &middot; USD ledger &middot; No real funds are transferred.</p>
      </div>
      <nav class="footer-col" aria-label="Marketplace">
        <h3>Marketplace</h3>
        <a href="/freelancers">Find talent</a>
        <a href="/projects">Find work</a>
        <a href="/gigs">Explore services</a>
      </nav>
      <nav class="footer-col" aria-label="Platform">
        <h3>Platform</h3>
        <a href="#workflow">How it works</a>
        <a href="#expertise">AI disciplines</a>
        <a href="#transparency">Payments &amp; reviews</a>
        <a href="#faq">FAQ</a>
      </nav>
      <nav class="footer-col" aria-label="Account">
        <h3>Account</h3>
        <a href="/login">Log in</a>
        <a href="/register">Create an account</a>
        <a href="/register">Hire a specialist</a>
        <a href="/register">Join as a freelancer</a>
      </nav>
    </div>
    <div class="container footer-base">
      <p>&copy; 2026 AIFL. All marketplace records shown are demonstration data.</p>
    </div>
  </footer>

  <script src="<?= e(asset_url('marketing/hero.js')) ?>" defer></script>
  <script src="<?= e(asset_url('marketing/site.js')) ?>" defer></script>
</body>
</html>
