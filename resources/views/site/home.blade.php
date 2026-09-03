@extends('site.layout')
@section('body_class', 'is-home bg-slate-50 relative')

@section('ticker')
@php
    $tickerItems = $ads->concat($tenders)->concat($news)->take(8);
@endphp
@if($tickerItems->isNotEmpty())
<div class="news-ticker" aria-label="Latest updates">
    <div class="ticker-badge">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
        UPDATES
    </div>
    <div class="ticker-content">
        <div class="ticker-scroll">
            @foreach($tickerItems->concat($tickerItems) as $item)
                <a href="{{ route('site.notice', $item->slug) }}">{{ $item->title }}</a>
                <span class="separator">|</span>
            @endforeach
        </div>
    </div>
</div>
@endif
@endsection

@section('content')

<!-- ═══════════════════════════════════════════
     HERO SECTION — Full-width Image / Video Slider
     ═══════════════════════════════════════════ -->
@php
    $heroVideoUrl = $cms->heroVideoUrl();
    $heroShowVideo = $cms->heroShowVideo();
    $videoDurationMs = $cms->heroVideoDuration() * 1000;
    $slideDurationMs = $cms->heroSlideDuration() * 1000;
    $heroAutoplay = $cms->heroAutoplay();

    $defaultBadge = $cms->heroBadge();
    $defaultTitle = $cms->heroTitle();
    $defaultPrograms = $cms->heroPrograms();
    $defaultNote = $cms->heroNote();
    $defaultCta1Text = $cms->heroCta1Text();
    $defaultCta1Url = $cms->heroCta1Url();
    $defaultCta2Text = $cms->heroCta2Text();
    $defaultCta2Url = $cms->heroCta2Url();

    $slides = collect();

    // 1. Check if active Banners exist from CmsBanner resource
    $activeBanners = $cms->banners();
    if ($activeBanners->isNotEmpty()) {
        foreach ($activeBanners as $banner) {
            $mediaUrl = $banner->mediaUrl();
            if (empty($mediaUrl)) {
                continue;
            }

            $isVideo = $banner->isVideo();
            $durationMs = ($banner->duration ?: ($isVideo ? $cms->heroVideoDuration() : $cms->heroSlideDuration())) * 1000;

            $slides->push([
                'type' => $isVideo ? 'video' : 'image',
                'url' => $mediaUrl,
                'duration' => $durationMs,
                'badge' => $banner->badge,
                'title' => $banner->title,
                'programs' => $banner->subtitle,
                'note' => $banner->note,
                'cta1_text' => $banner->button_text,
                'cta1_url' => $banner->link_url,
                'cta2_text' => $banner->button2_text,
                'cta2_url' => $banner->button2_url,
            ]);
        }
    }

    // 2. If no banners, check hero video & images from Website Settings
    if ($slides->isEmpty()) {
        if ($heroShowVideo && filled($heroVideoUrl)) {
            $slides->push([
                'type' => 'video',
                'url' => $heroVideoUrl,
                'duration' => $videoDurationMs,
            ]);
        }

        $uploadedImages = $cms->heroImages();
        if (!empty($uploadedImages)) {
            foreach ($uploadedImages as $img) {
                $slides->push([
                    'type' => 'image',
                    'url' => $img,
                    'duration' => $slideDurationMs,
                ]);
            }
        }
    }

    // 3. Fallback to default packaged images if no slides are uploaded yet
    if ($slides->isEmpty()) {
        $defaultImages = [
            asset('images/hero_manufacturing_1786536810610.png'),
            asset('images/training_students_1786536823765.png'),
            asset('images/campus_building_1786536971665.png'),
        ];

        foreach ($defaultImages as $img) {
            $slides->push([
                'type' => 'image',
                'url' => $img,
                'duration' => $slideDurationMs,
            ]);
        }
    }
@endphp

