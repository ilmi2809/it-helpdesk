<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Priority;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriorityController extends Controller
{
    /** Halaman index (manage SLA semua priority) */
    public function index(Request $request)
    {
        $priorities = Priority::orderBy('id')->get();

        // bawa terus nilai redirect agar form bisa mengirim balik
        $redirect = $request->query('redirect');
        return view('admin.priorities.index', compact('priorities', 'redirect'));
    }

    /** Halaman edit satu priority */
    public function edit(Request $request, Priority $priority)
    {
        $redirect = $request->query('redirect');
        return view('admin.priorities.edit', compact('priority', 'redirect'));
    }

    /** Simpan perubahan satu priority (halaman edit) */
    public function update(Request $request, Priority $priority)
    {
        $data = $request->validate([
            'response_time_minutes' => ['required','integer','min:1'],
            'redirect'              => ['nullable','string'],
        ]);

        // NOTE: jika tabel priorities TIDAK punya timestamps,
        // pastikan model Priority: public $timestamps = false;
        $priority->update([
            'response_time_minutes' => (int) $data['response_time_minutes'],
        ]);

        $to = $data['redirect'] ?: url()->previous();

        return redirect()->to($to)->with('success', 'SLA berhasil diperbarui.');
    }

    /** Simpan perubahan banyak priority sekaligus (halaman index) */
    public function updateAll(Request $request)
    {
        $payload = $request->validate([
            'sla'      => ['required','array'],
            'sla.*'    => ['nullable','integer','min:1'], // kosong -> skip
            'redirect' => ['nullable','string'],
        ]);

        $changes = $payload['sla'] ?? [];

        DB::transaction(function () use ($changes) {
            foreach ($changes as $id => $minutes) {
                if ($minutes === null || $minutes === '') continue;
                Priority::whereKey($id)->update([
                    'response_time_minutes' => (int) $minutes,
                ]);
            }
        });

        $to = $payload['redirect'] ?: url()->previous();

        return redirect()->to($to)->with('success', 'SLA berhasil diperbarui.');
    }
}
