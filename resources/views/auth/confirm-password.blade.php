<x-guest-layout>
    <x-slot:title>تأكيد الهوية</x-slot:title>

    <div class="mb-6">
        <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mb-4">
            <i class="fa-solid fa-shield-halved text-lg"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900">منطقة محمية</h2>
        <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
            لحماية حسابك وبيانات النظام، يرجى إعادة إدخال كلمة المرور الحالية قبل المتابعة.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}"
        x-data="{ showPassword: false, submitting: false }"
        @submit="submitting = true"
        class="space-y-5">
        @csrf

        <!-- كلمة المرور -->
        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-2">
                كلمة المرور الحالية
            </label>
            <div class="relative">
                <input id="password" x-bind:type="showPassword ? 'text' : 'password'" name="password"
                    required autofocus autocomplete="current-password" dir="ltr"
                    placeholder="••••••••"
                    class="w-full pl-11 pr-11 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 placeholder:text-slate-400 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <button type="button" @click="showPassword = !showPassword"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 transition focus:outline-none">
                    <i class="fa-regular" x-bind:class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
            @error('password')
                <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" x-bind:disabled="submitting"
            class="w-full py-3.5 px-5 bg-gradient-to-l from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 disabled:opacity-70 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2.5 cursor-pointer">
            <template x-if="!submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-check-double"></i>
                    <span>تأكيد والمتابعة</span>
                </span>
            </template>
            <template x-if="submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                    <span>جارٍ التحقق...</span>
                </span>
            </template>
        </button>
    </form>
</x-guest-layout>