<section class="hero-section"
    @mouseenter="hovered = true; stopTimer()"
    @mouseleave="hovered = false; if (autoplay) startTimer()"
    x-data="{
        currentSlide: 0,
        slides: @js($slides),
        autoplay: @js($heroAutoplay),
        hovered: false,
        timer: null,
        defaultBadge: @js($defaultBadge),
        defaultTitle: @js($defaultTitle),
        defaultPrograms: @js($defaultPrograms),
        defaultNote: @js($defaultNote),
        defaultCta1Text: @js($defaultCta1Text),
        defaultCta1Url: @js($defaultCta1Url),
        defaultCta2Text: @js($defaultCta2Text),
        defaultCta2Url: @js($defaultCta2Url),

        init() {
            if (this.autoplay) {
                this.startTimer();
            }
        },
        get current() {
            return this.slides[this.currentSlide] || {};
        },
        get badge() {
            return this.current.badge || this.defaultBadge;
        },
        get title() {
            return this.current.title || this.defaultTitle;
        },
        get programs() {
            return this.current.programs || this.defaultPrograms;
        },
        get note() {
            return this.current.note || this.defaultNote;
        },
        get cta1Text() {
            return this.current.cta1_text || this.defaultCta1Text;
        },
        get cta1Url() {
            return this.current.cta1_url || this.defaultCta1Url;
        },
        get cta2Text() {
            return this.current.cta2_text || this.defaultCta2Text;
        },
        get cta2Url() {
            return this.current.cta2_url || this.defaultCta2Url;
        },
        stopTimer() {
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }
        },
        startTimer() {
            this.stopTimer();
            if (!this.autoplay || this.slides.length <= 1) return;
            const slide = this.current;
            const duration = slide ? (slide.duration || 5000) : 5000;
            
            if (slide && slide.type === 'video' && this.$refs.bgVideo) {
                this.$refs.bgVideo.currentTime = 0;
                this.$refs.bgVideo.play().catch(() => {});
            }

            this.timer = setTimeout(() => {
                this.next();
            }, duration);
        },
        next() {
            if (this.slides.length <= 1) return;
            this.currentSlide = (this.currentSlide + 1) % this.slides.length;
            this.startTimer();
        },
        prev() {
            if (this.slides.length <= 1) return;
            this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
            this.startTimer();
        },
        goto(i) {
            this.currentSlide = i;
            this.startTimer();
        }
    }">
    <!-- Slides -->
    <template x-for="(slide, index) in slides" :key="index">
        <div class="hero-slide" :class="{ 'active': currentSlide === index }">
            <template x-if="slide.type === 'video'">
                <video x-ref="bgVideo" class="w-full h-full object-cover" autoplay muted loop playsinline>
                    <source :src="slide.url">
                </video>
            </template>
            <template x-if="slide.type === 'image'">
                <img :src="slide.url" :alt="'Slide ' + (index + 1)">
            </template>
        </div>
    </template>

    <!-- Overlay -->
    <div class="hero-overlay"></div>

    <!-- Content -->
    <div class="hero-content">
        <template x-if="badge">
            <div class="hero-badge" x-text="badge"></div>
        </template>
        @if($defaultBadge)
            <div class="hero-badge" x-show="!$data" x-cloak>{!! e($defaultBadge) !!}</div>
        @endif

        <h1 class="hero-title" x-html="title">{!! $defaultTitle !!}</h1>

        <template x-if="programs">
            <div class="hero-programs" x-html="programs"></div>
        </template>
        @if($defaultPrograms)
            <div class="hero-programs" x-show="!$data" x-cloak>{!! $defaultPrograms !!}</div>
        @endif

        <template x-if="note">
            <p class="hero-loan-text" x-text="note"></p>
        </template>
        @if($defaultNote)
            <p class="hero-loan-text" x-show="!$data" x-cloak>{!! e($defaultNote) !!}</p>
        @endif

        <div class="hero-ctas">
            <template x-if="cta1Text && cta1Url">
                <a :href="cta1Url" class="btn-white-outline" x-text="cta1Text"></a>
            </template>
            @if($defaultCta1Text && $defaultCta1Url)
                <a href="{{ $defaultCta1Url }}" class="btn-white-outline" x-show="!$data" x-cloak>{{ $defaultCta1Text }}</a>
            @endif

            <template x-if="cta2Text && cta2Url">
                <a :href="cta2Url" class="btn-orange">
                    <span x-text="cta2Text"></span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </a>
            </template>
            @if($defaultCta2Text && $defaultCta2Url)
                <a href="{{ $defaultCta2Url }}" class="btn-orange" x-show="!$data" x-cloak>
                    {{ $defaultCta2Text }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </a>
            @endif
        </div>
    </div>

    <!-- Arrows -->
    <template x-if="slides.length > 1">
        <div>
            <button @click="prev()" class="hero-arrow prev" aria-label="Previous slide">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </button>
            <button @click="next()" class="hero-arrow next" aria-label="Next slide">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </button>
        </div>
    </template>

    <!-- Dots -->
    <template x-if="slides.length > 1">
        <div class="hero-dots">
            <template x-for="(slide, index) in slides" :key="'dot-' + index">
                <button @click="goto(index)" class="hero-dot" :class="{ 'active': currentSlide === index }" :aria-label="'Go to slide ' + (index + 1)"></button>
            </template>
        </div>
    </template>
</section>


<!-- ═══════════════════════════════════════════
     QUICK ACTION CARDS
     ═══════════════════════════════════════════ -->
<section class="quick-cards">
    <div class="quick-cards-grid">
        <a href="{{ route('site.page', 'admission') }}" class="quick-card">
            <div class="quick-card-icon qc-green">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            </div>
            <div class="quick-card-text">
                <h3>Apply for Admission</h3>
                <p>Start your skill journey today</p>
            </div>
        </a>
        <a href="{{ route('site.courses') }}" class="quick-card">
            <div class="quick-card-icon qc-blue">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            </div>
            <div class="quick-card-text">
                <h3>Browse Qualifications</h3>
                <p>NSQF aligned skill courses</p>
            </div>
        </a>
        <a href="{{ route('site.notices', 'advertisement') }}" class="quick-card">
            <div class="quick-card-icon qc-teal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            </div>
            <div class="quick-card-text">
                <h3>Exam Schedules</h3>
                <p>View upcoming assessments</p>
            </div>
        </a>
        <a href="{{ url('/admin') }}" class="quick-card">
            <div class="quick-card-icon qc-red">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <div class="quick-card-text">
                <h3>ERP Login</h3>
                <p>Training partner & student portal</p>
            </div>
        </a>
    </div>
</section>


<!-- ═══════════════════════════════════════════
     STATS BANNER
     ═══════════════════════════════════════════ -->
<section class="py-16 relative z-10 bg-white mt-12">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
            <div class="text-center animate-reveal" style="animation-delay: 0.1s" x-data="{ count: 0 }" x-intersect="const i = setInterval(() => { if (count < 30) count++; else clearInterval(i); }, 40)">
                <div class="text-4xl font-extrabold text-cttc-accent mb-1" x-text="count + '+'">0</div>
                <div class="text-sm font-medium text-slate-500 uppercase tracking-wide">Years of Training</div>
            </div>
            <div class="text-center animate-reveal" style="animation-delay: 0.2s" x-data="{ count: 0 }" x-intersect="const i = setInterval(() => { if (count < 7) count++; else clearInterval(i); }, 150)">
                <div class="text-4xl font-extrabold text-cttc-navy mb-1" x-text="count + '+'">0</div>
                <div class="text-sm font-medium text-slate-500 uppercase tracking-wide">Extension Centres</div>
            </div>
            <div class="text-center animate-reveal" style="animation-delay: 0.3s" x-data="{ count: 0 }" x-intersect="const i = setInterval(() => { if (count < 100) count += Math.floor(Math.random() * 5 + 1); else { count = 100; clearInterval(i); } }, 30)">
                <div class="text-4xl font-extrabold text-cttc-blue mb-1" x-text="count + '+'">0</div>
                <div class="text-sm font-medium text-slate-500 uppercase tracking-wide">Skill Programmes</div>
            </div>
            <div class="text-center animate-reveal flex flex-col justify-center" style="animation-delay: 0.4s">
                <div class="text-2xl font-extrabold text-cttc-navy mb-1">MSME</div>
                <div class="text-sm font-medium text-slate-500 uppercase tracking-wide">Technology Centre</div>
            </div>
        </div>
    </div>
</section>


<!-- ═══════════════════════════════════════════
     CITIZEN SERVICES — Bento Grid
     ═══════════════════════════════════════════ -->
<section class="py-24 relative z-10 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="section-heading animate-reveal">
            <div class="overline">Citizen Services</div>
            <h2>What would you like to do?</h2>
            <div class="underline-bar"></div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Large Feature Card -->
            <a href="{{ route('site.page', 'admission') }}" class="group relative col-span-1 md:col-span-2 row-span-2 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 min-h-[300px] flex items-end animate-reveal">
                <div class="absolute inset-0 bg-slate-900/40 group-hover:bg-slate-900/20 transition-colors z-10"></div>
                <img src="{{ asset('images/training_students_1786536823765.png') }}" alt="Admission" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                <div class="relative z-20 p-8 w-full bg-gradient-to-t from-slate-900 via-slate-900/80 to-transparent">
                    <div class="w-10 h-10 bg-cttc-accent/80 backdrop-blur-sm rounded-lg flex items-center justify-center text-white font-bold mb-4 border border-white/30">01</div>
                    <h3 class="text-2xl font-bold text-white mb-2">Admission</h3>
                    <p class="text-slate-200">Long-term, short-term and internship programmes.</p>
                </div>
            </a>

            <!-- Standard Cards -->
            @php
                $services = [
                    ['url' => route('site.page', 'training'), 'num' => '02', 'title' => 'Training', 'desc' => 'CAD/CAM, CNC, automation and tool engineering.', 'color' => 'bg-indigo-50 text-indigo-600', 'hover' => 'group-hover:bg-indigo-600 group-hover:text-white'],
                    ['url' => route('site.page', 'production'), 'num' => '03', 'title' => 'Production', 'desc' => 'Tools, moulds, jigs, fixtures and precision jobs.', 'color' => 'bg-emerald-50 text-emerald-600', 'hover' => 'group-hover:bg-emerald-600 group-hover:text-white'],
                    ['url' => route('site.notices', 'tender'), 'num' => '04', 'title' => 'Tenders', 'desc' => 'Live notices, vendor registration and downloads.', 'color' => 'bg-amber-50 text-amber-600', 'hover' => 'group-hover:bg-amber-600 group-hover:text-white'],
                    ['url' => route('site.downloads'), 'num' => '05', 'title' => 'Downloads', 'desc' => 'Brochures, calendars, reports and forms.', 'color' => 'bg-sky-50 text-sky-600', 'hover' => 'group-hover:bg-sky-600 group-hover:text-white'],
                    ['url' => route('site.gallery'), 'num' => '06', 'title' => 'Gallery', 'desc' => 'Campus, facilities and event photographs.', 'color' => 'bg-rose-50 text-rose-600', 'hover' => 'group-hover:bg-rose-600 group-hover:text-white'],
                    ['url' => route('site.team'), 'num' => '07', 'title' => 'Team CTTC', 'desc' => 'Leadership and departmental contacts.', 'color' => 'bg-purple-50 text-purple-600', 'hover' => 'group-hover:bg-purple-600 group-hover:text-white'],
                ];
            @endphp

            @foreach($services as $index => $srv)
                <a href="{{ $srv['url'] }}" class="group bg-white border border-slate-100 rounded-2xl p-6 hover:shadow-xl hover:border-slate-200 transition-all duration-300 animate-reveal" style="animation-delay: {{ 0.1 * ($index + 1) }}s">
                    <div class="w-12 h-12 rounded-xl {{ $srv['color'] }} flex items-center justify-center font-bold mb-6 transition-colors duration-300 {{ $srv['hover'] }}">
                        {{ $srv['num'] }}
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-2 group-hover:text-cttc-accent transition-colors">{{ $srv['title'] }}</h3>
                    <p class="text-sm text-slate-500">{{ $srv['desc'] }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>


<!-- ═══════════════════════════════════════════
     ABOUT / VISION SPLIT
     ═══════════════════════════════════════════ -->
<section class="py-24 relative z-10 overflow-hidden bg-cttc-navy text-white">
    <div class="absolute inset-0 z-0 opacity-20">
        <img src="{{ asset('images/campus_building_1786536971665.png') }}" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-cttc-navy via-cttc-navy/90 to-cttc-navy/60"></div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16">
            <div class="animate-reveal">
                <h2 class="text-cttc-accent font-semibold tracking-wide uppercase text-sm mb-2">About the Centre</h2>
                <p class="text-4xl font-bold mb-6">Practice makes perfect</p>
                <div class="w-16 h-1 bg-cttc-accent mb-8"></div>
                <div class="space-y-4 text-slate-300 text-lg font-light leading-relaxed mb-8">
                    <p>{!! nl2br(e($cms->setting('about_intro'))) !!}</p>
                    <p>{!! \Illuminate\Support\Str::limit(strip_tags($cms->setting('about_body')), 360) !!}</p>
                </div>
                <a href="{{ route('site.page', 'about-cttc') }}" class="inline-flex items-center gap-2 text-white font-medium hover:text-cttc-accent transition-colors group">
                    Read the full story 
                    <span class="w-8 h-px bg-current group-hover:w-12 transition-all"></span>
                </a>
            </div>
            
            <div class="flex items-center animate-reveal" style="animation-delay: 0.2s">
                <div class="bg-white/10 backdrop-blur-md border border-white/20 p-10 rounded-2xl w-full shadow-2xl relative overflow-hidden">
                    <div class="absolute -right-10 -top-10 w-40 h-40 bg-cttc-accent rounded-full mix-blend-overlay filter blur-3xl opacity-50"></div>
                    
                    <h2 class="text-cttc-accent font-semibold tracking-wide uppercase text-sm mb-2">Vision</h2>
                    <p class="text-3xl font-bold mb-6">Centre of Excellence</p>
                    <p class="text-slate-200 text-lg leading-relaxed italic">"{{ $cms->setting('vision') }}"</p>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ═══════════════════════════════════════════
     ADVERTISEMENTS & TENDERS
     ═══════════════════════════════════════════ -->
<section class="py-24 relative z-10 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="section-heading animate-reveal">
            <div class="overline">Updates</div>
            <h2>Advertisements & Tenders</h2>
            <div class="underline-bar"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Ads Feed -->
            <div class="bg-slate-50 rounded-2xl p-8 border border-slate-100 shadow-sm animate-reveal">
                <div class="flex justify-between items-center mb-8 pb-4 border-b border-slate-200">
                    <h3 class="text-xl font-bold text-cttc-navy flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-orange-100 text-cttc-accent flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg></span>
                        Advertisements
                    </h3>
                    <a href="{{ route('site.notices', 'advertisement') }}" class="text-sm font-semibold text-cttc-accent hover:text-cttc-accent-dark">View all &rarr;</a>
                </div>
                <div class="space-y-3">
                    @forelse($ads->take(5) as $item)
                        <a href="{{ route('site.notice', $item->slug) }}" class="group block p-4 rounded-xl bg-white hover:shadow-md border border-transparent hover:border-orange-200 transition-all">
                            <div class="flex justify-between items-start gap-4">
                                <strong class="text-slate-700 group-hover:text-cttc-accent transition-colors leading-tight text-sm">{{ $item->title }}</strong>
                                <span class="text-xs font-medium text-slate-400 whitespace-nowrap bg-slate-100 px-2 py-1 rounded-md">{{ optional($item->published_on)->format('d M Y') }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-slate-500 italic text-center">No advertisements yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tenders Feed -->
            <div class="bg-slate-50 rounded-2xl p-8 border border-slate-100 shadow-sm animate-reveal" style="animation-delay: 0.1s">
                <div class="flex justify-between items-center mb-8 pb-4 border-b border-slate-200">
                    <h3 class="text-xl font-bold text-cttc-navy flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-blue-100 text-cttc-blue flex items-center justify-center"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg></span>
                        Tender / Notice
                    </h3>
                    <a href="{{ route('site.notices', 'tender') }}" class="text-sm font-semibold text-cttc-accent hover:text-cttc-accent-dark">View all &rarr;</a>
                </div>
                <div class="space-y-3">
                    @forelse($tenders->take(5) as $item)
                        <a href="{{ route('site.notice', $item->slug) }}" class="group block p-4 rounded-xl bg-white hover:shadow-md border border-transparent hover:border-blue-200 transition-all">
                            <div class="flex justify-between items-start gap-4">
                                <strong class="text-slate-700 group-hover:text-cttc-blue transition-colors leading-tight text-sm">{{ $item->title }}</strong>
                                <span class="text-xs font-medium text-slate-400 whitespace-nowrap bg-slate-100 px-2 py-1 rounded-md">{{ optional($item->published_on)->format('d M Y') }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-slate-500 italic text-center">No tenders yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ═══════════════════════════════════════════
     FEATURE VIDEOS
     ═══════════════════════════════════════════ -->
@if($videos->isNotEmpty())
<section class="py-24 relative z-10 bg-cttc-navy text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16 animate-reveal">
            <h2 class="text-cttc-accent font-semibold tracking-wide uppercase text-sm mb-2">Watch</h2>
            <p class="text-4xl font-bold mb-4">Feature Videos</p>
            <div class="w-24 h-1.5 bg-cttc-accent mx-auto rounded-full"></div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($videos as $video)
                <a href="{{ $video->youtube_url }}" target="_blank" rel="noopener" class="group relative aspect-video rounded-2xl overflow-hidden bg-slate-800 block animate-reveal">
                    <img src="https://img.youtube.com/vi/{{ \Illuminate\Support\Str::after($video->youtube_url, 'v=') }}/maxresdefault.jpg" onerror="this.src='https://img.youtube.com/vi/{{ \Illuminate\Support\Str::after($video->youtube_url, 'v=') }}/hqdefault.jpg'" class="w-full h-full object-cover opacity-60 group-hover:scale-105 group-hover:opacity-80 transition-all duration-500">
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="w-16 h-16 rounded-full bg-red-600/90 text-white flex items-center justify-center group-hover:bg-red-600 transition-colors shadow-lg shadow-red-600/30">
                            <svg class="w-8 h-8 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                    </div>
                    <div class="absolute bottom-0 inset-x-0 p-6 bg-gradient-to-t from-slate-900 to-transparent">
                        <h4 class="font-bold text-lg group-hover:text-cttc-accent transition-colors">{{ $video->title }}</h4>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif


<!-- ═══════════════════════════════════════════
     QUICK LINKS / DOWNLOADS / PORTALS
     ═══════════════════════════════════════════ -->
<section class="py-20 relative z-10 bg-cttc-orange-light">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
            
            <div class="animate-reveal">
                <h3 class="text-lg font-bold text-cttc-navy mb-6 flex items-center gap-3"><span class="w-1.5 h-6 bg-cttc-accent rounded-full"></span>Important Links</h3>
                <div class="space-y-3">
                    @foreach($importantLinks as $link)
                        <a href="{{ $link->url }}" @if(str_starts_with($link->url, 'http')) target="_blank" rel="noopener" @endif class="block px-4 py-3 bg-white rounded-xl shadow-sm hover:shadow-md hover:border-orange-300 border border-transparent font-medium text-slate-700 hover:text-cttc-accent transition-all">{{ $link->title }}</a>
                    @endforeach
                    @foreach($mainMenu->take(6) as $item)
                        <a href="{{ $item->href() }}" class="block px-4 py-3 bg-white rounded-xl shadow-sm hover:shadow-md hover:border-orange-300 border border-transparent font-medium text-slate-700 hover:text-cttc-accent transition-all">{{ $item->label }}</a>
                    @endforeach
                </div>
            </div>
            
            <div class="animate-reveal" style="animation-delay: 0.1s">
                <h3 class="text-lg font-bold text-cttc-navy mb-6 flex items-center gap-3"><span class="w-1.5 h-6 bg-cttc-blue rounded-full"></span>Downloads</h3>
                <div class="space-y-3">
                    @foreach($downloads->take(7) as $file)
                        <a href="{{ $file->fileUrl() ?: route('site.downloads') }}" class="block px-4 py-3 bg-white rounded-xl shadow-sm hover:shadow-md hover:border-blue-200 border border-transparent font-medium text-slate-700 hover:text-cttc-blue transition-all line-clamp-1" title="{{ $file->title }}">{{ $file->title }}</a>
                    @endforeach
                    <a href="{{ route('site.downloads') }}" class="inline-block mt-4 font-bold text-cttc-accent hover:text-cttc-accent-dark">All downloads &rarr;</a>
                </div>
            </div>
            
            <div class="animate-reveal" style="animation-delay: 0.2s">
                <h3 class="text-lg font-bold text-cttc-navy mb-6 flex items-center gap-3"><span class="w-1.5 h-6 bg-emerald-600 rounded-full"></span>National Portals</h3>
                <div class="space-y-3">
                    @foreach($extraLinks as $link)
                        <a href="{{ $link->url }}" target="_blank" rel="noopener" class="block px-4 py-3 bg-white rounded-xl shadow-sm hover:shadow-md hover:border-emerald-200 border border-transparent font-medium text-slate-700 hover:text-emerald-600 transition-all flex justify-between items-center group">
                            {{ $link->title }}
                            <svg class="w-4 h-4 text-slate-400 group-hover:text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </a>
                    @endforeach
                </div>
                @if($cms->setting('gst_text'))
                    <div class="mt-8 p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-sm font-medium">
                        {!! $cms->setting('gst_text') !!}
                    </div>
                @endif
            </div>
            
        </div>
    </div>
</section>
@endsection
