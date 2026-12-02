<?php

namespace App\Http\Controllers;

use App\Crm\ActivityType;
use App\Crm\Pipeline;
use App\Crm\Stage;
use App\Models\Activity;
use App\Models\Agency;
use App\Models\Contact;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ações comerciais na ficha do órgão: oportunidade, contatos, histórico e lembretes. */
class CrmController extends Controller
{
    public function start(Request $request, Agency $agency, Pipeline $pipeline): RedirectResponse
    {
        $this->authorize('work-agency', $agency);
        $user = $request->user();
        $owner = $user;
        if ($user->canManageData() && $request->has('user_id')) {
            $owner = $request->filled('user_id') ? $this->seller($request->input('user_id')) : null;
        }
        $pipeline->start($agency, $owner, $user);

        return $this->back($agency, $owner?->id === $user->id ? 'Órgão adicionado à sua carteira.' : 'Responsável atualizado.');
    }

    public function update(Request $request, Agency $agency, Pipeline $pipeline): RedirectResponse
    {
        $this->authorize('work-agency', $agency);
        $opportunity = $agency->opportunity ?? abort(404);
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Stage::LABELS))],
            'value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'lost_reason' => ['nullable', 'required_if:stage,perdido', 'string', 'max:200'],
        ], ['lost_reason.required_if' => 'Informe o motivo da perda.'], ['value' => 'valor', 'lost_reason' => 'motivo da perda']);

        $opportunity->update(['value' => $data['value'] ?? null]);
        $pipeline->move($opportunity, $data['stage'], $request->user(), $data['lost_reason'] ?? null);

        return $this->back($agency, 'Oportunidade atualizada.');
    }

    public function storeContact(Request $request, Agency $agency): RedirectResponse
    {
        $this->authorize('work-agency', $agency);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 ()+.-]+$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['name' => 'nome', 'role' => 'cargo', 'phone' => 'telefone', 'notes' => 'observação']);
        $agency->contacts()->create($data + ['created_by' => $request->user()->id]);

        return $this->back($agency, 'Contato salvo.', 'contatos');
    }

    public function destroyContact(Contact $contact): RedirectResponse
    {
        $this->authorize('work-agency', $contact->agency);
        $contact->delete();

        return $this->back($contact->agency, 'Contato removido.', 'contatos');
    }

    public function storeActivity(Request $request, Agency $agency): RedirectResponse
    {
        $this->authorize('work-agency', $agency);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ActivityType::LABELS))],
            'body' => ['required', 'string', 'max:5000'],
            'happened_at' => ['nullable', 'date', 'before_or_equal:now'],
        ], [], ['type' => 'tipo', 'body' => 'descrição', 'happened_at' => 'data']);
        Activity::create([
            'agency_id' => $agency->id, 'user_id' => $request->user()->id, 'type' => $data['type'],
            'body' => $data['body'], 'happened_at' => $data['happened_at'] ?? now(),
        ]);

        return $this->back($agency, 'Atividade registrada.', 'historico');
    }

    public function storeReminder(Request $request, Agency $agency): RedirectResponse
    {
        $this->authorize('work-agency', $agency);
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'due_at' => ['required', 'date'],
            'user_id' => ['nullable', 'integer'],
        ], [], ['title' => 'o que fazer', 'due_at' => 'quando']);
        $owner = $user->canManageData() && ! empty($data['user_id']) ? $this->seller($data['user_id']) : $user;
        $agency->reminders()->create(['title' => $data['title'], 'due_at' => $data['due_at'], 'user_id' => $owner->id, 'created_by' => $user->id]);

        return $this->back($agency, 'Lembrete criado para '.($owner->id === $user->id ? 'você' : $owner->name).'.', 'lembretes');
    }

    public function toggleReminder(Request $request, Reminder $reminder): RedirectResponse
    {
        $user = $request->user();
        abort_unless($reminder->user_id === $user->id || $user->canManageData(), 403);
        $reminder->update(['done_at' => $reminder->done_at ? null : now()]);

        return back()->with('status', $reminder->done_at ? 'Lembrete concluído.' : 'Lembrete reaberto.');
    }

    private function seller(mixed $id): User
    {
        return User::where('active', true)->findOrFail((int) $id);
    }

    private function back(Agency $agency, string $status, string $anchor = 'crm'): RedirectResponse
    {
        return redirect()->to(route('agencies.show', $agency).'#'.$anchor)->with('status', $status);
    }
}
