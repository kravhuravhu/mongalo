@extends('layouts.v160.app')

@section('title', "Arthur Mongalo Story | " . config('seo.site_name'))

@section('meta_description', "Arthur Mongalo's testimony: responding to the call to faith, seeking assurance, learning to serve, and a lifetime response to the Great Commission — the Blood, the Water, and the Spirit.")

@section('meta_image', secure_asset('images/arthur-mongalo-landscape.jpg'))

@section('page-class', 'page-about')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700;800;900&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ secure_asset('css/v160/about.css') }}">
@endpush

@section('content')
    @php
        $story = [
            [
                'id' => 'movement-search',
                'movement' => 'The Search',
                'subtitle' => 'Where the story begins',
                'sections' => [
                    [
                        'title' => 'My beginnings — a life of responsibility',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'My story did not begin behind a pulpit. It began in the ordinary circumstances of life, shaped by responsibility, ambition, education, hard work and an enduring search for purpose.'],
                            ['type' => 'p', 'text' => 'I pursued Electrical Engineering, specialising in Process Instrumentation, postgraduate studies in Business Management and Project Management, and professional development in wireless broadband technologies. I built a career in engineering, telecommunications and business and established successful companies. My journey took me to Mozambique, Botswana, Lesotho, Zimbabwe, Zambia, Ghana and the United Kingdom.'],
                            ['type' => 'p', 'text' => 'But beneath these visible milestones was another journey — my journey with God. In truth, faith was the foundation of my life even when I did not fully understand what God was doing within me.'],
                        ],
                    ],
                    [
                        'title' => 'The boy who kept coming forward',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'During the 1990s, before I had reached my teenage years, a travelling evangelist named Phenius Moloto visited our village. At the conclusion of his services he invited people to receive Jesus Christ. I responded. The following day I came forward again. On the third day, again. On the fourth day, the ushers stopped me and told me I was already saved.'],
                            ['type' => 'quote', 'text' => 'I had responded to the invitation, but I did not yet understand the assurance that should accompany the response.'],
                            ['type' => 'p', 'text' => 'All I knew was that I wanted Jesus, desperately. I had a sincere heart and an intense longing for God, but I did not yet understand salvation.'],
                        ],
                    ],
                    [
                        'title' => 'Repeated baptisms and the hunger for certainty',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'Around 1997 or 1998, I attended Bethesda Christian Centre, associated with Pastor Clement Ibe, where I made a more conscious decision to be born again. In 1999 I was baptised in a portable plastic pool. Yet the experience did not resemble the Jordan River I had imagined from Scripture.'],
                            ['type' => 'p', 'text' => 'Between approximately 2002 and 2004 I was baptised again by Pastor Luke Dikgale at Molopoludi Church, then known as Christ Centred, in a village water catchment or ephemeral pond. I was sincere, but I was still searching for assurance.'],
                            ['type' => 'p', 'text' => 'In my cell group I had watched elderly women whose experience of the Holy Spirit stirred a longing within me. I prayed and fasted, yet felt I had not received what I sought. In 2001, at Christian Family Church, I responded to an altar call by Apostle Theo Wolmarans. I experienced what I believe was the Holy Spirit in a profoundly tangible way — waves of glory, and words in a language I did not understand rising involuntarily from within me.'],
                            ['type' => 'quote', 'text' => 'It was as though I had begun living in two realities at the same time — the visible world and a spiritual reality of which I had become increasingly conscious.'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'movement-foundation',
                'movement' => 'The Foundation',
                'subtitle' => 'Understanding the Blood, the Water and the Spirit',
                'sections' => [
                    [
                        'title' => 'The Blood, the Water and the Spirit',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'I began studying the blood covenants of the Old Testament, the New Covenant through Jesus Christ, the significance of water baptism, and the person and work of the Holy Spirit. I wanted to understand the meaning of the experiences I had repeated or sought so intensely.'],
                            ['type' => 'p', 'text' => 'I came to see that my years of searching might become the very testimony through which someone else would find clarity.'],
                        ],
                    ],
                    [
                        'title' => 'Learning to serve before leading',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'From 2006 to 2012, I served at Emmanuel Christian Church under Apostle Vincent Loate, working as a sound technician and in cell group leadership. Apostle Loate challenged me to serve the Lord and introduced me to broader ministry experiences, including international trips.'],
                            ['type' => 'p', 'text' => 'In 2012 our family relocated to Polokwane for business commitments and worshipped at God\'s Tabernacle under Dr David Molutsi. I also attended the first year of CFC Bible School. In 2016 we established Remnants Gathering Fellowship Church in Ga-Makanye Village near the University of Limpopo, later renaming it Christ Tabernacle.'],
                            ['type' => 'p', 'text' => 'In 2025 I handed over the congregation to God\'s Presence Ministries, associated with Reverend Cornelius Maphoto of His Presence Ministries. It subsequently rebranded as His Presence Ministries. I understood the transition through two words: redirection and collaboration.'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'movement-mandate',
                'movement' => 'The Mandate',
                'subtitle' => 'The Great Commission becomes personal',
                'sections' => [
                    [
                        'title' => 'A personal mandate',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'The Great Commission began confronting me personally. Not what my church would do, nor what a denomination would achieve, but what I, Arthur Mongalo, would dedicate my life to doing. I could use my professional experience, business relationships, books, resources and testimony to share the Gospel and collaborate with existing churches.'],
                            ['type' => 'quote', 'text' => 'What is your personal Gospel vision? How are you making Christ visible through your life?'],
                        ],
                    ],
                    [
                        'title' => 'My lifetime vision',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'I aspire to distribute 500,000 free Bibles, lead 1,000,000 people to Christ, facilitate 1,000,000 water baptisms, and facilitate the baptism of the Holy Spirit for 1,000,000 believers. These are lifetime goals, not achievements I claim to have completed. They will require collaboration, prayer and faithfulness.'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'movement-mission',
                'movement' => 'The Mission',
                'subtitle' => 'Building for others what I once could not find',
                'sections' => [
                    [
                        'title' => 'The birth of iN',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'I desire to build iN, a worldwide, non-denominational community for people who seek biblical understanding, spiritual growth and fellowship. It will not replace the local church. I want it to be a place where sincere questions are welcomed and no one has to pretend to understand what they have never been taught.'],
                        ],
                    ],
                    [
                        'title' => 'Books, teaching and outreach',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'Through My Salvation Companion, Divine Identity, Bible distribution, Gospel literature, teaching and baptism preparation, I desire to make the lessons of my journey useful to others.'],
                        ],
                    ],
                    [
                        'title' => 'A mission that cannot be ignored',
                        'blocks' => [
                            ['type' => 'p', 'text' => 'I do not tell this story because I have always understood everything correctly. I share it because I know what it means to be sincere, hungry for God and yet uncertain.'],
                            ['type' => 'p', 'text' => 'I want to look back at the end of my earthly journey knowing that I did not merely admire the Great Commission from a distance. I responded to it.'],
                            ['type' => 'quote', 'text' => 'The Blood. The Water. The Spirit.'],
                        ],
                    ],
                ],
            ],
        ];

        $timeline = [
            ['year' => '1990s', 'title' => 'The boy who kept coming forward', 'text' => 'Responded to the altar call of travelling evangelist Phenius Moloto four days in a row. The ushers told him he was already saved.'],
            ['year' => '1997–1999', 'title' => 'Bethesda and the hunger for certainty', 'text' => 'A more conscious decision at Bethesda Christian Centre under Pastor Clement Ibe. Baptised in 1999 in a portable plastic pool.'],
            ['year' => '2001', 'title' => 'Encounter with the Holy Spirit', 'text' => 'At Christian Family Church, responded to an altar call by Apostle Theo Wolmarans and experienced the Holy Spirit in a profoundly tangible way.'],
            ['year' => '2002–2004', 'title' => 'Baptism at Molopoludi', 'text' => 'Baptised again by Pastor Luke Dikgale at Molopoludi Church, then known as Christ Centred.'],
            ['year' => '2006–2012', 'title' => 'Serving and learning', 'text' => 'Served at Emmanuel Christian Church under Apostle Vincent Loate as a sound technician and in cell group leadership.'],
            ['year' => '2012', 'title' => 'A new city, a new fellowship', 'text' => 'Family relocated to Polokwane; worshipped at God\'s Tabernacle under Dr David Molutsi. Attended the first year of CFC Bible School.'],
            ['year' => '2016', 'title' => 'Remnants Gathering Fellowship', 'text' => 'Established Remnants Gathering Fellowship Church in Ga-Makanye Village near the University of Limpopo, later renamed Christ Tabernacle.'],
            ['year' => '2025', 'title' => 'Handover to God\'s Presence Ministries', 'text' => 'Handed the congregation to God\'s Presence Ministries under Reverend Cornelius Maphoto. Understood through two words: redirection and collaboration.'],
        ];

        $facts = [
            'Studied Electrical Engineering, specialising in Process Instrumentation.',
            'Postgraduate studies in Business Management and Project Management, with professional development in wireless broadband technologies.',
            'Built a career in engineering, telecommunications and business; established successful companies.',
            'Has travelled to Mozambique, Botswana, Lesotho, Zimbabwe, Zambia, Ghana and the United Kingdom.',
            'Served at Emmanuel Christian Church under Apostle Vincent Loate from 2006 to 2012.',
            'Led a church in Limpopo for nine years — Remnants Gathering Fellowship, later Christ Tabernacle.',
            'Handed the congregation to God\'s Presence Ministries in 2025 under Reverend Cornelius Maphoto.',
            'Married for over 19 years, with three children. An ordained pastor and published author.',
        ];

        $vision = [
            ['num' => '500,000', 'title' => 'Free Bibles', 'text' => 'Making Scripture accessible to those who need it.'],
            ['num' => '1,000,000', 'title' => 'People led to Christ', 'text' => 'Sharing the Gospel through conversations, outreach and partnerships.'],
            ['num' => '1,000,000', 'title' => 'Water baptisms', 'text' => 'Helping believers understand and take this step with conviction.'],
            ['num' => '1,000,000', 'title' => 'Holy Spirit baptisms', 'text' => 'Teaching, encouraging and praying with believers seeking the Holy Spirit.'],
        ];

        $witnesses = [
            ['symbol' => 'I.', 'title' => 'The Blood', 'text' => 'The covenants of Scripture, redemption, and the New Covenant through Jesus Christ.', 'tags' => 'REDEMPTION · COVENANT'],
            ['symbol' => 'II.', 'title' => 'The Water', 'text' => 'Understanding immersion, burial with Christ, and walking in newness of life.', 'tags' => 'IDENTIFICATION · NEW LIFE'],
            ['symbol' => 'III.', 'title' => 'The Spirit', 'text' => 'Exploring the Holy Spirit\'s presence, power and the believer\'s spiritual life.', 'tags' => 'INFILLING · ENCOUNTER'],
        ];
    @endphp

    <div class="about">
        <div class="about__overly-bg">
            <div class="about__stage-bg">
                <img src="images/download.png" alt="Misty mountains at dawn" class="about__stage-img">
                <div class="about__stage-overlay"></div>
            </div>

            {{-- ─── HEADER ─── --}}
            <header class="about__header">
                <a href="{{ route('home') }}" class="about__back">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Back to Home
                </a>
                <div class="about__header-right">
                    <span class="about__header-label">Ministry Testimony Archive</span>
                    <a href="{{ route('home') }}" class="about__brand-mark" aria-label="Arthur Mongalo, home">AM</a>
                </div>
            </header>

            {{-- ─── WATERMARK ─── --}}
            <div class="about__watermark">
                <h1 class="about__watermark-text">Personal Testimony</h1>
            </div>

            <div class="about__main">
                <div class="about__stage">
                    <div class="about__container about__stage-content">

                        {{-- ─── HERO ─── --}}
                        <section class="about__card about__hero about__reveal">
                            <div class="about__hero-portrait-col">
                                <div class="about__portrait">
                                    <div class="about__portrait-inner">
                                        <img src="images/am_1230912809282342903nv.png" alt="Arthur Mongalo portrait" class="about__portrait-img">
                                    </div>
                                    <div class="about__portrait-badge">Pastor &amp; Author</div>
                                </div>
                            </div>
                            <div class="about__hero-content">
                                <div class="about__hero-eyebrow">
                                    <span class="about__hero-name">A Personal Response to the Great Commission</span>
                                    <span class="about__hero-line"></span>
                                </div>
                                <h2 class="about__hero-title">One life. One calling. <span>Many souls.</span></h2>
                                <blockquote class="about__hero-quote">
                                    My journey began with a young boy searching for assurance. Today, that same hunger has become a lifetime mission: to share the Gospel, teach the mystery of the Blood, Water and Spirit, and help others discover their identity in Christ.
                                </blockquote>
                            </div>
                        </section>

                        {{-- ─── NARRATIVE + JOURNEY PHOTO (editorial style) ─── --}}
                        <section class="about__narrative about__narrative--editorial">
                            <div class="about__narrative-grid">
                                <div class="about__narrative-copy">
                                    <span class="about__chapter-index about__reveal">I — Where it began</span>
                                    <h3 class="about__section-title about__reveal">The boy who kept <span>coming forward.</span></h3>
                                    <p class="about__passage about__reveal">
                                        During the 1990s, a travelling evangelist named Phenius Moloto visited our village. At the conclusion of his services he invited people to receive Jesus Christ. I responded. The following day I came forward again. On the third day, again. On the fourth day, the ushers stopped me and told me I was already saved.
                                    </p>
                                    <p class="about__passage about__reveal">
                                        All I knew was that I wanted Jesus, desperately. I had a sincere heart and an intense longing for God, but I did not yet understand salvation. Years of searching, repeated baptisms and an unforgettable encounter with the Holy Spirit would transform those questions into a personal calling.
                                    </p>
                                </div>
                                <div class="about__journey about__reveal">
                                    <div class="about__journey-frame">
                                        <img src="images/journey-photo.jpg" alt="Arthur Mongalo arriving in a new city with his bags, at the beginning of a new chapter" class="about__journey-img">
                                        <div class="about__journey-label">
                                            <span>The Journey</span>
                                            <small>A life in pursuit of God</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                    </div>
                </div>
            </div>
        </div>

        <div class="about__container about__body">
            <div class="about__divider"></div>

            {{-- ─── VIDEO SECTION (cinematic) ─── --}}
            <!-- <section class="about__film about__film--cinematic about__reveal" id="film">
                <div class="about__film-head">
                    <span class="about__film-tag">
                        <span class="about__film-rec"></span>
                        Feature Film · 25 seconds
                    </span>
                    <h3 class="about__section-title about__section-title--bold">From searching <span>to purpose.</span></h3>
                    <p>A short visual introduction to the experiences that shaped my understanding of salvation, water baptism and the Holy Spirit.</p>
                </div>
                <div class="about__film-frame">
                    <video
                        class="about__film-video"
                        controls
                        playsinline
                        preload="metadata"
                        poster="images/photo_thmbvid8971230912809282342903nv.png">
                        <source src="assets/vision-story.mp4" type="video/mp4">
                        Your browser does not support video playback.
                    </video>
                    <button type="button" class="about__film-overlay" data-video-play aria-label="Play the story">
                        <span class="about__film-logo">
                            <span class="about__film-ring about__film-ring--outer"></span>
                            <span class="about__film-ring about__film-ring--inner"></span>
                            <span class="about__film-monogram">AM</span>
                        </span>
                        <span class="about__film-play-label">Watch the Story</span>
                    </button>
                </div>
                <p class="about__film-caption">Concept film · Captioned and silent · A longer narrated edition is planned.</p>
            </section>

            <div class="about__divider"></div> -->

            {{-- ─── TABS ─── --}}
            <section class="about__tabs">
                <div class="about__tabbar" role="tablist">
                    <button type="button" class="about__tab is-active" role="tab" aria-selected="true" data-tab="testimony">Full Testimony</button>
                    <button type="button" class="about__tab" role="tab" aria-selected="false" data-tab="timeline">Milestones Timeline</button>
                    <button type="button" class="about__tab" role="tab" aria-selected="false" data-tab="witnesses">Three Witnesses</button>
                </div>

                {{-- ─── TAB 1: FULL TESTIMONY (SLIDESHOW) ─── --}}
                <div class="about__pane about__pane--testimony about__card is-active" id="aboutPane-testimony" role="tabpanel">
                    <div class="about__testimony-intro about__reveal">
                        <span class="about__kicker">The Full Testimony</span>
                        <h3>From searching to <span>spiritual understanding.</span></h3>
                        <p>My testimony. My encounters. My calling. My response to the Great Commission.</p>
                    </div>

                    <div class="about__testimony">
                        <aside class="about__testimony-rail">
                            <div class="about__rail-inner">
                                <span class="about__rail-label">Movements</span>
                                <nav class="about__rail-nav">
                                    @foreach($story as $i => $movement)
                                        <a href="#{{ $movement['id'] }}"
                                           class="about__rail-link{{ $i === 0 ? ' is-active' : '' }}"
                                           data-movement="{{ $movement['id'] }}">
                                            <span class="about__rail-dot"></span>
                                            <span>{{ $movement['movement'] }}</span>
                                        </a>
                                    @endforeach
                                </nav>
                            </div>
                        </aside>

                        <div class="about__testimony-body">
                            @foreach($story as $i => $movement)
                                <section class="about__movement{{ $i === 0 ? ' is-current' : '' }}"
                                         id="{{ $movement['id'] }}"
                                         data-movement>
                                    <header class="about__movement-head">
                                        <span class="about__movement-ornament">✦</span>
                                        <span class="about__movement-label">{{ $movement['movement'] }}</span>
                                        <span class="about__movement-sub">{{ $movement['subtitle'] }}</span>
                                    </header>

                                    @foreach($movement['sections'] as $section)
                                        <article class="about__chapter">
                                            <h4 class="about__chapter-title">{{ $section['title'] }}</h4>
                                            @foreach($section['blocks'] as $block)
                                                @if($block['type'] === 'quote')
                                                    <blockquote class="about__pullquote">
                                                        {{ $block['text'] }}
                                                    </blockquote>
                                                @else
                                                    <p>{{ $block['text'] }}</p>
                                                @endif
                                            @endforeach
                                        </article>
                                    @endforeach
                                </section>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ─── TAB 2: TIMELINE ─── --}}
                <div class="about__pane about__pane--timeline about__card" id="aboutPane-timeline" role="tabpanel">
                    <div class="about__timeline-mark">ARTHUR MONGALO</div>
                    <div class="about__timeline-list">
                        @foreach($timeline as $item)
                            <div class="about__timeline-item">
                                <span class="about__timeline-dot"></span>
                                <span class="about__timeline-year">{{ $item['year'] }}</span>
                                <h5 class="about__timeline-title">{{ $item['title'] }}</h5>
                                <p class="about__timeline-text">{{ $item['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ─── TAB 3: THREE WITNESSES (cream cards) ─── --}}
                <div class="about__pane about__pane--witnesses about__card" id="aboutPane-witnesses" role="tabpanel">
                    <div class="about__witnesses-head">
                        <span class="about__kicker">Foundations of Faith</span>
                        <h3 class="about__section-title">Three Witnesses. <span>One Unfolding Mystery.</span></h3>
                        <p>A deeper exploration of the biblical significance of the Blood, Water and Spirit, drawn from my own search for understanding.</p>
                    </div>
                    <div class="about__witnesses-grid">
                        @foreach($witnesses as $w)
                            <div class="about__witness">
                                <span class="about__witness-symbol">{{ $w['symbol'] }}</span>
                                <h5>{{ $w['title'] }}</h5>
                                <p>{{ $w['text'] }}</p>
                                <span class="about__witness-tags">{{ $w['tags'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="about__divider"></div>

            {{-- ─── VISION STATS (warm cream panel) ─── --}}
            <section class="about__pillars about__pillars--cream">
                <div class="about__pillars-head about__reveal">
                    <span class="about__kicker">A Lifetime Mandate</span>
                    <h3 class="about__section-title about__section-title--bold">My response to the <span>Great Commission.</span></h3>
                    <p>Not merely what a church or denomination might do. What will I personally devote my life to doing? These are my aspirations, and an invitation to collaborate.</p>
                </div>
                <div class="about__pillars-grid about__pillars-grid--four">
                    @foreach($vision as $v)
                        <div class="about__pillar about__pillar--vision about__reveal">
                            <div class="about__pillar-main">
                                <span class="about__pillar-num">{{ $v['num'] }}</span>
                                <h4>{{ $v['title'] }}</h4>
                                <p>{{ $v['text'] }}</p>
                            </div>
                            <span class="about__pillar-ref">LIFETIME TARGET</span>
                        </div>
                    @endforeach
                </div>
                <p class="about__pillars-note">These are lifetime vision targets, not verified totals achieved.</p>
            </section>

            {{-- ─── QUICK FACTS (clean spec-sheet list) ─── --}}
            <section class="about__facts about__facts--chips">
                <div class="about__facts-head about__reveal">
                    <span class="about__kicker">Quick Facts</span>
                    <h3 class="about__section-title about__section-title--bold">A Few Things <span>About Me</span></h3>
                </div>
                <div class="about__facts-grid">
                    @foreach($facts as $index => $fact)
                        <div class="about__fact-chip about__reveal">
                            <span class="about__fact-chip-num">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <p>{{ $fact }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- ─── CLOSING NOTE (cream letter + wax seal) ─── --}}
            <section class="about__note about__note--letter about__reveal">
                <div class="about__note-inner">
                    <span class="about__note-kicker">A Closing Word</span>
                    <h3 class="about__note-title">"I want to look back at the end of my earthly journey knowing that I did not merely admire the Great Commission from a distance. I responded to it."</h3>
                    <p>I do not tell this story because I have always understood everything correctly. I share it because I know what it means to be sincere, hungry for God and yet uncertain.</p>
                    <div class="about__note-foot">
                        <div>
                            <span class="about__note-name">Arthur Mongalo</span>
                            <span class="about__note-role">Founder &amp; Servant</span>
                        </div>
                        <span class="about__note-seal" aria-hidden="true">AM</span>
                    </div>
                </div>
            </section>

            {{-- ─── CALL TO ACTION (slate block) ─── --}}
            <section class="about__actions about__actions--slate about__reveal">
                <span class="about__actions-label">Continue the Journey</span>
                <h3 class="about__actions-title">Where to from <span>here?</span></h3>
                <div class="about__actions-buttons">
                    <a href="{{ route('books.index') }}" class="about__btn about__btn--primary">Explore Books &amp; Teachings</a>
                    <a href="{{ route('community') }}" class="about__btn about__btn--ghost">Join the iN Community</a>
                    <a href="{{ route('invite') }}" class="about__btn about__btn--ghost">Invite Arthur to Speak</a>
                </div>
            </section>
        </div>

        <footer class="about__footer">
            <div class="about__footer-inner">
                <div class="about__footer-brand">
                    <span class="about__footer-mark">AM</span>
                    <span>Arthur Mongalo Ministry</span>
                </div>
                <p>&copy; {{ date('Y') }} Arthur Mongalo. All rights reserved. Personal Testimony Archive.</p>
                <div class="about__footer-links">
                    <a href="{{ route('privacy') }}">Privacy</a>
                    <a href="{{ route('terms') }}">Terms</a>
                    <a href="{{ route('contact') }}">Contact Ministry</a>
                </div>
            </div>
        </footer>
    </div>
@endsection

@push('scripts')
    <script src="{{ secure_asset('js/v160/about.js') }}"></script>
@endpush