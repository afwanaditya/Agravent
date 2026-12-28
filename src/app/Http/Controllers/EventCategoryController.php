<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventCategoryRequest;
use App\Models\AuditLog;
use App\Models\EventCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventCategoryController extends Controller
{
    public function index(): View
    {
        return view('master.kategori.index', [
            'items' => EventCategory::withCount('events')->orderBy('nama_kategori')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(new EventCategory);
    }

    public function store(EventCategoryRequest $request): RedirectResponse
    {
        $kategori = new EventCategory($request->validated());
        AuditLog::saveAndRecord('tambah_kategori', $kategori);

        return redirect()->route('staf_dinas.kategori.index')->with('status', "Kategori {$kategori->nama_kategori} berhasil ditambahkan.");
    }

    public function edit(EventCategory $kategori): View
    {
        return $this->form($kategori);
    }

    public function update(EventCategoryRequest $request, EventCategory $kategori): RedirectResponse
    {
        AuditLog::saveAndRecord('edit_kategori', $kategori->fill($request->validated()));

        return redirect()->route('staf_dinas.kategori.index')->with('status', "Kategori {$kategori->nama_kategori} berhasil diperbarui.");
    }

    public function activate(EventCategory $kategori): RedirectResponse
    {
        AuditLog::saveAndRecord('aktifkan_kategori', $kategori->fill(['status_aktif' => true]));

        return back()->with('status', "Kategori {$kategori->nama_kategori} berhasil diaktifkan.");
    }

    public function deactivate(EventCategory $kategori): RedirectResponse
    {
        AuditLog::saveAndRecord('nonaktifkan_kategori', $kategori->fill(['status_aktif' => false]));

        return back()->with('status', "Kategori {$kategori->nama_kategori} berhasil dinonaktifkan.");
    }

    public function destroy(EventCategory $kategori): RedirectResponse
    {
        if ($kategori->events()->exists()) {
            return back()->with('error', "Kategori {$kategori->nama_kategori} sudah dipakai event sehingga tidak dapat dihapus. Nonaktifkan saja.");
        }

        AuditLog::deleteAndRecord('hapus_kategori', $kategori);

        return back()->with('status', "Kategori {$kategori->nama_kategori} berhasil dihapus.");
    }

    private function form(EventCategory $kategori): View
    {
        return view('master.kategori.form', ['kategori' => $kategori]);
    }
}
