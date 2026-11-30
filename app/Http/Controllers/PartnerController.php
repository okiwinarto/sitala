<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    /**
     * Tampilkan daftar mitra kerja sama RSD Sidawangi.
     */
    public function index(Request $request): View
    {
        $query = Partner::withCount(['agreements', 'activeAgreements'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $partners = $query->paginate(15)->withQueryString();

        return view('partners.index', compact('partners'));
    }

    /**
     * Formulir pendaftaran mitra baru.
     */
    public function create(): View
    {
        return view('partners.create');
    }

    /**
     * Simpan data mitra baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:partners,name'],
            'category' => ['required', 'in:pendidikan,faskes,vendor,pemerintah,lainnya'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:50'],
            'pic_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'name.required' => 'Nama mitra wajib diisi.',
            'name.unique' => 'Nama mitra sudah terdaftar di sistem.',
            'category.required' => 'Kategori mitra wajib dipilih.',
        ]);

        $partner = Partner::create($validated);

        ActivityLog::log('partner.created', $partner);

        return redirect()->route('partners.index')->with('success', "Mitra {$partner->name} berhasil ditambahkan.");
    }

    /**
     * Tampilkan detail profil mitra dan riwayat kerja sama lampau / aktif.
     */
    public function show(Partner $partner): View
    {
        $partner->load(['agreements' => function ($q) {
            $q->with(['department', 'pic'])->latest();
        }]);

        return view('partners.show', compact('partner'));
    }

    /**
     * Formulir ubah data mitra.
     */
    public function edit(Partner $partner): View
    {
        return view('partners.edit', compact('partner'));
    }

    /**
     * Perbarui data mitra.
     */
    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:partners,name,' . $partner->id],
            'category' => ['required', 'in:pendidikan,faskes,vendor,pemerintah,lainnya'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:50'],
            'pic_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        $partner->update($validated);

        ActivityLog::log('partner.updated', $partner);

        return redirect()->route('partners.show', $partner)->with('success', "Data mitra {$partner->name} berhasil diperbarui.");
    }

    /**
     * Hapus data mitra.
     * PRD FR-11: Mitra yang sudah punya MoU tidak dapat dihapus.
     */
    public function destroy(Partner $partner): RedirectResponse
    {
        $agreementCount = $partner->agreements()->withTrashed()->count();
        if ($agreementCount > 0) {
            return back()->with('error', "Penolakan Sistem (FR-11): Mitra {$partner->name} tidak dapat dihapus karena telah memiliki {$agreementCount} riwayat dokumen MoU.");
        }

        $partner->delete();

        ActivityLog::log('partner.deleted', $partner);

        return redirect()->route('partners.index')->with('success', "Mitra {$partner->name} berhasil dihapus.");
    }
}
