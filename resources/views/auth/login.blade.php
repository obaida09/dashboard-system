<x-guest-layout>
    <x-slot:title>تسجيل الدخول</x-slot:title>

    <div class="mb-7">
        <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center mb-4">
            <i class="fa-solid fa-right-to-bracket text-lg"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900">تسجيل الدخول</h2>
        <p class="text-sm text-slate-500 mt-1.5">أدخل بيانات حسابك للوصول إلى لوحة التحكم الأكاديمية</p>
    </div>

    <!-- رسالة حالة الجلسة -->
    @if (session('status'))
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- أخطاء تسجيل الدخول أو الحساب المعطّل -->
    @if ($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-start gap-2.5">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base shrink-0 mt-0.5"></i>
            <div class="space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}"
        x-data="{ showPassword: false, submitting: false }"
        @submit="submitting = true"
        class="space-y-5">
        @csrf

        <!-- البريد الإلكتروني -->
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-2">
                البريد الإلكتروني
            </label>
            <div class="relative">
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                    required autofocus autocomplete="username" dir="ltr"
                    placeholder="name@college.edu"
                    class="w-full pl-11 pr-4 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 placeholder:text-slate-400 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-regular fa-envelope"></i>
                </span>
            </div>
        </div>

        <!-- كلمة المرور -->
        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="password" class="block text-xs font-bold text-slate-700">
                    كلمة المرور
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-500 transition">
                        نسيت كلمة المرور؟
                    </a>
                @endif
            </div>

            <div class="relative">
                <input id="password" x-bind:type="showPassword ? 'text' : 'password'" name="password"
                    required autocomplete="current-password" dir="ltr"
                    placeholder="••••••••"
                    class="w-full pl-11 pr-11 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 placeholder:text-slate-400 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <button type="button" @click="showPassword = !showPassword"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 transition focus:outline-none"
                    x-bind:title="showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'">
                    <i class="fa-regular" x-bind:class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
        </div>

        <!-- تذكرني -->
        <div class="pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))
                    class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-xs font-bold text-slate-600">تذكر تسجيل دخولي على هذا الجهاز</span>
            </label>
        </div>

        <!-- زر الدخول -->
        <button type="submit" x-bind:disabled="submitting"
            class="w-full py-3.5 px-5 bg-gradient-to-l from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 disabled:opacity-70 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2.5 cursor-pointer">
            <template x-if="!submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    <span>دخول إلى لوحة التحكم</span>
                </span>
            </template>
            <template x-if="submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                    <span>جارٍ التحقق من البيانات...</span>
                </span>
            </template>
        </button>
    </form>

    <div class="mt-7 pt-5 border-t border-slate-100 text-center">
        <p class="text-xs text-slate-400 leading-relaxed">
            الحسابات تُنشأ وتُدار حصراً من قِبل
            <span class="font-bold text-slate-600">إدارة النظام أو مقرر القسم</span>
        </p>
    </div>
</x-guest-layout>