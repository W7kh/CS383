<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin category management - resource controller without show() [Course].
 */
class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('cars')->orderBy('name')->paginate(10);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = Category::create($data);
        ActivityLog::record('category.created', "Created category {$category->name}");

        return redirect()->route('admin.categories.index')->with('success', __('messages.flash.created'));
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($data);
        ActivityLog::record('category.updated', "Updated category {$category->name}");

        return redirect()->route('admin.categories.index')->with('success', __('messages.flash.updated'));
    }

    public function destroy(Category $category)
    {
        // The foreign key is restrictOnDelete, so check first and show a friendly message.
        // withTrashed(): soft-deleted cars still reference the category.
        if ($category->cars()->withTrashed()->exists()) {
            return back()->with('error', __('messages.categories.has_cars'));
        }

        $category->delete();
        ActivityLog::record('category.deleted', "Deleted category {$category->name}");

        return redirect()->route('admin.categories.index')->with('success', __('messages.flash.deleted'));
    }
}
