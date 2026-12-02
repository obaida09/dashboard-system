<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'بوابة المصادقة' }} | Smart Campus</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- خط تجوال العربي -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Tajawal', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }

        .tech-grid {
            background-image:
                linear-gradient(to right, rgba(99, 102, 241, 0.08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(99, 102, 241, 0.08) 1px, transparent 1px);
            background-size: 36px 36px;
        }

        @keyframes aiScan {
            0%, 100% {
                transform: translateY(0%);
                opacity: 0.25;
            }
            50% {
                transform: translateY(148px);
                opacity: 0.95;
            }
        }

        .animate-ai-scan {
            animation: aiScan 3.2s ease-in-out infinite;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased selection:bg-indigo-600 selection:text-white">

    <div class="min-h-screen grid lg:grid-cols-12">

        <!-- الجانب الأيمن: الهوية البصرية ونظام الرؤية الحاسوبية -->
        <section class="hidden lg:flex lg:col-span-7 relative bg-slate-950 text-white overflow-hidden flex-col justify-between p-12">
            <div class="absolute inset-0 tech-grid pointer-events-none"></div>
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-indigo-600/25 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-32 -left-24 w-[28rem] h-[28rem] bg-violet-600/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- الشعار -->
            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white shadow-xl shadow-indigo-600/30">
                        <i class="fa-solid fa-microchip text-2xl"></i>
                    </div>
                    <div>
                        <span class="text-white font-extrabold text-xl tracking-wide block leading-none">Smart Campus</span>
                        <span class="text-xs text-indigo-400 font-medium mt-1 block">نظام الحضور بالذكاء الاصطناعي</span>
                    </div>
                </a>

                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>النظام جاهز للعمل</span>
                </div>
            </div>

            <!-- المحتوى الوسطي -->
            <div class="relative z-10 max-w-xl my-auto py-8 space-y-8">
                <div class="space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-indigo-500/15 border border-indigo-400/25 text-indigo-300 text-xs font-bold">
                        <i class="fa-solid fa-face-viewfinder"></i>
                        بوابة الإدارة والأقسام العلمية
                    </span>
                    <h1 class="text-4xl font-extrabold leading-snug text-white">
                        رصد لحظي ودقيق للحضور
                        <span class="text-transparent bg-clip-text bg-gradient-to-l from-indigo-400 to-violet-300">
                            بالتعرّف الذكي على الوجوه
                        </span>
                    </h1>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        منصة متكاملة لإدارة المحاضرات والجرد الحي للطلاب عبر كاميرات القاعات، مع توزيع دقيق للصلاحيات وعزل كامل بين الأقسام العلمية.
                    </p>
                </div>

                <!-- بطاقة محاكاة المسح الذكي -->
                <div class="relative rounded-2xl bg-slate-900/80 border border-slate-800/90 backdrop-blur-md p-6 shadow-2xl">
                    <div class="flex items-center gap-6">
                        <div class="relative w-36 h-40 shrink-0 rounded-2xl bg-slate-950/90 border border-slate-800 flex items-center justify-center overflow-hidden">
                            <span class="absolute top-3 right-3 w-4 h-4 border-t-2 border-r-2 border-indigo-400 rounded-tr"></span>
                            <span class="absolute top-3 left-3 w-4 h-4 border-t-2 border-l-2 border-indigo-400 rounded-tl"></span>
                            <span class="absolute bottom-3 right-3 w-4 h-4 border-b-2 border-r-2 border-indigo-400 rounded-br"></span>
                            <span class="absolute bottom-3 left-3 w-4 h-4 border-b-2 border-l-2 border-indigo-400 rounded-bl"></span>
                            <div class="absolute top-2 inset-x-3 h-0.5 bg-gradient-to-r from-transparent via-indigo-400 to-transparent shadow-[0_0_12px_rgba(129,140,248,0.9)] animate-ai-scan"></div>
                            <i class="fa-solid fa-user-check text-4xl text-indigo-400/90"></i>
                        </div>

                        <div class="space-y-3.5 flex-1">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-video text-xs"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-white">جرد حي وتلقائي</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">تسجيل الحضور والتأخير ومراقبة البث لحظة بلحظة.</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-indigo-500/15 text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-shield-halved text-xs"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-white">صلاحيات وعزل للأقسام</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">لكل دور صلاحياته الدقيقة وبيانات قسمه ومواده فقط.</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-violet-500/15 text-violet-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-chart-pie text-xs"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-white">تقارير وإنذارات دقيقة</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">متابعة نسب الغياب وسجل البصمات بواجهة سريعة.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- التذييل -->
            <div class="relative z-10 flex items-center justify-between text-xs text-slate-500 border-t border-slate-800/80 pt-5">
                <span>جميع الحقوق محفوظة &copy; {{ date('Y') }} Smart Campus</span>
                <span class="font-mono text-slate-400">AI Vision • Laravel &amp; Python</span>
            </div>
        </section>

        <!-- الجانب الأيسر: بطاقة النموذج المتغيرة حسب كل صفحة -->
        <section class="lg:col-span-5 flex flex-col justify-center items-center p-6 sm:p-10 bg-slate-100">
            <div class="w-full max-w-md">

                <!-- شعار مدمج للموبايل -->
                <div class="flex lg:hidden items-center justify-center gap-3 mb-7">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
                        <i class="fa-solid fa-microchip text-xl"></i>
                    </div>
                    <div>
                        <span class="text-slate-900 font-extrabold text-lg block leading-none">Smart Campus</span>
                        <span class="text-xs text-indigo-600 font-medium">نظام الحضور بالذكاء الاصطناعي</span>
                    </div>
                </div>

                <!-- البطاقة الرئيسية -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/70 p-7 sm:p-9">
                    {{ $slot }}
                </div>

                <p class="lg:hidden text-center text-xs text-slate-400 mt-6">
                    &copy; {{ date('Y') }} Smart Campus — نظام الحضور بالذكاء الاصطناعي
                </p>
            </div>
        </section>

    </div>

</body>

</html>