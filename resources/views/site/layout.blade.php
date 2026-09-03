<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? ($cms->setting('org_short_name', 'CTTC Bhubaneswar')) }}</title>
    <meta name="description" content="{{ $description ?? $cms->setting('tagline') }}">
    <link rel="icon" type="image/png" href="{{ $cms->logoUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased selection:bg-orange-200 selection:text-orange-900 flex flex-col min-h-screen @yield('body_class')">
    <a class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 bg-cttc-accent text-white px-4 py-2 rounded z-50" href="#main">Skip to main content</a>
    
    <!-- Orange Accent Top Border -->
    <div class="top-accent-border"></div>

    <!-- Top Utility Bar -->
    <div class="utility-bar hidden md:block">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <div class="flex gap-6 items-center">
                <a href="https://www.india.gov.in/" target="_blank" rel="noopener" class="flex items-center gap-1.5">
                    <svg class="w-3 h-3 text-orange-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM4.332 8.027a6.012 6.012 0 011.912-2.706C6.512 5.73 6.974 6 7.5 6A1.5 1.5 0 019 7.5V8a2 2 0 004 0 2 2 0 011.523-1.943A5.977 5.977 0 0116 10c0 .34-.028.675-.083 1H15a2 2 0 00-2 2v2.197A5.973 5.973 0 0110 16v-2a2 2 0 00-2-2 2 2 0 01-2-2 2 2 0 00-1.668-1.973z" clip-rule="evenodd"/></svg>
                    भारत सरकार / Government of India
                </a>
                <a href="https://msme.gov.in/" target="_blank" rel="noopener">Ministry of MSME</a>
            </div>
            <div class="flex gap-4 items-center">
                <div class="flex items-center gap-1.5 mr-2 text-slate-400">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    <a href="mailto:{{ $cms->setting('email', 'cttc@cttc.gov.in') }}">{{ $cms->setting('email', 'cttc@cttc.gov.in') }}</a>
                </div>
                <div class="flex items-center gap-1.5 mr-2 text-slate-400">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                    {{ $cms->setting('phone', '91-674-2654700 to 2654772') }}
                </div>
                <div class="flex gap-2 mr-4 border-l border-slate-700 pl-4" aria-label="Text size">
                    <button type="button" data-font="sm" title="Decrease text" class="hover:text-white">A-</button>
                    <button type="button" data-font="md" title="Default text" class="hover:text-white font-medium text-sm">A</button>
                    <button type="button" data-font="lg" title="Increase text" class="hover:text-white">A+</button>
                </div>
                <a href="{{ url('/admin') }}" class="hover:text-white font-semibold text-orange-400 transition-colors">ERP Login</a>
                <a href="{{ route('site.contact') }}" class="hover:text-white transition-colors">Contact</a>
            </div>
        </div>
    </div>

    <!-- Sticky Header & Navigation Container -->
    <div class="sticky-header-wrapper" id="siteHead" x-data="{ mobileMenuOpen: false }">
        <!-- Main Header -->
        <header class="site-header">
            <div class="header-inner">
                <!-- Brand (Left) -->
                <a href="{{ route('site.home') }}" class="brand-group">
                    <img src="{{ $cms->logoUrl() }}" alt="CTTC logo">
                    <div class="brand-text">
                        <span class="brand-name">{{ $cms->setting('org_name', 'Central Tool Room & Training Centre, Bhubaneswar') }}</span>
                        <span class="brand-tagline">{{ $cms->setting('tagline', 'MSME Technology Centre — A Govt. of India Society') }}</span>
                    </div>
                </a>

                <!-- MSME Badge (Right) -->
                <div class="msme-badge">
                    <img src="{{ asset('images/msme_logo.png') }}" alt="MSME Logo">
                    <div class="msme-badge-text">
                        <span class="msme-badge-title">Ministry of MSME</span>
                        <span class="msme-badge-subtitle">Government of India</span>
                        <span class="msme-badge-subtitle">Govt. of India Society</span>
                    </div>
                </div>

                <!-- Mobile Menu Button -->
                <div class="flex lg:hidden items-center gap-4">
                    <a href="{{ url('/admin') }}" class="text-xs font-bold text-cttc-accent md:hidden">ERP Login</a>
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" class="text-slate-600 hover:text-slate-900 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="!mobileMenuOpen"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="mobileMenuOpen" x-cloak><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Nav -->
            <div x-show="mobileMenuOpen" x-collapse x-cloak class="mobile-menu lg:hidden">
                <div class="px-4 pt-2 pb-4 space-y-1">
                    <form action="{{ route('site.search') }}" method="get" class="mb-4 mt-2">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search courses, tenders..." class="w-full bg-slate-100 border-none rounded-lg py-2.5 px-4 text-sm focus:ring-2 focus:ring-orange-500">
                    </form>
                    @foreach($topMenu as $item)
                        <a href="{{ $item->href() }}" @if($item->open_in_new_tab) target="_blank" rel="noopener" @endif>
                            {{ $item->label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </header>

        <!-- Navigation Bar -->
        <nav class="nav-bar" aria-label="Primary">
            <div class="nav-bar-inner">
                <div class="nav-links">
                    @foreach($topMenu as $item)
                        <a href="{{ $item->href() }}" @if($item->open_in_new_tab) target="_blank" rel="noopener" @endif>
                            {{ $item->label }}
                        </a>
                    @endforeach
                </div>
                <div class="nav-search">
                    <form action="{{ route('site.search') }}" method="get">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search..." aria-label="Search">
                        <button type="submit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        </nav>
    </div>

    @yield('ticker')
    
    <main id="main" class="flex-grow w-full overflow-hidden">
        @yield('content')
    </main>

    <footer class="site-footer pt-16 pb-8 mt-auto">
        <div class="footer-deco"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
                <!-- Brand Col -->
                <div class="space-y-6">
                    <a href="{{ route('site.home') }}" class="flex items-center gap-3">
                        <div class="bg-white p-2 rounded-xl">
                            <img src="{{ $cms->logoUrl() }}" alt="CTTC logo" class="h-10 w-auto">
                        </div>
                        <div class="flex flex-col">
                            <span class="text-white font-bold text-lg leading-tight">{{ $cms->setting('org_short_name', 'CTTC Bhubaneswar') }}</span>
                            <span class="text-orange-400 text-xs font-semibold uppercase tracking-wider">MSME Technology Centre</span>
                        </div>
                    </a>
                    <p class="text-sm text-slate-400 leading-relaxed">{{ $cms->setting('org_name', 'Central Tool Room & Training Centre, Bhubaneswar') }} is a Govt. of India Society under the Ministry of MSME.</p>
                    <p class="text-sm text-slate-400 font-medium">{{ $cms->setting('address', 'B-36, Chandaka Industrial Area, Bhubaneswar-751024, Odisha') }}</p>
                    
                    <div class="flex gap-4 pt-2">
                        @if($cms->setting('whatsapp_url'))
                            <a href="{{ $cms->setting('whatsapp_url') }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center hover:bg-green-500 hover:text-white transition-colors" aria-label="WhatsApp">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
                            </a>
                        @endif
                        <a href="mailto:{{ $cms->setting('email', 'cttc@cttc.gov.in') }}" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center hover:bg-orange-500 hover:text-white transition-colors" aria-label="Email">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        </a>
                    </div>
                </div>

                <!-- Links Cols -->
                <div>
                    <h3 class="text-white font-semibold mb-6 tracking-wide uppercase text-sm">Quick Links</h3>
                    <ul class="space-y-3 text-sm">
                        @foreach($footerMenu as $item)
                            <li><a href="{{ $item->href() }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>{{ $item->label }}</a></li>
                        @endforeach
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-white font-semibold mb-6 tracking-wide uppercase text-sm">Citizen Services</h3>
                    <ul class="space-y-3 text-sm">
                        <li><a href="{{ route('site.page', 'admission') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>Admission</a></li>
                        <li><a href="{{ route('site.courses') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>Courses</a></li>
                        <li><a href="{{ route('site.notices', 'tender') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>Tenders</a></li>
                        <li><a href="{{ route('site.downloads') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>Downloads</a></li>
                        <li><a href="{{ route('site.page', 'rti') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>RTI</a></li>
                        <li><a href="{{ route('site.page', 'policies') }}" class="hover:text-orange-400 transition-colors inline-flex items-center gap-2 group"><span class="w-1.5 h-1.5 rounded-full bg-slate-700 group-hover:bg-orange-400 transition-colors"></span>Policies</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-white font-semibold mb-6 tracking-wide uppercase text-sm">Get In Touch</h3>
                    <ul class="space-y-3 text-sm mb-6">
                        <li class="flex items-start gap-3"><svg class="w-4 h-4 mt-0.5 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg> {{ $cms->setting('phone', '91-674-2654700 to 2654772') }}</li>
                        <li class="flex items-start gap-3"><svg class="w-4 h-4 mt-0.5 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg> {{ $cms->setting('fax', '91-674-2654768') }}</li>
                        <li class="flex items-start gap-3"><svg class="w-4 h-4 mt-0.5 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg> <a href="mailto:{{ $cms->setting('email', 'cttc@cttc.gov.in') }}" class="hover:text-orange-400">{{ $cms->setting('email', 'cttc@cttc.gov.in') }}</a></li>
                        <li class="text-slate-400 pt-2"><span class="block font-semibold text-slate-300">Hours:</span> {{ $cms->setting('working_hours', 'Monday to Saturday : 09:00 AM to 05:30 PM') }}</li>
                        <li class="text-slate-400"><span class="block font-semibold text-slate-300">Weekly Holidays:</span> {{ $cms->setting('weekly_holidays', 'All Sundays') }}</li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-700 pt-8 mt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-xs text-slate-500">
                    {{ $cms->setting('footer_note', 'Copyright © ' . date('Y') . ', CTTC Bhubaneswar. All Rights Reserved. A Govt. of India Society under the Ministry of MSME.') }}
                </div>
                <div class="flex flex-wrap gap-4 text-xs font-medium">
                    <a href="{{ route('site.page', 'policies') }}" class="hover:text-orange-400 transition-colors">Privacy</a>
                    <a href="{{ route('site.page', 'policies') }}" class="hover:text-orange-400 transition-colors">Refund policy</a>
                    <a href="{{ route('site.contact') }}" class="hover:text-orange-400 transition-colors">Help</a>
                    <span class="text-slate-600">· Last updated {{ now()->format('d M Y') }}</span>
                </div>
            </div>
        </div>
    </footer>

    @if($cms->setting('whatsapp_url'))
        <a href="{{ $cms->setting('whatsapp_url') }}" target="_blank" rel="noopener" class="whatsapp-fab" aria-label="WhatsApp">
            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
        </a>
    @endif

    <script>
        // Apply font size class to html/body
        const applyFont = (size) => {
            document.documentElement.classList.remove('text-[14px]', 'text-[16px]', 'text-[18px]');
            if (size === 'sm') document.documentElement.classList.add('text-[14px]');
            else if (size === 'lg') document.documentElement.classList.add('text-[18px]');
            else document.documentElement.classList.add('text-[16px]');
            localStorage.setItem('cttc-font', size);
        };
        applyFont(localStorage.getItem('cttc-font') || 'md');
        document.querySelectorAll('[data-font]').forEach((btn) => {
            btn.addEventListener('click', () => applyFont(btn.dataset.font));
        });
        
        // Sticky Header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('siteHead');
            if(window.scrollY > 10) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>
