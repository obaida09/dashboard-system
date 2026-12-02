<x-guest-layout>
    <x-slot:title>إعادة تعيين كلمة المرور</x-slot:title>

    <div class="mb-6">
        <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center mb-4">
            <i class="fa-solid fa-rotate text-lg"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900">تعيين كلمة مرور جديدة</h2>
        <p class="text-sm text-slate-500 mt-1.5">اختر كلمة مرور قوية لا تقل عن 8 أحرف لحماية حسابك</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}"
        x-data="{ showPass: false, showConfirm: false, submitting: false }"
        @submit="submitting = true"
        class="space-y-4">
        @csrf

        <!-- رمز إعادة التعيين -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- البريد الإلكتروني -->
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-2">
                البريد الإلكتروني
            </label>
            <div class="relative">
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                    required autofocus autocomplete="username" dir="ltr"
                    class="w-full pl-11 pr-4 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-regular fa-envelope"></i>
                </span>
            </div>
            @error('email')
                <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- كلمة المرور الجديدة -->
        <div>
            <label for="password" class="block text-xs font-bold text-slate-700 mb-2">
                كلمة المرور الجديدة
            </label>
            <div class="relative">
                <input id="password" x-bind:type="showPass ? 'text' : 'password'" name="password"
                    required autocomplete="new-password" dir="ltr"
                    placeholder="••••••••"
                    class="w-full pl-11 pr-11 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <button type="button" @click="showPass = !showPass"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 transition focus:outline-none">
                    <i class="fa-regular" x-bind:class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
            @error('password')
                <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <!-- تأكيد كلمة المرور -->
        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-2">
                تأكيد كلمة المرور الجديدة
            </label>
            <div class="relative">
                <input id="password_confirmation" x-bind:type="showConfirm ? 'text' : 'password'" name="password_confirmation"
                    required autocomplete="new-password" dir="ltr"
                    placeholder="••••••••"
                    class="w-full pl-11 pr-11 py-3 bg-slate-50 border rounded-xl text-sm text-left font-medium text-slate-800 outline-none transition focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 {{ $errors->has('password_confirmation') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200' }}">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-check-to-slot"></i>
                </span>
                <button type="button" @click="showConfirm = !showConfirm"
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-indigo-600 transition focus:outline-none">
                    <i class="fa-regular" x-bind:class="showConfirm ? 'fa-eye-slash' : 'fa-eye'"></i>
                </button>
            </div>
            @error('password_confirmation')
                <p class="text-xs text-rose-600 font-medium mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" x-bind:disabled="submitting"
            class="w-full mt-2 py-3.5 px-5 bg-gradient-to-l from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 disabled:opacity-70 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2.5 cursor-pointer">
            <template x-if="!submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>حفظ كلمة المرور الجديدة</span>
                </span>
            </template>
            <template x-if="submitting">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                    <span>جارٍ الحفظ...</span>
                </span>
            </template>
        </button>
    </form>
</x-guest-layout>