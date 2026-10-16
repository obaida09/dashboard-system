<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FaceSample;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class FaceSampleController extends Controller
{
    /**
     * عرض معرض بصمات الوجوه مع الفلترة والإحصائيات
     */
    public function index(Request $request)
    {
        // نحدد الأعمدة المطلوبة بدون عمود embedding الثنائي لتسريع التصفح
        $query = FaceSample::select(['id', 'student_id', 'image_path', 'level', 'face_width', 'created_at'])
            ->with(['student.department', 'student.stage']);

        // فلترة حسب طالب معين
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        // فلترة حسب مستوى المسافة (near, medium, far)
        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        // البحث باسم الطالب أو رقمه الجامعي
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        $samples = $query->latest('created_at')->paginate(16)->withQueryString();
        $students = Student::orderBy('name')->get(['id', 'name', 'is_default']);

        $stats = [
            'total'  => FaceSample::count(),
            'near'   => FaceSample::where('level', 'near')->count(),
            'medium' => FaceSample::where('level', 'medium')->count(),
            'far'    => FaceSample::where('level', 'far')->count(),
        ];

        return view('dashboard.face_samples.index', compact('samples', 'students', 'stats'));
    }

    /**
     * جلب وعرض صورة الوجه من مجلد بيانات بايثون
     */
    public function image(FaceSample $faceSample)
    {
        // المسارات المحتملة لمجلد data الخاص ببايثون
        $possibleBasePaths = [
            env('PYTHON_DATA_DIR', 'C:/python folder/student_clude/data'),
            base_path('data'),
            database_path('data'),
            storage_path('app/public'),
        ];

        foreach ($possibleBasePaths as $basePath) {
            $fullPath = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . ltrim($faceSample->image_path, '/\\');
            if (File::exists($fullPath)) {
                return response()->file($fullPath);
            }
        }

        // في حال عدم وجود ملف الصورة محلياً، نرجع أيقونة SVG أنيقة بديلة
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">
            <rect width="200" height="200" fill="#1e293b"/>
            <circle cx="100" cy="80" r="35" fill="#475569"/>
            <path d="M40 180 C40 135 160 135 160 180" fill="#475569"/>
            <text x="100" y="192" font-family="sans-serif" font-size="11" fill="#94a3b8" text-anchor="middle">' . e($faceSample->level) . ' (' . $faceSample->face_width . 'px)</text>
        </svg>';

        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }

    /**
     * أداة دمج طالبين مكررين (نقل جميع البصمات من الطالب المكرر إلى الطالب الأصلي)
     */
    public function merge(Request $request)
    {
        $request->validate([
            'source_student_id' => 'required|exists:students,id|different:target_student_id',
            'target_student_id' => 'required|exists:students,id',
        ], [
            'source_student_id.different' => 'لا يمكن دمج الطالب مع نفسه! اختر طالبين مختلفين.',
        ]);

        $sourceStudent = Student::findOrFail($request->source_student_id);
        $targetStudent = Student::findOrFail($request->target_student_id);

        // نقل كافة بصمات الوجوه إلى الطالب الأصلي
        $movedCount = FaceSample::where('student_id', $sourceStudent->id)
            ->update(['student_id' => $targetStudent->id]);

        // حذف سجل الطالب المكرر
        $sourceName = $sourceStudent->name;
        $sourceStudent->delete();

        return redirect()->route('dashboard.face-samples.index')
            ->with('success', "تم دمج ({$sourceName}) داخل ملف ({$targetStudent->name}) ونقل {$movedCount} بصمة وجه بنجاح.");
    }

    /**
     * حذف عينة بصمة وجه محددة
     */
    public function destroy(FaceSample $faceSample)
    {
        // محاولة حذف الصورة الفعلية من القرص إن وجدت
        $basePath = env('PYTHON_DATA_DIR', 'C:/python folder/student_clude/data');
        $fullPath = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . ltrim($faceSample->image_path, '/\\');
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        $faceSample->delete();

        return redirect()->back()->with('success', 'تم حذف عينة بصمة الوجه من قاعدة البيانات بنجاح.');
    }
}