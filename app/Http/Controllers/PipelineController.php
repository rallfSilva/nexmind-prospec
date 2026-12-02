<?php

namespace App\Http\Controllers;

use App\Crm\Pipeline;
use App\Crm\Stage;
use App\Models\Opportunity;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Funil de vendas em colunas, uma por etapa. */
class PipelineController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $sellers = $user->canManageData() ? User::where('active', true)->orderBy('name')->get(['id', 'name']) : collect();
        // Vendedor vê a própria carteira; gestor escolhe: todos, um vendedor ou "sem responsável".
        $owner = $user->canManageData() ? (string) $request->query('vendedor', '') : (string) $user->id;
        $showClosed = $request->boolean('fechadas');

        $query = Opportunity::query()
            ->with(['agency:id,name,uf,kind,lead_score,latest_level,latest_index', 'owner:id,name'])
            ->whereIn('stage', $showClosed ? array_keys(Stage::LABELS) : Stage::OPEN);
        if ($owner === 'sem') {
            $query->whereNull('user_id');
        } elseif ($owner !== '') {
            $query->where('user_id', (int) $owner);
        }
        $opportunities = $query->orderByDesc('stage_changed_at')->limit(2000)->get();

        $nextReminders = Reminder::pending()
            ->whereIn('agency_id', $opportunities->pluck('agency_id'))
            ->orderBy('due_at')->get(['agency_id', 'title', 'due_at'])
            ->unique('agency_id')->keyBy('agency_id');

        $stages = $showClosed ? Stage::LABELS : array_intersect_key(Stage::LABELS, array_flip(Stage::OPEN));
        $columns = collect($stages)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'items' => $opportunities->where('stage', $key)->values(),
        ]);

        return view('pipeline.index', compact('columns', 'sellers', 'owner', 'showClosed', 'nextReminders'));
    }

    public function move(Request $request, Opportunity $opportunity, Pipeline $pipeline): RedirectResponse
    {
        $this->authorize('work-agency', $opportunity->agency);
        $data = $request->validate(['stage' => ['required', Rule::in(array_diff(array_keys(Stage::LABELS), ['perdido']))]]);
        $pipeline->move($opportunity, $data['stage'], $request->user());

        return back()->with('status', $opportunity->agency->name.' foi para "'.Stage::label($data['stage']).'".');
    }
}
