<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- SEO Metadata -->
    <title>CTTC ERP Portal - Central Tool Room & Training Centre</title>
    <meta name="description" content="Official ERP Portal for Central Tool Room & Training Centre (CTTC). Manage academics, student records, faculty distributions, and NCVET reporting in one unified enterprise platform.">
    <meta name="keywords" content="CTTC ERP, Central Tool Room, Academic Management System, NCVET Reporting, Faculty Management, Training Centre Portal">
    <meta name="author" content="CTTC IT Department">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/cttc_logo.png') }}">
    
    <!-- Open Graph / Social Media -->
    <meta property="og:title" content="CTTC ERP Portal">
    <meta property="og:description" content="Unified enterprise platform for Central Tool Room & Training Centre academics and management.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/og_image.jpg') }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Styles / Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #0F172A;
        }
        .animated-bg {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: -1;
            overflow: hidden;
            background: #F8FAFC;
        }
        .blob {
            position: absolute;
            filter: blur(90px);
            opacity: 0.5;
            animation: float 25s infinite ease-in-out alternate;
        }
        .blob-1 {
            top: -10%; left: -10%;
            width: 50vw; height: 50vw;
            background: #DBEAFE;
            animation-delay: 0s;
        }
        .blob-2 {
            bottom: -10%; right: -10%;
            width: 40vw; height: 40vw;
            background: #E0E7FF;
            animation-delay: -5s;
        }
        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(3%, 8%) scale(1.05); }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-blue-200 selection:text-blue-900">

    <div class="animated-bg">
        <div class="blob blob-1 rounded-full"></div>
        <div class="blob blob-2 rounded-full"></div>
    </div>

    <!-- Header -->
    <header class="w-full p-6 md:p-10 flex justify-between items-center absolute top-0 z-10">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/cttc_logo.png') }}" alt="CTTC Logo" class="w-12 h-12 object-contain" />
            <span class="font-semibold tracking-tight text-[#0F172A] text-xl">CTTC ERP</span>
        </div>
        
        <nav class="flex gap-6 items-center">
            @auth
                <a href="{{ url('/admin') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 transition-colors">Go to Dashboard</a>
            @else
                <a href="{{ url('/admin/login') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 transition-colors hidden sm:block">Log in</a>
            @endauth
        </nav>
    </header>

    <main class="flex-grow flex items-center justify-center px-6 relative z-0 py-24">
        <div class="max-w-5xl w-full text-center flex flex-col items-center">
            
            <!-- Status Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/70 border border-slate-200/80 shadow-sm backdrop-blur-md mb-8">
                <span class="flex h-2 w-2 relative">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
                </span>
                <span class="text-xs font-semibold text-slate-700 tracking-wide uppercase">Core System Online</span>
            </div>

            <!-- Headline -->
            <h1 class="text-5xl sm:text-6xl md:text-7xl font-bold tracking-tight text-[#0F172A] mb-6 leading-[1.1]">
                Unified <br class="hidden sm:block" />
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-700 to-indigo-600 text-shadow-sm">Resource Planning.</span>
            </h1>
            
            <p class="text-lg md:text-xl text-slate-500 mb-12 max-w-2xl mx-auto font-normal leading-relaxed">
                Empowering CTTC with absolute precision in academic management, faculty distribution, and NCVET compliance reporting.
            </p>

            <!-- CTA -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center w-full sm:w-auto mb-16">
                <a href="{{ url('/admin/login') }}" class="group relative px-8 py-4 bg-[#0F172A] text-white rounded-lg font-medium overflow-hidden transition-all hover:-translate-y-0.5 hover:shadow-xl w-full sm:w-auto flex items-center justify-center gap-2">
                    <span>{{ Auth::check() ? 'Go to Dashboard' : 'Login to Portal' }}</span>
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
                <a href="{{ url('/current-announcement') }}" class="px-8 py-4 bg-white text-slate-700 border border-slate-200 rounded-lg font-medium hover:bg-slate-50 transition-colors w-full sm:w-auto flex items-center justify-center gap-2">
                    <span>Live Announcements</span>
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                    </span>
                </a>
            </div>

            <!-- Features -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 w-full max-w-4xl mx-auto border-t border-slate-200/60 pt-12">
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 mb-4 shadow-sm border border-blue-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-800">Academics</h3>
                </div>
                
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 mb-4 shadow-sm border border-indigo-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-800">Assessments</h3>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 mb-4 shadow-sm border border-emerald-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-800">Faculty</h3>
                </div>

                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 rounded-full bg-sky-50 flex items-center justify-center text-sky-600 mb-4 shadow-sm border border-sky-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-800">Reporting</h3>
                </div>
            </div>
            
        </div>
    </main>

    <footer class="w-full p-8 text-center text-sm text-slate-400 font-normal z-10 relative mt-10">
        &copy; {{ date('Y') }} Central Tool Room & Training Centre. All rights reserved.
    </footer>

</body>
</html>
