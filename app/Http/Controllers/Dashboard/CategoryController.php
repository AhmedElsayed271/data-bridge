<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request){
        $categories = Category::tree()->with(['parent', 'parent.parent'])->get();
        $level = $request->filled('level') ? (int) $request->level : null;

        if ($level !== null) {
            $categories = $categories->filter(fn ($category) => $category->level() === $level)->values();
        }

        return view('Dashboard.categories.index')->with([
            'categories'    => $categories,
            'level'         => $level,
        ]);
    }

    public function create(Request $request){
        $categories = Category::with(['parent', 'parent.parent'])->orderBy('id')->get();

        return view('Dashboard.categories.create')->with([
            'categories'    => $categories,
            'level'         => $request->filled('level') ? (int) $request->level : null,
        ]);
    }

    public function store(Request $request){
        $this->validateHierarchy($request, null);

        try{
            DB::beginTransaction();
                $input = $request->only('parent_id', 'en', 'ar');

                Category::create($input);
            DB::commit();
            return redirect(route('dashboard.categories.index'))->with('success', 'success');
        } catch(\Exception $ex){
            DB::rollBack();
            return redirect(route('dashboard.categories.index'))->with('error', 'faild');
        }
    }

    public function edit($id){
        $data = Category::findOrFail($id);
        $excludedIds = $data->descendants()->pluck('id')->push($data->id);
        $categories = Category::with(['parent', 'parent.parent'])
            ->whereNotIn('id', $excludedIds)
            ->orderBy('id')
            ->get();

        return view('Dashboard.categories.edit')->with([
            'categories'    => $categories,
            'data'  => $data,
            'level' => $data->level(),
        ]);
    }

    public function update(Request $request, $id){
        $input = $request->only('parent_id', 'en', 'ar');
        $category = Category::findOrFail($id);

        $this->validateHierarchy($request, $category);

        try{
            DB::beginTransaction();
                $category->update($input);
            DB::commit();
            return redirect(route('dashboard.categories.index'))->with('success', 'success');
        } catch(\Exception $ex){
            DB::rollBack();
            return redirect(route('dashboard.categories.index'))->with('error', 'faild');
        }
    }

    public function destroy($id){
        $category = Category::findOrFail($id);

        if ($category->children()->exists()) {
            return redirect(route('dashboard.categories.index'))
                ->with('error', trans('admin.Cannot delete a category that has sub categories'));
        }

        $category->delete();
        return redirect(route('dashboard.categories.index'))->with('success', 'success');
    }

    /**
     * Hierarchy is exactly 3 levels: Category (0) -> Collection (1) -> Parent Collection (2).
     * A node's parent must be exactly one level above it (creation may choose any of the 3 levels).
     */
    private function validateHierarchy(Request $request, $category)
    {
        $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        foreach (array_keys(config('laravellocalization.supportedLocales')) as $locale) {
            $request->validate([
                "{$locale}.name" => ['required', 'string', 'max:255'],
            ]);
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;

        if ($category) {
            $level = $category->level();

            if ($level === 0) {
                if ($parentId !== null) {
                    throw ValidationException::withMessages([
                        'parent_id' => trans('admin.Invalid parent level'),
                    ]);
                }
                return;
            }

            $expectedParentLevel = $level - 1;
            $intendedLevel = null;
        } else {
            // When the create page was opened for a specific level
            // (?level=1 Collections / ?level=2 Parent Collections), the
            // parent must be exactly one level above the intended level.
            $intendedLevel = $request->filled('level') ? (int) $request->query('level') : null;
            $expectedParentLevel = $intendedLevel !== null && $intendedLevel > 0 ? $intendedLevel - 1 : null;

            if ($intendedLevel === 0 && $parentId !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => trans('admin.Invalid parent level'),
                ]);
            }
        }

        if ($parentId === null) {
            if ($category || ($intendedLevel ?? null) > 0) {
                throw ValidationException::withMessages([
                    'parent_id' => trans('admin.Invalid parent level'),
                ]);
            }
            return;
        }

        $parent = Category::findOrFail($parentId);
        $parentLevel = $parent->level();

        $valid = $expectedParentLevel !== null
            ? $parentLevel === $expectedParentLevel
            : $parentLevel <= 1;

        if (!$valid) {
            throw ValidationException::withMessages([
                'parent_id' => trans('admin.Invalid parent level'),
            ]);
        }
    }
}
