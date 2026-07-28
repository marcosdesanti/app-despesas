<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_categoria_protegida_nao_pode_ser_renomeada(): void
    {
        $categoria = Categoria::factory()->create(['protegida' => true, 'nome' => 'Receitas']);

        $categoria->nome = 'Novo Nome';
        $result = $categoria->save();

        $this->assertFalse($result);
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id, 'nome' => 'Receitas']);
    }

    public function test_categoria_protegida_nao_pode_ser_excluida(): void
    {
        $categoria = Categoria::factory()->create(['protegida' => true]);

        $result = $categoria->delete();

        $this->assertFalse($result);
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    public function test_categoria_nao_protegida_pode_ser_excluida(): void
    {
        $categoria = Categoria::factory()->create(['protegida' => false]);

        $categoria->delete();

        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
    }

    public function test_categoria_sem_filhos_e_analitica(): void
    {
        $categoria = Categoria::factory()->create();

        $this->assertTrue($categoria->isAnalitica());
        $this->assertFalse($categoria->isSintetica());
    }

    public function test_categoria_com_filhos_e_sintetica(): void
    {
        $pai = Categoria::factory()->create();
        Categoria::factory()->create(['parent_id' => $pai->id]);

        $pai->load('children');
        $this->assertTrue($pai->isSintetica());
        $this->assertFalse($pai->isAnalitica());
    }

    public function test_categoria_nao_protegida_pode_ser_movida_para_outra(): void
    {
        $pai = Categoria::factory()->create();
        $filho = Categoria::factory()->create();

        $filho->update(['parent_id' => $pai->id]);

        $this->assertEquals($pai->id, $filho->fresh()->parent_id);
    }

    public function test_categoria_protegida_nao_pode_virar_subcategoria(): void
    {
        $user = User::factory()->create();

        $protegida = Categoria::factory()->create(['protegida' => true, 'user_id' => $user->id]);
        $outra = Categoria::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson("/api/categorias/{$protegida->id}/mover", [
            'parent_id' => $outra->id,
            'ordem' => 0,
        ]);

        $response->assertStatus(422);
        $this->assertNull($protegida->fresh()->parent_id);
    }

    public function test_nao_pode_mover_categoria_para_dentro_do_proprio_filho(): void
    {
        $user = User::factory()->create();

        $avo = Categoria::factory()->create(['user_id' => $user->id]);
        $pai = Categoria::factory()->create(['parent_id' => $avo->id, 'user_id' => $user->id]);
        $neto = Categoria::factory()->create(['parent_id' => $pai->id, 'user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson("/api/categorias/{$avo->id}/mover", [
            'parent_id' => $neto->id,
            'ordem' => 0,
        ]);

        $response->assertStatus(422);
    }

    public function test_categoria_sintetica_nao_pode_receber_lancamento(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create();
        $conta->users()->attach($user);
        $sintetica = Categoria::factory()->create();

        Categoria::factory()->create(['parent_id' => $sintetica->id]);

        $response = $this->actingAs($user)->postJson('/api/transacoes', [
            'conta_id' => $conta->id,
            'tipo' => 'despesa',
            'valor' => 100.00,
            'categoria_id' => $sintetica->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('categoria_id');
    }

    public function test_api_retorna_is_sintetica_e_protegida(): void
    {
        $user = User::factory()->create();
        Categoria::factory()->create(['protegida' => true, 'user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson('/api/categorias');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['id', 'nome', 'is_sintetica', 'is_analitica', 'protegida', 'ordem'],
        ]);
    }

    public function test_api_arvore_retorna_estrutura_aninhada(): void
    {
        $user = User::factory()->create();
        $pai = Categoria::factory()->create(['user_id' => $user->id]);
        Categoria::factory()->create(['parent_id' => $pai->id, 'user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson('/api/categorias/arvore');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['id', 'nome', 'is_sintetica', 'children'],
        ]);
    }
}
