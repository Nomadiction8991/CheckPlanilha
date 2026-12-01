<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\LegacyAuthSessionServiceInterface;
use App\Contracts\LegacyPermissionServiceInterface;
use App\DTO\UserFilters;
use App\Models\Legacy\Administracao;
use App\Models\Legacy\Usuario;
use App\Services\LegacyUserBrowserService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

final class LegacyUserBrowserServiceTest extends TestCase
{
    private LegacyAuthSessionServiceInterface $auth;
    private LegacyPermissionServiceInterface $permissions;
    private LegacyUserBrowserService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('administracoes', function (Blueprint $table): void {
            $table->id();
            $table->string('descricao')->nullable();
            $table->string('estado', 2)->nullable();
            $table->string('cidade')->nullable();
            $table->string('cnpj')->nullable();
        });

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('administracao_id')->nullable();
            $table->string('nome')->nullable();
            $table->string('email')->nullable();
            $table->tinyInteger('ativo')->default(1);
            $table->string('endereco_estado', 2)->nullable();
        });

        $this->auth = Mockery::mock(LegacyAuthSessionServiceInterface::class);
        $this->permissions = Mockery::mock(LegacyPermissionServiceInterface::class);

        $this->auth->shouldReceive('currentUser')->andReturn([
            'id' => 1,
            'is_admin' => true,
            'administracao_id' => 1,
        ]);

        $this->permissions->shouldReceive('can')->andReturn(true);

        $this->service = new LegacyUserBrowserService($this->auth, $this->permissions);
    }

    public function testPaginateReturnsAllWhenNoFilters(): void
    {
        Usuario::query()->create([
            'administracao_id' => 1,
            'nome' => 'Ana Silva',
            'email' => 'ana@example.com',
            'ativo' => 1,
            'endereco_estado' => 'SP',
        ]);

        Usuario::query()->create([
            'administracao_id' => 1,
            'nome' => 'Carlos Souza',
            'email' => 'carlos@example.com',
            'ativo' => 1,
            'endereco_estado' => 'RJ',
        ]);

        $filters = new UserFilters(
            administrationId: null,
            search: '',
            status: '',
            state: null,
            page: 1,
            perPage: 10,
        );

        $results = $this->service->paginate($filters);

        self::assertSame(2, $results->total());
    }

    public function testPaginateFiltersByState(): void
    {
        Usuario::query()->create([
            'administracao_id' => 1,
            'nome' => 'Ana Silva',
            'email' => 'ana@example.com',
            'ativo' => 1,
            'endereco_estado' => 'SP',
        ]);

        Usuario::query()->create([
            'administracao_id' => 1,
            'nome' => 'Carlos Souza',
            'email' => 'carlos@example.com',
            'ativo' => 1,
            'endereco_estado' => 'RJ',
        ]);

        $filtersSp = new UserFilters(
            administrationId: null,
            search: '',
            status: '',
            state: 'SP',
            page: 1,
            perPage: 10,
        );
        $resultsSp = $this->service->paginate($filtersSp);

        self::assertSame(1, $resultsSp->total());
        self::assertSame('Ana Silva', $resultsSp->items()[0]->nome);

        $filtersRj = new UserFilters(
            administrationId: null,
            search: '',
            status: '',
            state: 'RJ',
            page: 1,
            perPage: 10,
        );
        $resultsRj = $this->service->paginate($filtersRj);

        self::assertSame(1, $resultsRj->total());
        self::assertSame('Carlos Souza', $resultsRj->items()[0]->nome);
    }

    public function testNonAdminWithoutAdministrationSeesNoUsers(): void
    {
        $this->auth = Mockery::mock(LegacyAuthSessionServiceInterface::class);
        $this->permissions = Mockery::mock(LegacyPermissionServiceInterface::class);
        $this->auth->shouldReceive('currentUser')->andReturn([
            'id' => 2,
            'is_admin' => false,
            'administracao_id' => null,
        ]);
        $this->permissions->shouldReceive('can')->andReturn(false);
        $service = new LegacyUserBrowserService($this->auth, $this->permissions);

        foreach ([[1, 'Ana Silva'], [2, 'Bruno Dias']] as [$administrationId, $name]) {
            Usuario::query()->create([
                'administracao_id' => $administrationId,
                'nome' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'ativo' => 1,
            ]);
        }

        $filters = new UserFilters(
            administrationId: null,
            search: '',
            status: '',
            state: null,
            page: 1,
            perPage: 10,
        );

        self::assertSame(0, $service->paginate($filters)->total());
        self::assertSame(0, $service->countAll());
        self::assertCount(0, $service->administrationOptions());
    }

    public function testNonAdminSeesUsersAndAdministrationsInEveryPermittedScope(): void
    {
        $this->auth = Mockery::mock(LegacyAuthSessionServiceInterface::class);
        $this->permissions = Mockery::mock(LegacyPermissionServiceInterface::class);
        $this->auth->shouldReceive('currentUser')->andReturn([
            'id' => 2,
            'is_admin' => false,
            'administracao_id' => 1,
            'administracoes_permitidas' => [2],
        ]);
        $this->permissions->shouldReceive('can')->andReturn(false);
        $service = new LegacyUserBrowserService($this->auth, $this->permissions);

        foreach ([[1, 'Ana Silva'], [2, 'Bruno Dias'], [3, 'Caio Lima']] as [$administrationId, $name]) {
            Usuario::query()->create([
                'administracao_id' => $administrationId,
                'nome' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'ativo' => 1,
            ]);
        }
        Administracao::query()->create(['id' => 1, 'descricao' => 'Administração 1']);
        Administracao::query()->create(['id' => 2, 'descricao' => 'Administração 2']);

        $filters = new UserFilters(
            administrationId: null,
            search: '',
            status: '',
            state: null,
            page: 1,
            perPage: 10,
        );

        self::assertSame(2, $service->paginate($filters)->total());
        self::assertSame(2, $service->countAll());
        self::assertSame([1, 2], $service->administrationOptions()->pluck('id')->all());

        $selectedScope = new UserFilters(
            administrationId: 2,
            search: '',
            status: '',
            state: null,
            page: 1,
            perPage: 10,
        );
        self::assertSame('Bruno Dias', $service->paginate($selectedScope)->items()[0]->nome);

        $outsideScope = new UserFilters(
            administrationId: 3,
            search: '',
            status: '',
            state: null,
            page: 1,
            perPage: 10,
        );
        self::assertSame(0, $service->paginate($outsideScope)->total());
    }

    public function testSearchTreatsWildcardCharactersAsLiteralText(): void
    {
        foreach ([[1, 'Ana_Lima', 'ana1@x.com'], [2, 'Ana Lima', 'ana2@x.com'], [3, 'Ana 100%', 'ana3@x.com']] as [$id, $nome, $email]) {
            $user = new Usuario();
            $user->forceFill(['id' => $id, 'nome' => $nome, 'email' => $email, 'ativo' => 1]);
            $user->save();
        }

        $underscore = $this->service->paginate(new UserFilters(administrationId: null, search: '_', status: '', state: null, page: 1, perPage: 10));
        self::assertSame(1, $underscore->total());
        self::assertSame('Ana_Lima', $underscore->items()[0]->nome);

        $percent = $this->service->paginate(new UserFilters(administrationId: null, search: '%', status: '', state: null, page: 1, perPage: 10));
        self::assertSame(1, $percent->total());
        self::assertSame('Ana 100%', $percent->items()[0]->nome);
    }
}
