<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\RequirementTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequirementTemplateController extends Controller
{
    /**
     * Tampilkan daftar template checklist berkas per kategori mitra.
     */
    public function index(Request $request): View
    {
        $allowedCategories = ['pendidikan', 'faskes', 'vendor', 'pemerintah', 'lainnya'];
        $requestedCategory = (string) $request->input('category', 'pendidikan');
        $selectedCategory = in_array($requestedCategory, $allowedCategories, true)
            ? $requestedCategory
            : 'pendidikan';

        $templates = RequirementTemplate::where('partner_category', $selectedCategory)
            ->orderBy('order_index')
            ->get();

        $categoryCounts = [
            'pendidikan' => RequirementTemplate::where('partner_category', 'pendidikan')->count(),
            'faskes' => RequirementTemplate::where('partner_category', 'faskes')->count(),
            'vendor' => RequirementTemplate::where('partner_category', 'vendor')->count(),
            'pemerintah' => RequirementTemplate::where('partner_category', 'pemerintah')->count(),
            'lainnya' => RequirementTemplate::where('partner_category', 'lainnya')->count(),
        ];

        return view('templates.index', compact('templates', 'selectedCategory', 'categoryCounts'));
    }

    /**
     * Tambah template berkas persyaratan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_category' => ['required', 'in:pendidikan,faskes,vendor,pemerintah,lainnya'],
            'document_name' => ['required', 'string', 'max:255'],
            'is_mandatory' => ['boolean'],
            'description' => ['nullable', 'string'],
            'order_index' => ['nullable', 'integer'],
        ], [
            'document_name.required' => 'Nama dokumen persyaratan wajib diisi.',
            'partner_category.required' => 'Kategori mitra wajib dipilih.',
        ]);

        $validated['is_mandatory'] = $request->boolean('is_mandatory');
        $validated['order_index'] = $request->input('order_index', 0);

        $template = RequirementTemplate::create($validated);

        ActivityLog::log('template.created', $template);

        return redirect()->route('templates.index', ['category' => $template->partner_category])
            ->with('success', 'Item persyaratan standar berhasil ditambahkan.');
    }

    /**
     * Perbarui template berkas persyaratan.
     */
    public function update(Request $request, RequirementTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'partner_category' => ['required', 'in:pendidikan,faskes,vendor,pemerintah,lainnya'],
            'document_name' => ['required', 'string', 'max:255'],
            'is_mandatory' => ['boolean'],
            'description' => ['nullable', 'string'],
            'order_index' => ['nullable', 'integer'],
        ]);

        $validated['is_mandatory'] = $request->boolean('is_mandatory');

        $template->update($validated);

        ActivityLog::log('template.updated', $template);

        return redirect()->route('templates.index', ['category' => $template->partner_category])
            ->with('success', 'Item persyaratan standar berhasil diperbarui.');
    }

    /**
     * Hapus template berkas persyaratan.
     */
    public function destroy(RequirementTemplate $template): RedirectResponse
    {
        $category = $template->partner_category;
        $template->delete();

        ActivityLog::log('template.deleted', null, ['category' => $category, 'name' => $template->document_name]);

        return redirect()->route('templates.index', ['category' => $category])
            ->with('success', 'Item persyaratan standar berhasil dihapus.');
    }
}
