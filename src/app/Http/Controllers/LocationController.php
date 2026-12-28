<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('master.lokasi.index', [
            'items' => Location::withCount('events')->orderBy('nama_lokasi')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Location);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $lokasi = new Location($request->validated());
        AuditLog::saveAndRecord('tambah_lokasi', $lokasi);

        return redirect()->route('staf_dinas.lokasi.index')->with('status', "Lokasi {$lokasi->nama_lokasi} berhasil ditambahkan.");
    }

    public function edit(Location $lokasi): View
    {
        return $this->form($lokasi);
    }

    public function update(LocationRequest $request, Location $lokasi): RedirectResponse
    {
        AuditLog::saveAndRecord('edit_lokasi', $lokasi->fill($request->validated()));

        return redirect()->route('staf_dinas.lokasi.index')->with('status', "Lokasi {$lokasi->nama_lokasi} berhasil diperbarui.");
    }

    public function activate(Location $lokasi): RedirectResponse
    {
        AuditLog::saveAndRecord('aktifkan_lokasi', $lokasi->fill(['status_aktif' => true]));

        return back()->with('status', "Lokasi {$lokasi->nama_lokasi} berhasil diaktifkan.");
    }

    public function deactivate(Location $lokasi): RedirectResponse
    {
        AuditLog::saveAndRecord('nonaktifkan_lokasi', $lokasi->fill(['status_aktif' => false]));

        return back()->with('status', "Lokasi {$lokasi->nama_lokasi} berhasil dinonaktifkan.");
    }

    public function destroy(Location $lokasi): RedirectResponse
    {
        if ($lokasi->events()->exists()) {
            return back()->with('error', "Lokasi {$lokasi->nama_lokasi} sudah dipakai event sehingga tidak dapat dihapus. Nonaktifkan saja.");
        }

        AuditLog::deleteAndRecord('hapus_lokasi', $lokasi);

        return back()->with('status', "Lokasi {$lokasi->nama_lokasi} berhasil dihapus.");
    }

    private function form(Location $lokasi): View
    {
        return view('master.lokasi.form', ['lokasi' => $lokasi]);
    }
}
