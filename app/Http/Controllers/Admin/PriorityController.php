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
            'resolve_time_minutes'  => ['required','integer','min:1'],
            'redirect'              => ['nullable','string'],
        ]);

        // NOTE: jika tabel priorities TIDAK punya timestamps,
        // pastikan model Priority: public $timestamps = false;
        $priority->update([
            'response_time_minutes' => (int) $data['response_time_minutes'],
            'resolve_time_minutes'  => (int) $data['resolve_time_minutes'],
        ]);

        $to = $data['redirect'] ?: url()->previous();

        return redirect()->to($to)->with('success', 'SLA berhasil diperbarui.');
    }

    /**
     * Simpan perubahan banyak priority sekaligus (halaman index)
     * Mendukung 2 bentuk payload:
     * - BARU (disarankan):
     *   priorities[<id>][response_time_minutes], priorities[<id>][resolve_time_minutes]
     * - LAMA (kompatibel):
     *   sla[<id>] hanya untuk response_time_minutes
     */
    public function updateAll(Request $request)
    {
        $payload = $request->validate([
            // struktur baru
            'priorities'                                 => ['sometimes','array'],
            'priorities.*.response_time_minutes'         => ['nullable','integer','min:1'],
            'priorities.*.resolve_time_minutes'          => ['nullable','integer','min:1'],

            // struktur lama (fallback)
            'sla'                                        => ['sometimes','array'],
            'sla.*'                                      => ['nullable','integer','min:1'],

            'redirect'                                   => ['nullable','string'],
        ]);

        DB::transaction(function () use ($payload) {
            // 1) Struktur baru (response + resolve)
            if (!empty($payload['priorities'])) {
                foreach ($payload['priorities'] as $id => $values) {
                    $updates = [];
                    if (array_key_exists('response_time_minutes', $values) && $values['response_time_minutes'] !== null && $values['response_time_minutes'] !== '') {
                        $updates['response_time_minutes'] = (int) $values['response_time_minutes'];
                    }
                    if (array_key_exists('resolve_time_minutes', $values) && $values['resolve_time_minutes'] !== null && $values['resolve_time_minutes'] !== '') {
                        $updates['resolve_time_minutes'] = (int) $values['resolve_time_minutes'];
                    }
                    if ($updates) {
                        Priority::whereKey($id)->update($updates);
                    }
                }
            }

            // 2) Struktur lama (hanya response) — tetap didukung agar tidak memutus UI lama
            if (!empty($payload['sla'])) {
                foreach ($payload['sla'] as $id => $minutes) {
                    if ($minutes === null || $minutes === '') continue;
                    Priority::whereKey($id)->update([
                        'response_time_minutes' => (int) $minutes,
                    ]);
                }
            }
        });

        $to = $payload['redirect'] ?? url()->previous();

        return redirect()->to($to)->with('success', 'SLA berhasil diperbarui.');
    }
}
