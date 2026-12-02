<x-guest-layout>
    <x-slot:title>تأكيد البريد الإلكتروني</x-slot:title>

    <div class="mb-6">
        <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center mb-4">
            <i class="fa-solid fa-envelope-circle-check text-lg"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-slate-900">تأكيد البريد الإلكتروني</h2>
        <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
            قبل المتابعة، يرجى تأكيد بريدك الإلكتروني عبر النقر على الرابط الذي أرسلناه إليك. إذا لم تصلك الرسالة يمكنك طلب إرسال رابط جديد.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0"></i>
            <span>تم إرسال رابط تحقق جديد إلى البريد الإلكتروني المسجّل في حسابك.</span>
        </div>
    @endif

    <div class="space-y-3">
        <!-- إعادة إرسال رابط التحقق -->
        <form method="POST" action="{{ route('verification.send') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true">
            @csrf
            <button type="submit" x-bind:disabled="submitting"
                class="w-full py-3.5 px-5 bg-gradient-to-l from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 disabled:opacity-70 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2.5 cursor-pointer">
                <template x-if="!submitting">
                    <span class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>إعادة إرسال رسالة التفعيل</span>
                    </span>
                </template>
                <template x-if="submitting">
                    <span class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-circle-notch fa-spin"></i>
                        <span>جارٍ الإرسال...</span>
                    </span>
                </template>
            </button>
        </form>

        <!-- تسجيل الخروج -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full py-3 px-5 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-600 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>تسجيل الخروج</span>
            </button>
        </form>
    </div>
</x-guest-layout>