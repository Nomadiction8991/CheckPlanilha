<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\LegacyAuthSessionServiceInterface;
use App\Contracts\LegacyNavigationServiceInterface;
use App\Contracts\LegacyPermissionServiceInterface;
use App\Contracts\LegacyProductUtilityServiceInterface;
use App\Models\Legacy\Produto;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

final class LegacyProductUtilityCompatibilityTest extends TestCase
{
    public function testCopyLabelsPageRendersCompatibilityView(): void
    {
        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn([
                'id' => 7,
                'codigo' => '12-3456',
                'descricao' => 'Central Cuiabá',
            ]);
            $mock->shouldReceive('availableAdministrations')->andReturn(collect([
                (object) ['id' => 4, 'descricao' => 'Administração Centro-Oeste'],
            ]));
            $mock->shouldReceive('availableChurches')->withAnyArgs()->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('filterPinStates')->andReturn([]);
            $mock->shouldReceive('labelManualCodes')->with(7, 3)->andReturn(['12-3456/000233']);
        });

        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('labelCopyData')->once()->with(7, 3)->andReturn([
                'church' => [
                    'id' => 7,
                    'descricao' => 'Central Cuiabá',
                    'codigo' => '12-3456',
                ],
                'dependencies' => [
                    ['id' => 3, 'descricao' => 'SECRETARIA'],
                    ['id' => 4, 'descricao' => 'TESOURARIA'],
                ],
                'products' => [
                    ['codigo' => 'A-101', 'dependencia' => 'SECRETARIA'],
                    ['codigo' => 'A-102', 'dependencia' => 'SECRETARIA'],
                ],
                'selected_dependency_id' => 3,
                'total_products' => 2,
                'unique_codes' => 2,
                'codes' => 'A-101,A-102',
            ]);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get(route('migration.labels.index', [
            'administracao_id' => 4,
            'estado' => 'MT',
            'comum_id' => 7,
            'dependencia' => 3,
        ]));

        $response->assertOk();
        $response->assertSee('A-101,A-102');
        $response->assertSee('12-3456/000233');
        $response->assertSee('Igreja');
        $response->assertSee('Selecione uma igreja');
        $response->assertSee('Buscar igreja', false);
        $response->assertSee('data-labels-church-search', false);
        $response->assertSee('Buscar administração', false);
        $response->assertSee('data-labels-admin-search', false);
        $response->assertSee('data-labels-filter-form', false);
        $response->assertSee('data-labels-server-filter', false);
        $response->assertDontSee('data-labels-filter-status', false);
        $response->assertSee('window.showToast', false);
        $response->assertDontSee('Voltar aos produtos');
        $response->assertSee('data-labels-filter-autosubmit', false);
        $response->assertSee('data-filter-open', false);
        $response->assertSee('aria-controls="filtros-labels"', false);
        $this->assertMatchesRegularExpression('/<div class="filters-bar">.*?data-filter-search.*?<dialog\b[^>]*data-filter-dialog[^>]*>.*?name="administracao_id".*?name="estado".*?<select\b[^>]*name="comum_id".*?name="dependencia".*?<\/dialog>/s', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<select\b[^>]*id="labels-church-select"[^>]*data-labels-server-filter/', $response->getContent());
        $response->assertDontSee("form.querySelector('[data-labels-church-select]')?.addEventListener('change'", false);
        $response->assertSee('submitLabelsIfChanged', false);
        $response->assertSee('Atualizando etiquetas…', false);
        $response->assertSee("form.querySelectorAll('[data-labels-server-filter]')", false);
        $response->assertSee('resetPage', false);
        $response->assertSee('field.disabled = true', false);
        $response->assertSee("adminSelect.dispatchEvent(new Event('change'", false);
        $response->assertSee("select.dispatchEvent(new Event('change'", false);
        $response->assertSee('Administração Centro-Oeste');
        $response->assertSee('Etiquetas manuais');
        $response->assertSee('Copiar manuais');
        $response->assertSee('Verificados');
        $response->assertSee('Todos');
    }

    public function testCopyLabelsPageOpensWithoutChurchSelected(): void
    {
        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn([
                'id' => 7,
                'codigo' => '12-3456',
                'descricao' => 'Central Cuiabá',
            ]);
            $mock->shouldReceive('availableAdministrations')->andReturn(collect([
                (object) ['id' => 4, 'descricao' => 'Administração Centro-Oeste'],
            ]));
            $mock->shouldReceive('availableChurches')->withAnyArgs()->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('filterPinStates')->andReturn([]);
        });

        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get(route('migration.labels.index'));

        $response->assertOk();
        $response->assertSee('Selecione uma igreja acima para carregar as etiquetas.');
        $response->assertSee('Selecione uma igreja');
        $response->assertSee('data-labels-admin-search', false);
        $response->assertSee('Administração Centro-Oeste');
        $response->assertSee('data-filter-open', false);
        $response->assertSee('aria-controls="filtros-labels"', false);
        $this->assertMatchesRegularExpression('/<dialog\b[^>]*data-filter-dialog[^>]*>.*?name="dependencia".*?<\/dialog>/s', $response->getContent());
    }

    public function testCopyLabelsPageFiltersChurchesByAdministration(): void
    {
        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn([
                'id' => 7,
                'codigo' => '12-3456',
                'descricao' => 'Central Cuiabá',
            ]);
            $mock->shouldReceive('availableAdministrations')->andReturn(collect([
                (object) ['id' => 4, 'descricao' => 'Administração Centro-Oeste'],
                (object) ['id' => 5, 'descricao' => 'Administração Sul'],
            ]));
            $mock->shouldReceive('availableChurches')->withAnyArgs()->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('filterPinStates')->andReturn([]);
        });

        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get(route('migration.labels.index', ['administracao_id' => 4]));

        $response->assertOk();
        $response->assertSee('value="4" selected', false);
        $response->assertSee('Administração Centro-Oeste');
    }

    public function testCopyLabelsPageFiltersChurchesByState(): void
    {
        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn([
                'id' => 7,
                'codigo' => '12-3456',
                'descricao' => 'Central Cuiabá',
            ]);
            $mock->shouldReceive('availableAdministrations')->andReturn(collect([
                (object) ['id' => 4, 'descricao' => 'Administração Centro-Oeste'],
            ]));
            $mock->shouldReceive('availableChurches')->with(4, 'MT')->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('availableChurches')->withNoArgs()->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('filterPinStates')->andReturn([]);
        });

        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get(route('migration.labels.index', ['administracao_id' => 4, 'estado' => 'mt']));

        $response->assertOk();
        $response->assertSee('Estado (UF)');
        $response->assertSee('value="MT" selected', false);
    }

    public function testManualLabelsEndpointPersistsCodes(): void
    {
        $this->mock(LegacyPermissionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('can')->once()->with('products.edit')->andReturn(true);
        });

        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('availableChurches')->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('labelManualCodes')->once()->with(7, 3)->andReturn([]);
            $mock->shouldReceive('saveLabelManualCodes')->once()->with(7, 3, ['12-3456/000233']);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
            'legacy_permissions' => ['products.edit' => true],
        ])->postJson(route('migration.labels.manual.store'), [
            'comum_id' => 7,
            'dependencia_id' => 3,
            'numero' => '233',
            'action' => 'add',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'codes' => ['12-3456/000233'],
            'manual_labels' => '12-3456/000233',
            'code' => '12-3456/000233',
        ]);
    }

    public function testManualLabelsEndpointRequiresProductEditPermission(): void
    {
        $this->mock(LegacyPermissionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('can')->once()->with('products.edit')->andReturn(false);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'comum_id' => 7,
            'is_admin' => false,
            'legacy_permissions' => ['products.view' => true, 'products.edit' => false],
        ])->postJson(route('migration.labels.manual.store'), [
            'comum_id' => 7,
            'dependencia_id' => 3,
            'numero' => '233',
            'action' => 'add',
        ]);

        $response->assertRedirect(route('migration.dashboard'));
        $response->assertSessionHas('status', 'Seu perfil não tem permissão para executar esta ação.');
    }

    public function testReadOnlyUserDoesNotSeeManualLabelMutationControls(): void
    {
        $this->mock(LegacyPermissionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('can')->once()->with('products.view')->andReturn(true);
            $mock->shouldReceive('currentPermissions')->andReturn([
                'products.view' => true,
                'products.edit' => false,
            ]);
        });
        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn(null);
            $mock->shouldReceive('filterPinStates')->andReturn([]);
            $mock->shouldReceive('availableAdministrations')->andReturn(collect());
            $mock->shouldReceive('availableChurches')->withAnyArgs()->andReturn(collect());
        });
        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'comum_id' => 7,
            'is_admin' => false,
            'legacy_permissions' => ['products.view' => true, 'products.edit' => false],
        ])->get(route('migration.labels.index'));

        $response->assertOk();
        $response->assertDontSee('data-save-url=', false);
    }

    public function testLegacyCopyLabelsRouteRedirectsToLabelsPage(): void
    {
        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get('/products/label?comum_id=7&dependencia=3');

        $response->assertRedirect(route('migration.labels.index', ['comum_id' => 7, 'dependencia' => 3]));
    }

    public function testObservationPageRendersCompatibilityForm(): void
    {
        $product = new Produto([
            'id_produto' => 19,
            'comum_id' => 7,
            'codigo' => 'A-101',
            'bem' => 'CADEIRA',
            'complemento' => 'METALICA',
            'observacao' => 'RISCO NO ENCOSTO',
        ]);
        $product->exists = true;

        $this->mock(LegacyAuthSessionServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('currentUser')->andReturn([
                'id' => 9,
                'nome' => 'Maria Silva',
                'email' => 'MARIA@EXEMPLO.COM',
                'comum_id' => 7,
                'administracao_id' => 4,
                'is_admin' => false,
            ]);
            $mock->shouldReceive('currentChurch')->andReturn([
                'id' => 7,
                'codigo' => '12-3456',
                'descricao' => 'Central Cuiabá',
            ]);
            $mock->shouldReceive('availableChurches')->andReturn(collect([
                (object) ['id' => 7, 'codigo' => '12-3456', 'descricao' => 'Central Cuiabá'],
            ]));
            $mock->shouldReceive('filterPinStates')->andReturn([]);
        });

        $this->mock(LegacyNavigationServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('navigation')->andReturn([]);
        });

        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock) use ($product): void {
            $mock->shouldReceive('findForChurch')->once()->with(19, 7)->andReturn($product);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->get('/products/observation?id_produto=19&comum_id=7');

        $response->assertOk();
        $response->assertSee('Observação do produto.');
        $response->assertSee('RISCO NO ENCOSTO');
    }

    public function testObservationEndpointReturnsLegacyJsonPayload(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('updateObservation')->once()->with(19, 7, 'risco no encosto')->andReturn(true);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/observation', [
            'produto_id' => 19,
            'comum_id' => 7,
            'observacoes' => 'risco no encosto',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Observação salva com sucesso',
            'sucesso' => true,
            'mensagem' => 'Observação salva com sucesso',
        ]);
    }

    public function testCheckEndpointReturnsLegacyJsonPayload(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('updateCheck')->once()->with(19, 7, true)->andReturn(true);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/check', [
            'produto_id' => 19,
            'comum_id' => 7,
            'checado' => 1,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Status atualizado com sucesso',
        ]);
    }

    public function testLabelEndpointReturnsLegacyJsonPayload(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('updateLabel')->once()->with(19, 7, true)->andReturn(true);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/label', [
            'produto_id' => 19,
            'comum_id' => 7,
            'imprimir' => 1,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Etiqueta atualizada com sucesso',
        ]);
    }

    public function testSignEndpointReturnsLegacyJsonPayload(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('signProducts')->once()->with([19, 20], 7, 9, 'assinar')->andReturn(2);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/sign', [
            'acao' => 'assinar',
            'PRODUTOS' => [19, 20],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Assinatura aplicada com sucesso.',
            'updated' => 2,
        ]);
    }

    public function testSignEndpointRejectsPartiallyNumericProductIdentifiers(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('signProducts');
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/sign', [
            'acao' => 'assinar',
            'PRODUTOS' => [19, '20abc'],
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Lista de produtos inválida.',
        ]);
    }

    public function testSignEndpointRejectsProductIdentifiersOutsideAnArray(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('signProducts');
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->postJson('/products/sign', [
            'acao' => 'assinar',
            'PRODUTOS' => '19',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Lista de produtos inválida.',
        ]);
    }

    public function testClearEditsRedirectsBackToProductsIndex(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('clearEdits')->once()->with(19, 7);
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->post('/products/clear-edits', [
            'id_PRODUTO' => 19,
            'comum_id' => 7,
            'pagina' => 2,
            'busca' => 'CADEIRA',
        ]);

        $response->assertRedirect('/products?comum_id=7&pagina=2&busca=CADEIRA');
        $response->assertSessionHas('status', 'Edições limpas com sucesso!');
    }

    public function testClearEditsReportsWhenProductDoesNotBelongToSelectedChurch(): void
    {
        $this->mock(LegacyProductUtilityServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('clearEdits')
                ->once()
                ->with(19, 7)
                ->andThrow(new RuntimeException('Produto não encontrado para a igreja selecionada.'));
        });

        $response = $this->withSession([
            '_enforce_legacy_auth' => true,
            'usuario_id' => 9,
            'usuario_nome' => 'Maria Silva',
            'usuario_email' => 'MARIA@EXEMPLO.COM',
            'comum_id' => 7,
            'is_admin' => false,
        ])->post('/products/clear-edits', [
            'id_PRODUTO' => 19,
            'comum_id' => 7,
        ]);

        $response->assertRedirect('/products?comum_id=7');
        $response->assertSessionHas('status', 'Produto não encontrado para a igreja selecionada.');
        $response->assertSessionHas('status_type', 'error');
    }
}
