@php
    $isEdit = isset($user);
    $selectedRole = old('role_name', $currentRole ?? ($roles->first()->name ?? 'lecturer'));
    $selectedDept = old('department_id', $user->department_id ?? (auth()->user()->isAdmin() ? '' : auth()->user()->department_id));
    $selectedSubjectIds = array_map('intval', old('subject_ids', $selectedSubjects ?? []));
    $isActive = old('is_active', $isEdit ? $user->is_active : true);
@endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم الكامل</label>
            <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500">
            @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono outline-none focus:border-indigo-500">
            @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                كلمة المرور {{ $isEdit ? '(اتركها فارغة إن لم ترد تغييرها)' : '' }}
            </label>
            <input type="password" name="password" {{ $isEdit ? '' : 'required' }} minlength="8"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500">
            @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">تأكيد كلمة المرور</label>
            <input type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }} minlength="8"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500">
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">الدور الوظيفي</label>
            <select id="user-role-select" name="role_name" required
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none focus:border-indigo-500">
                @foreach($roles as $role)
                    <option value="{{ $role->name }}" @selected($selectedRole === $role->name)>
                        {{ $roleLabels[$role->name] ?? $role->name }} ({{ $role->name }})
                    </option>
                @endforeach
            </select>
            @error('role_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div id="user-dept-wrapper">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">القسم العلمي</label>
            <select id="user-dept-select" name="department_id"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none focus:border-indigo-500">
                @if(auth()->user()->isAdmin())
                    <option value="">— اختر القسم —</option>
                @endif
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) $selectedDept === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>
            @error('department_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <!-- قسم اختيار المواد الدراسية (يظهر للتدريسي فقط وتتفلتر مواده تلقائياً حسب القسم) -->
    <div id="user-subjects-wrapper" class="pt-4 border-t border-slate-100">
        <label class="block text-xs font-bold text-slate-700 mb-2">
            المواد الدراسية المسندة للتدريسي
        </label>
        <div id="subjects-checkbox-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach($subjects as $subject)
                <label class="js-subject-option flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs text-slate-700 cursor-pointer hover:border-indigo-300"
                    data-dept="{{ $subject->department_id }}">
                    <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}"
                        @checked(in_array((int) $subject->id, $selectedSubjectIds, true))
                        class="rounded text-indigo-600 border-slate-300">
                    <span class="font-bold">{{ $subject->name }}</span>
                </label>
            @endforeach
        </div>
        <p id="subjects-empty-note" class="hidden text-xs text-slate-400 mt-2">
            اختر القسم العلمي أولاً لعرض المواد التابعة له.
        </p>
    </div>

    <!-- حالة تفعيل الحساب -->
    <div class="pt-4 border-t border-slate-100">
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2.5 text-xs font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked($isActive)
                class="rounded text-emerald-600 border-slate-300">
            <span>الحساب نشط ويُسمح له بتسجيل الدخول</span>
        </label>
        @error('is_active') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex items-center justify-end gap-3">
    <a href="{{ route('dashboard.users.index') }}"
        class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
        إلغاء
    </a>
    <button type="submit"
        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition">
        {{ $isEdit ? 'حفظ التعديلات' : 'إنشاء الحساب' }}
    </button>
</div>

<script>
    (function () {
        const roleSelect = document.getElementById('user-role-select');
        const deptWrapper = document.getElementById('user-dept-wrapper');
        const deptSelect = document.getElementById('user-dept-select');
        const subjectsWrapper = document.getElementById('user-subjects-wrapper');
        const emptyNote = document.getElementById('subjects-empty-note');
        const subjectOptions = document.querySelectorAll('.js-subject-option');

        function refreshFormVisibility() {
            const role = roleSelect.value;
            const needsDept = role === 'coordinator' || role === 'lecturer';
            const needsSubjects = role === 'lecturer';

            deptWrapper.style.display = needsDept ? '' : 'none';
            deptSelect.required = needsDept;
            subjectsWrapper.style.display = needsSubjects ? '' : 'none';

            if (!needsSubjects) return;

            const currentDept = deptSelect.value;
            let visibleCount = 0;

            subjectOptions.forEach((opt) => {
                const match = currentDept && opt.dataset.dept === currentDept;
                opt.style.display = match ? '' : 'none';
                const cb = opt.querySelector('input[type="checkbox"]');
                if (!match && cb) cb.checked = false;
                if (match) visibleCount++;
            });

            emptyNote.classList.toggle('hidden', visibleCount > 0);
        }

        roleSelect.addEventListener('change', refreshFormVisibility);
        deptSelect.addEventListener('change', refreshFormVisibility);
        refreshFormVisibility();
    })();
</script>