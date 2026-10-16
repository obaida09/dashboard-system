<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $query = Classroom::withCount('lectures');
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%")
                  ->orWhere('code', 'like', "%{$request->search}%");
        }
        $classrooms = $query->latest()->paginate(10)->withQueryString();
        
        $stats = [
            'total'  => Classroom::count(),
            'active' => Classroom::where('is_active', true)->count(),
        ];

        return view('dashboard.classrooms.index', compact('classrooms', 'stats'));
    }

    public function create()
    {
        return view('dashboard.classrooms.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'code'       => 'nullable|string|max:50|unique:classrooms,code',
            'camera_url' => 'required|string|max:255',
            'capacity'   => 'nullable|integer|min:1',
        ]);

        $validated['is_active'] = $request->has('is_active');

        Classroom::create($validated);

        return redirect()->route('dashboard.classrooms.index')
            ->with('success', 'تمت إضافة القاعة والكاميرا بنجاح.');
    }

    public function edit(Classroom $classroom)
    {
        return view('dashboard.classrooms.edit', compact('classroom'));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'code'       => 'nullable|string|max:50|unique:classrooms,code,' . $classroom->id,
            'camera_url' => 'required|string|max:255',
            'capacity'   => 'nullable|integer|min:1',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $classroom->update($validated);

        return redirect()->route('dashboard.classrooms.index')
            ->with('success', 'تم تحديث بيانات القاعة بنجاح.');
    }

    public function destroy(Classroom $classroom)
    {
        if ($classroom->lectures()->count() > 0) {
            return redirect()->back()->withErrors(['لا يمكن حذف هذه القاعة لوجود محاضرات مرتبطة بها.']);
        }
        $classroom->delete();
        return redirect()->route('dashboard.classrooms.index')->with('success', 'تم حذف القاعة بنجاح.');
    }
}