<x-guest-layout>
    <x-slot:title>نسيت كلمة المرور</x-slot:title>

    <div class="mb-6">
        <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center mb-4">
            <i class="fa-solid fa-key text-lg"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900">استعادة كلمة المرور</h2>
        <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
            أدخل بريدك الإلكتروني المسجّل في النظام وسنرسل لك رابطاً آمناً لتعيين كلمة مرور جديدة.
        </p>
    </div>

    <!-- رسالة إرسال الرابط بنجاح -->
    @if (session('status'))
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}"
        x-data="{ submitting: false }"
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
                    required autofocus dir="ltr"
                    placeholder="name@college.edu"
                    class="w-full pl-11 pr-4 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 placeholder:text-slate-400 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-regular fa-envelope"></i>
                </span>
            </div>
            @error('email')
                <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" x-bind:disabled="submitting"
            class="w-full py-3.5 px-5 bg-gradient-to-l from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 disabled:opacity-70 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2.5 cursor-pointer">
            <template x-if="!submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>إرسال رابط إعادة التعيين</span>
                </span>
            </template>
            <template x-if="submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                    <span>جارٍ إرسال الرابط...</span>
                </span>
            </template>
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100 text-center">
        <a href="{{ route('login') }}"
            class="inline-flex items-center gap-2 text-xs font-bold text-indigo-600 hover:text-indigo-500 transition">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة إلى صفحة تسجيل الدخول</span>
        </a>
    </div>
</x-guest-layout>