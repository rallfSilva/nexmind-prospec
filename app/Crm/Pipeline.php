<?php

namespace App\Crm;

use App\Models\Activity;
use App\Models\Agency;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Regras do funil: abrir, mover e repassar oportunidades, sempre registrando no histórico. */
class Pipeline
{
    public function start(Agency $agency, ?User $owner, User $actor): Opportunity
    {
        return DB::transaction(function () use ($agency, $owner, $actor) {
            $opportunity = $agency->opportunity()->firstOrNew([], ['stage' => 'novo', 'stage_changed_at' => now()]);
            $isNew = ! $opportunity->exists;
            $changedOwner = $opportunity->user_id !== $owner?->id;
            $opportunity->user_id = $owner?->id;
            $opportunity->save();

            if ($isNew) {
                $this->log($agency, $actor, 'etapa', 'Oportunidade aberta em "'.Stage::label('novo').'"'.($owner ? ', com '.$owner->name.' como responsável.' : '.'));
            } elseif ($changedOwner) {
                $this->log($agency, $actor, 'responsavel', $owner ? 'Responsável agora é '.$owner->name.'.' : 'Oportunidade ficou sem responsável.');
            }
            $agency->setRelation('opportunity', $opportunity);

            return $opportunity;
        });
    }

    public function move(Opportunity $opportunity, string $stage, User $actor, ?string $lostReason = null): void
    {
        if ($opportunity->stage === $stage && $stage !== 'perdido') {
            return;
        }
        DB::transaction(function () use ($opportunity, $stage, $actor, $lostReason) {
            $from = $opportunity->stage;
            $opportunity->fill([
                'stage' => $stage,
                'stage_changed_at' => now(),
                'closed_at' => Stage::isClosed($stage) ? now() : null,
                'lost_reason' => $stage === 'perdido' ? $lostReason : null,
            ])->save();

            $text = 'De "'.Stage::label($from).'" para "'.Stage::label($stage).'".';
            if ($stage === 'perdido' && $lostReason) {
                $text .= ' Motivo: '.$lostReason;
            }
            $this->log($opportunity->agency, $actor, 'etapa', $text);
        });
    }

    private function log(Agency $agency, User $actor, string $type, string $body): void
    {
        Activity::create(['agency_id' => $agency->id, 'user_id' => $actor->id, 'type' => $type, 'body' => $body, 'happened_at' => now()]);
    }
}
