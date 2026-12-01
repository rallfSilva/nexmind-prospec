<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Pntp\LeadScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pesos da pontuação do lead. */
class ScoreController extends Controller
{
    public function edit(): View
    {
        $distribution = collect([[80, 100], [60, 79], [40, 59], [20, 39], [0, 19]])
            ->map(fn ($r) => ['range' => "{$r[0]} a {$r[1]}", 'total' => Agency::whereBetween('lead_score', $r)->count()]);

        return view('score.edit', ['rules' => LeadScorer::RULES, 'weights' => LeadScorer::weights(), 'distribution' => $distribution]);
    }

    public function update(Request $request, LeadScorer $scorer): RedirectResponse
    {
        $rules = [];
        foreach (array_keys(LeadScorer::RULES) as $key) {
            $rules["pesos.{$key}"] = ['required', 'integer', 'between:0,100'];
        }
        $data = $request->validate($rules, [], collect(LeadScorer::RULES)->mapWithKeys(fn ($r, $k) => ["pesos.{$k}" => $r['label']])->all());

        LeadScorer::saveWeights($data['pesos']);
        $total = $scorer->scoreAll();

        return back()->with('status', "Pesos salvos. Pontuação recalculada para {$total} órgãos.");
    }

    public function reset(LeadScorer $scorer): RedirectResponse
    {
        LeadScorer::saveWeights(array_map(fn ($r) => $r['weight'], LeadScorer::RULES));
        $scorer->scoreAll();

        return back()->with('status', 'Pesos voltaram ao padrão.');
    }
}
