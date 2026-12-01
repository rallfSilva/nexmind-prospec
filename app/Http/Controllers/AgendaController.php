<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Agenda de lembretes: atrasados, hoje, próximos dias e concluídos recentes. */
class AgendaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $sellers = $user->canManageData() ? User::where('active', true)->orderBy('name')->get(['id', 'name']) : collect();
        $who = $user->canManageData() && $request->filled('vendedor') ? User::findOrFail((int) $request->query('vendedor')) : $user;

        $pending = Reminder::pending()->where('user_id', $who->id)->with('agency:id,name,uf')->orderBy('due_at')->get();
        $today = now()->endOfDay();
        $groups = [
            'Atrasados' => $pending->filter(fn ($r) => $r->due_at->lt(now()->startOfDay())),
            'Hoje' => $pending->filter(fn ($r) => $r->due_at->between(now()->startOfDay(), $today)),
            'Próximos 7 dias' => $pending->filter(fn ($r) => $r->due_at->gt($today) && $r->due_at->lte(now()->addDays(7)->endOfDay())),
            'Mais adiante' => $pending->filter(fn ($r) => $r->due_at->gt(now()->addDays(7)->endOfDay())),
        ];
        $done = Reminder::where('user_id', $who->id)->whereNotNull('done_at')->where('done_at', '>=', now()->subDays(7))
            ->with('agency:id,name,uf')->orderByDesc('done_at')->limit(30)->get();

        return view('agenda.index', compact('groups', 'done', 'who', 'sellers'));
    }
}
