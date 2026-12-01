<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\LegacyAuthSessionServiceInterface;
use App\Contracts\LegacyPermissionServiceInterface;
use App\Contracts\LegacyUserBrowserServiceInterface;
use App\DTO\UserFilters;
use App\Models\Legacy\Administracao;
use App\Models\Legacy\Usuario;
use App\Support\LegacySearchPattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LegacyUserBrowserService implements LegacyUserBrowserServiceInterface
{
    public function __construct(
        private readonly LegacyAuthSessionServiceInterface $auth,
        private readonly LegacyPermissionServiceInterface $permissions,
    ) {
    }

    public function paginate(UserFilters $filters): LengthAwarePaginator
    {
        $administrationScopeIds = $this->currentAdministrationScopeIds();
        $denyAll = !$this->canManageOtherAdministrations() && $administrationScopeIds === [];

        return Usuario::query()
            ->with(['administracao:id,descricao'])
            ->when($administrationScopeIds !== null && $administrationScopeIds !== [], static fn ($query) => $query->whereIn('administracao_id', $administrationScopeIds))
            ->when($denyAll, static fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters->administrationId !== null, static fn ($query) => $query->where('administracao_id', $filters->administrationId))
            ->when(
                $filters->state !== null && $filters->state !== '',
                static fn ($query) => $query->where('endereco_estado', $filters->state)
            )
            ->when(
                $filters->search !== '',
                static function ($query) use ($filters): void {
                    $query->where(function ($nested) use ($filters): void {
                        LegacySearchPattern::whereContains($nested, 'nome', $filters->search);
                        LegacySearchPattern::whereContains($nested, 'email', $filters->search, true);
                    });
                }
            )
            ->when(
                $filters->status !== '',
                static fn ($query) => $query->where('ativo', (int) $filters->status)
            )
            ->orderBy('nome')
            ->paginate(
                perPage: $filters->perPage,
                pageName: 'pagina',
                page: $filters->page,
            );
    }

    public function administrationOptions(): Collection
    {
        if ($this->canManageOtherAdministrations()) {
            return Administracao::query()
                ->orderBy('descricao')
                ->get(['id', 'descricao']);
        }

        $administrationIds = $this->currentAdministrationScopeIds();

        if ($administrationIds === []) {
            return collect();
        }

        return Administracao::query()
            ->whereIn('id', $administrationIds)
            ->orderBy('descricao')
            ->get(['id', 'descricao']);
    }

    public function statusOptions(): array
    {
        return [
            '1' => 'Ativos',
            '0' => 'Inativos',
        ];
    }

    public function countAll(): int
    {
        return $this->scopeQuery(null)->count();
    }

    private function scopeQuery(?int $requestedAdministrationId): \Illuminate\Database\Eloquent\Builder
    {
        $administrationScopeIds = $this->currentAdministrationScopeIds();
        $denyAll = !$this->canManageOtherAdministrations() && $administrationScopeIds === [];

        return Usuario::query()
            ->when($administrationScopeIds !== null && $administrationScopeIds !== [], static fn ($query) => $query->whereIn('administracao_id', $administrationScopeIds))
            ->when($requestedAdministrationId !== null, static fn ($query) => $query->where('administracao_id', $requestedAdministrationId))
            ->when($denyAll, static fn ($query) => $query->whereRaw('1 = 0'));
    }

    /**
     * @return array<int, int>|null Null means the user may manage every administration.
     */
    private function currentAdministrationScopeIds(): ?array
    {
        if ($this->canManageOtherAdministrations()) {
            return null;
        }

        $currentUser = $this->auth->currentUser();
        $administrationIds = array_values(array_filter(array_map(
            static fn (mixed $value): int => (int) $value,
            (array) ($currentUser['administracoes_permitidas'] ?? []),
        ), static fn (int $value): bool => $value > 0));
        $currentAdministrationId = (int) ($currentUser['administracao_id'] ?? 0);

        if ($currentAdministrationId > 0) {
            $administrationIds[] = $currentAdministrationId;
        }

        return array_values(array_unique($administrationIds));
    }

    private function canManageOtherAdministrations(): bool
    {
        $currentUser = $this->auth->currentUser();

        if (($currentUser['is_admin'] ?? false) === true) {
            return true;
        }

        return (bool) $this->permissions->can('users.manage_other_administrations');
    }
}
