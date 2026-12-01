<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Operations\Audit;
use App\Domain\Social\MetaConfig;
use App\Jobs\PublishSocialChannel;
use App\Models\OperationalEvent;
use App\Models\Publication;
use App\Models\PublicationAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Operator actions on social delivery. Only today's menu can be sent: an old menu is wrong news. */
class SocialController
{
    /** «Tentar novamente» after a failure, or after the operator checked an unconfirmed post did not go out. */
    public function retry(Request $request, Publication $publication, string $channel, Audit $audit): RedirectResponse
    {
        $this->guard($publication, $channel);
        $updated = PublicationAttempt::where('publication_id', $publication->id)->where('channel', $channel)
            ->whereIn('status', PublicationAttempt::RETRYABLE)
            ->update(['status' => 'queued', 'error' => null, 'started_at' => null]);
        if (!$updated) return back()->with('error', 'Este envio já não pode ser repetido.');

        PublishSocialChannel::dispatch($publication->id, $channel);
        $audit->write('social.retried', $publication, ['channel' => $channel], $request);
        return back()->with('success', 'Envio para o '.ucfirst($channel).' colocado em fila.');
    }

    /** The operator saw the post on the page: close an unconfirmed attempt without sending again. */
    public function confirm(Request $request, Publication $publication, string $channel, Audit $audit): RedirectResponse
    {
        abort_unless(in_array($channel, MetaConfig::CHANNELS, true), 404);
        $updated = PublicationAttempt::where('publication_id', $publication->id)->where('channel', $channel)
            ->where('status', 'unconfirmed')
            ->update(['status' => 'published', 'error' => null, 'completed_at' => now()]);
        if (!$updated) return back()->with('error', 'Não há nada por confirmar neste canal.');

        OperationalEvent::whereNull('resolved_at')->where('dedupe_key', "social:{$channel}:{$publication->id}")->update(['resolved_at' => now()]);
        $audit->write('social.confirmed', $publication, ['channel' => $channel], $request);
        return back()->with('success', 'Marcado como publicado no '.ucfirst($channel).'.');
    }

    /** Explicitly post a later version (e.g. a correction) that was not sent automatically. */
    public function publishVersion(Request $request, Publication $publication, Audit $audit): RedirectResponse
    {
        $this->guard($publication);
        $latest = Publication::where('daily_menu_id', $publication->daily_menu_id)->max('version');
        if ($publication->version !== (int) $latest) return back()->with('error', 'Só a versão mais recente pode ser enviada.');

        $queued = DB::transaction(function () use ($publication) {
            $channels = [];
            foreach (MetaConfig::CHANNELS as $channel) {
                if (!MetaConfig::ready($channel)) continue;
                $n = PublicationAttempt::where('publication_id', $publication->id)->where('channel', $channel)
                    ->where('status', 'skipped')->update(['status' => 'queued']);
                if ($n) $channels[] = $channel;
            }
            return $channels;
        });
        if (!$queued) return back()->with('error', 'Esta versão já foi enviada ou as redes não estão configuradas.');

        foreach ($queued as $channel) PublishSocialChannel::dispatch($publication->id, $channel);
        $audit->write('social.version-sent', $publication, ['channels' => $queued], $request);
        return back()->with('success', 'Versão '.$publication->version.' enviada para as redes.');
    }

    private function guard(Publication $publication, ?string $channel = null): void
    {
        abort_if($channel !== null && !in_array($channel, MetaConfig::CHANNELS, true), 404);
        abort_unless($publication->dailyMenu?->service_date?->isToday(), 422, 'Só é possível enviar o menu de hoje.');
        abort_if($channel !== null && !MetaConfig::ready($channel), 422, 'Este canal não está configurado.');
    }
}
