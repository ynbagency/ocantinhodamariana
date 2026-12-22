<?php
namespace App\Http\Controllers\Operation;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only activity log for owners/admins. The log is append-only: there are no edit or delete routes. */
class AuditController
{
    public const AREAS = [
        'publicacao' => ['Publicação', ['daily-menu.', 'social.']],
        'carta' => ['Carta', ['menu.']],
        'conteudos' => ['Conteúdos e fotografias', ['editorial.', 'media.']],
        'encomendas' => ['Encomendas', ['order.']],
        'clientes' => ['Clientes', ['loyalty.']],
        'administracao' => ['Administração', ['restaurant.', 'screen.', 'user.', 'account.']],
    ];

    public const PERIODS = [7 => 'Últimos 7 dias', 30 => 'Últimos 30 dias', 90 => 'Últimos 90 dias', 365 => 'Último ano'];

    /** Plain-language description of each action («Mariana publicou os pratos do dia»). */
    public const LABELS = [
        'daily-menu.published' => 'publicou os pratos do dia',
        'daily-menu.scheduled' => 'agendou os pratos do dia',
        'daily-menu.schedule-cancelled' => 'cancelou o agendamento dos pratos do dia',
        'daily-menu.copied-yesterday' => 'copiou os pratos de ontem',
        'daily-menu.availability' => 'mudou a disponibilidade de um prato do dia',
        'social.version-sent' => 'enviou os pratos do dia para as redes sociais',
        'social.retried' => 'repetiu o envio para uma rede social',
        'social.confirmed' => 'confirmou uma publicação feita à mão',
        'menu.category.created' => 'criou uma secção da carta',
        'menu.category.updated' => 'alterou uma secção da carta',
        'menu.item.created' => 'acrescentou um prato à carta',
        'menu.item.updated' => 'alterou um prato da carta',
        'editorial.created' => 'criou um conteúdo da TV',
        'editorial.updated' => 'alterou um conteúdo da TV',
        'editorial.toggled' => 'ativou ou desativou um conteúdo da TV',
        'editorial.deleted' => 'apagou um conteúdo da TV',
        'media.uploaded' => 'carregou uma fotografia',
        'media.updated' => 'alterou uma fotografia',
        'media.focus.updated' => 'alterou o ponto focal de uma fotografia',
        'media.deleted' => 'apagou uma fotografia',
        'loyalty.customer.created' => 'registou um cliente',
        'loyalty.earned' => 'registou uma visita',
        'loyalty.redeemed' => 'resgatou uma recompensa',
        'loyalty.adjusted' => 'corrigiu o saldo de um cliente',
        'loyalty.reward.created' => 'criou uma recompensa',
        'loyalty.reward.toggled' => 'ativou ou desativou uma recompensa',
        'restaurant.settings.updated' => 'alterou os dados do restaurante',
        'screen.created' => 'registou um ecrã',
        'screen.token_rotated' => 'gerou um novo código de acesso para um ecrã',
        'screen.enabled' => 'ativou um ecrã',
        'screen.disabled' => 'desativou um ecrã',
        'order.accepted' => 'aceitou uma encomenda',
        'order.preparing' => 'começou a preparar uma encomenda',
        'order.ready' => 'marcou uma encomenda como pronta',
        'order.collected' => 'entregou uma encomenda',
        'order.cancelled' => 'cancelou uma encomenda',
        'order.rejected' => 'recusou uma encomenda',
        'order.paused' => 'pôs as encomendas em pausa',
        'order.resumed' => 'voltou a aceitar encomendas',
        'order.item_sold_out' => 'marcou um artigo como esgotado',
        'order.item_available' => 'voltou a disponibilizar um artigo',
        'order.settings_updated' => 'alterou as regras das encomendas',
        'user.invited' => 'convidou uma pessoa',
        'user.invitation_cancelled' => 'cancelou um convite',
        'user.invitation_accepted' => 'aceitou o convite e criou a conta',
        'user.role_changed' => 'mudou o papel de uma pessoa',
        'user.disabled' => 'desativou uma conta',
        'user.enabled' => 'voltou a ativar uma conta',
        'user.two_factor_reset' => 'desligou os dois passos de uma conta',
        'user.reset_link_created' => 'criou uma ligação de recuperação',
        'account.password_changed' => 'mudou a própria palavra-passe',
        'account.password_reset' => 'recuperou a palavra-passe',
        'account.two_factor_enabled' => 'ligou a verificação em dois passos',
        'account.two_factor_disabled' => 'desligou a verificação em dois passos',
        'account.recovery_codes_regenerated' => 'criou novos códigos de recuperação',
    ];

    public function index(Request $request): View
    {
        $f = $request->validate([
            'area' => 'nullable|in:'.implode(',', array_keys(self::AREAS)),
            'pessoa' => 'nullable|integer',
            'periodo' => 'nullable|in:'.implode(',', array_keys(self::PERIODS)),
        ]);
        $days = (int) ($f['periodo'] ?? 7);

        $logs = AuditLog::query()
            ->where('created_at', '>=', now()->subDays($days)->startOfDay())
            ->when($f['area'] ?? null, fn ($q, $area) => $q->where(function ($q) use ($area) {
                foreach (self::AREAS[$area][1] as $prefix) {
                    $q->orWhere('action', 'like', $prefix.'%');
                }
            }))
            ->when(isset($f['pessoa']), fn ($q) => $q->where('user_id', $f['pessoa']))
            ->latest('id')
            ->paginate(50)->withQueryString();

        return view('operation.audit', [
            'days' => $logs->getCollection()->groupBy(fn ($l) => $l->created_at->toDateString()),
            'logs' => $logs,
            'users' => User::whereIn('id', $logs->getCollection()->pluck('user_id')->filter()->unique())->pluck('name', 'id'),
            'people' => User::orderBy('name')->pluck('name', 'id'),
            'filters' => ['area' => $f['area'] ?? '', 'pessoa' => $f['pessoa'] ?? '', 'periodo' => $days],
        ]);
    }

    public static function describe(AuditLog $log): string
    {
        return self::LABELS[$log->action] ?? $log->action;
    }

    /** Short detail line from the stored context. Never shows customer personal data. */
    public static function detail(AuditLog $log): ?string
    {
        $c = $log->context ?? [];
        if (str_starts_with($log->action, 'loyalty.')) {
            if (isset($c['units']) && is_numeric($c['units'])) {
                $u = (int) $c['units'];
                return ($u > 0 ? '+' : '').$u.' '.(abs($u) === 1 ? 'visita' : 'visitas');
            }
            return isset($c['reason']) && is_string($c['reason']) ? '«'.$c['reason'].'»' : null;
        }

        return match (true) {
            isset($c['title']) && is_string($c['title']) => '«'.$c['title'].'»',
            isset($c['name']) && is_string($c['name']) => '«'.$c['name'].'»',
            isset($c['channel']) && is_string($c['channel']) => ucfirst($c['channel']),
            isset($c['channels']) && is_array($c['channels']) => implode(', ', array_map(fn ($x) => ucfirst((string) $x), $c['channels'])),
            isset($c['keys']) && is_array($c['keys']) => count($c['keys']).' '.(count($c['keys']) === 1 ? 'campo' : 'campos'),
            isset($c['version']) => 'Versão '.$c['version'],
            default => null,
        };
    }
}
