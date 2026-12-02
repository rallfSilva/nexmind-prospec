<?php

namespace App\Http\Controllers;

use App\Crm\Stage;
use App\Models\Activity;
use App\Models\Opportunity;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Carteira por vendedor: oportunidades por etapa, ganhos, lembretes atrasados e último contato. */
class PortfolioController extends Controller
{
    public function __invoke(): View
    {
        $counts = Opportunity::query()->selectRaw('user_id, stage, count(*) as total, sum(value) as amount')
            ->groupBy('user_id', 'stage')->get()->groupBy(fn ($r) => $r->user_id ?? 0);
        $overdue = Reminder::pending()->where('due_at', '<', now()->startOfDay())
            ->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $lastActivity = Activity::query()->selectRaw('user_id, max(happened_at) as last_at')->groupBy('user_id')->pluck('last_at', 'user_id');

        $row = function ($id, string $name, ?string $role) use ($counts, $overdue, $lastActivity) {
            $byStage = collect($counts->get($id, []))->keyBy('stage');
            $open = collect(Stage::OPEN)->sum(fn ($s) => (int) ($byStage[$s]->total ?? 0));

            return [
                'id' => $id, 'name' => $name, 'role' => $role,
                'stages' => collect(Stage::LABELS)->map(fn ($l, $s) => (int) ($byStage[$s]->total ?? 0)),
                'open' => $open,
                'pipeline_value' => collect(Stage::OPEN)->sum(fn ($s) => (float) ($byStage[$s]->amount ?? 0)),
                'won_value' => (float) ($byStage['ganho']->amount ?? 0),
                'overdue' => (int) ($overdue[$id] ?? 0),
                'last_activity' => isset($lastActivity[$id]) ? Carbon::parse($lastActivity[$id]) : null,
            ];
        };

        $rows = User::where('active', true)->orderBy('name')->get()
            ->map(fn (User $u) => $row($u->id, $u->name, $u->roleLabel()))
            ->filter(fn ($r) => $r['role'] === User::ROLES['vendedor'] || $r['open'] > 0 || $r['stages']->sum() > 0)
            ->values();
        $unassigned = $row(0, 'Sem responsável', null);

        return view('portfolio.index', ['rows' => $rows, 'unassigned' => $unassigned, 'stages' => Stage::LABELS]);
    }
}
