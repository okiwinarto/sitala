<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\AgreementEvaluation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AgreementEvaluationController extends Controller
{
    use AuthorizesRequests;

    /**
     * Simpan evaluasi kepuasan & performa kerja sama berkala.
     */
    public function store(Request $request, Agreement $agreement): RedirectResponse
    {
        $this->authorize('manageEvaluation', $agreement);
        $validated = $request->validate([
            'evaluation_date' => ['required', 'date'],
            'period' => ['required', 'string', 'max:100'],
            'score_rights_obligations' => ['required', 'integer', 'between:1,5'],
            'score_timeliness' => ['required', 'integer', 'between:1,5'],
            'score_communication' => ['required', 'integer', 'between:1,5'],
            'score_compliance' => ['required', 'integer', 'between:1,5'],
            'score_service_impact' => ['required', 'integer', 'between:1,5'],
            'recommendation' => ['required', 'in:perpanjang_tanpa_catatan,perpanjang_dengan_addendum,tidak_diperpanjang,tinjau_ulang'],
            'notes' => ['required', 'string', 'min:5'],
            'action_plan' => ['nullable', 'string'],
        ], [
            'evaluation_date.required' => 'Tanggal evaluasi wajib diisi.',
            'period.required' => 'Periode evaluasi wajib diisi (misal: Tahunan 2026 atau Pra-Perpanjangan).',
            'notes.required' => 'Catatan telaah hasil evaluasi wajib diisi minimal 5 karakter.',
        ]);

        $scores = [
            $validated['score_rights_obligations'],
            $validated['score_timeliness'],
            $validated['score_communication'],
            $validated['score_compliance'],
            $validated['score_service_impact'],
        ];

        $averageScore = AgreementEvaluation::calculateAverage($scores);

        $evaluation = AgreementEvaluation::create([
            'agreement_id' => $agreement->id,
            'evaluator_id' => auth()->id(),
            'evaluation_date' => $validated['evaluation_date'],
            'period' => $validated['period'],
            'score_rights_obligations' => $validated['score_rights_obligations'],
            'score_timeliness' => $validated['score_timeliness'],
            'score_communication' => $validated['score_communication'],
            'score_compliance' => $validated['score_compliance'],
            'score_service_impact' => $validated['score_service_impact'],
            'average_score' => $averageScore,
            'recommendation' => $validated['recommendation'],
            'notes' => $validated['notes'],
            'action_plan' => $validated['action_plan'] ?? null,
        ]);

        ActivityLog::log('evaluation.created', $agreement, [
            'evaluation_id' => $evaluation->id,
            'period' => $evaluation->period,
            'average_score' => $averageScore,
            'recommendation' => $evaluation->recommendation,
        ]);

        return back()->with('success', "Evaluasi kinerja kemitraan (Skor: {$averageScore}/5.00) berhasil disimpan.");
    }

    /**
     * Hapus data evaluasi kinerja.
     */
    public function destroy(Agreement $agreement, AgreementEvaluation $evaluation): RedirectResponse
    {
        $this->authorize('deleteEvaluation', $agreement);

        if ($evaluation->agreement_id !== $agreement->id) {
            abort(404);
        }

        $period = $evaluation->period;
        $evaluation->delete();

        ActivityLog::log('evaluation.deleted', $agreement, [
            'period' => $period,
        ]);

        return back()->with('success', "Evaluasi periode '{$period}' berhasil dihapus.");
    }
}
