<?php

namespace Database\Seeders;

use App\Models\Bandeira;
use App\Models\CartaoCredito;
use App\Models\Categoria;
use App\Models\Conta;
use App\Models\Fatura;
use App\Models\Transacao;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([TipoCategoriaSeeder::class, TipoContaSeeder::class, CategoriaSeeder::class, BandeiraSeeder::class]);

        $marcos = User::create([
            'name' => 'Marcos',
            'email' => 'marcosprogramador@hotmail.com',
            'password' => bcrypt('password'),
            'funcao' => 'admin',
        ]);

        $keith = User::create([
            'name' => 'Keith',
            'email' => 'keith@email.com',
            'password' => bcrypt('password'),
            'funcao' => 'membro',
        ]);

        $sara = User::create([
            'name' => 'Sara',
            'email' => 'sara@email.com',
            'password' => bcrypt('password'),
            'funcao' => 'membro',
        ]);

        $this->call(CategoriaProdutoSeeder::class);

        $contaConjunta = Conta::create([
            'nome' => 'Conta Conjunta',
            'saldo_atual' => 25000.00,
        ]);
        $contaConjunta->users()->attach([$marcos->id, $keith->id, $sara->id]);

        $contaMarcos = Conta::create([
            'nome' => 'Conta Marcos',
            'saldo_atual' => 8500.00,
        ]);
        $contaMarcos->users()->attach([$marcos->id]);

        $contaKeith = Conta::create([
            'nome' => 'Conta Keith',
            'saldo_atual' => 4200.00,
        ]);
        $contaKeith->users()->attach([$keith->id]);

        $contaSara = Conta::create([
            'nome' => 'Conta Sara',
            'saldo_atual' => 3200.00,
        ]);
        $contaSara->users()->attach([$sara->id]);

        $c6 = Bandeira::where('nome', 'C6 Bank')->first();
        $nubank = Bandeira::where('nome', 'Nubank')->first();
        $sicoob = Bandeira::where('nome', 'Sicoob')->first();

        $cartaoConjunto = CartaoCredito::create([
            'bandeira_id' => $sicoob->id,
            'nome' => 'Cartão Conjunto Sicoob',
            'limite' => 12000.00,
            'dia_fechamento' => 9,
            'dia_vencimento' => 15,
            'vencimento' => '2028-06-01',
        ]);
        $cartaoConjunto->users()->attach([$marcos->id, $keith->id, $sara->id]);

        $cartaoMarcos = CartaoCredito::create([
            'bandeira_id' => $c6->id,
            'nome' => 'Cartão C6 Marcos',
            'limite' => 8000.00,
            'dia_fechamento' => 5,
            'dia_vencimento' => 12,
            'vencimento' => '2027-09-01',
        ]);
        $cartaoMarcos->users()->attach([$marcos->id]);

        $cartaoKeith = CartaoCredito::create([
            'bandeira_id' => $nubank->id,
            'nome' => 'Cartão Nubank Keith',
            'limite' => 5000.00,
            'dia_fechamento' => 15,
            'dia_vencimento' => 22,
            'vencimento' => '2028-01-01',
        ]);
        $cartaoKeith->users()->attach([$keith->id]);

        $cartaoSara = CartaoCredito::create([
            'bandeira_id' => $nubank->id,
            'nome' => 'Cartão Nubank Sara',
            'limite' => 4000.00,
            'dia_fechamento' => 3,
            'dia_vencimento' => 10,
            'vencimento' => '2029-03-01',
        ]);
        $cartaoSara->users()->attach([$sara->id]);

        $catAluguel = Categoria::where('nome', 'Aluguel')->first();
        $catMercado = Categoria::where('nome', 'Mercado')->first();
        $catLuz = Categoria::where('nome', 'Luz')->first();
        $catInternet = Categoria::where('nome', 'Internet')->first();
        $catAlimentacao = Categoria::where('nome', 'Alimentação')->first();
        $catTransporte = Categoria::where('nome', 'Transporte')->first();
        $catSalario = Categoria::where('nome', 'Salário')->first();
        $catCombustivel = Categoria::where('nome', 'Combustível')->first();
        $catEducacao = Categoria::where('nome', 'Educação')->first();
        $catLazerFamilia = Categoria::where('nome', 'Lazer em Família')->first();
        $catPlanoSaude = Categoria::where('nome', 'Plano de Saúde')->first();
        $catFarmacia = Categoria::where('nome', 'Farmácia')->first();
        $catCondominio = Categoria::where('nome', 'Condomínio')->first();

        $now = now()->startOfMonth();

        $transacoes = [
            // --- Despesas familiares (conta conjunta) ---
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 3500.00, 'data' => (clone $now)->addDays(5),
                'categoria_id' => $catAluguel->id, 'descricao' => 'Aluguel apto',
                'status' => 'pago', 'forma_pagamento' => 'pix',
            ],
            [
                'user_id' => $keith->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 980.00, 'data' => (clone $now)->addDays(3),
                'categoria_id' => $catMercado->id, 'descricao' => 'Mercado mensal',
                'status' => 'pago', 'forma_pagamento' => 'debito',
            ],
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 220.00, 'data' => (clone $now)->addDays(8),
                'categoria_id' => $catLuz->id, 'descricao' => 'Conta de luz',
                'status' => 'pago', 'forma_pagamento' => 'pix',
            ],
            [
                'user_id' => $keith->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 140.00, 'data' => (clone $now)->addDays(10),
                'categoria_id' => $catInternet->id, 'descricao' => 'Internet fibra',
                'status' => 'pago', 'forma_pagamento' => 'pix',
            ],
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 680.00, 'data' => (clone $now)->addDays(6),
                'categoria_id' => $catCondominio->id, 'descricao' => 'Condomínio',
                'status' => 'pago', 'forma_pagamento' => 'pix',
            ],
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaConjunta->id, 'tipo' => 'despesa',
                'valor' => 890.00, 'data' => (clone $now)->addDays(2),
                'categoria_id' => $catPlanoSaude->id, 'descricao' => 'Plano de saúde',
                'status' => 'pago', 'forma_pagamento' => 'debito',
            ],

            // --- Receitas ---
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaMarcos->id, 'tipo' => 'receita',
                'valor' => 15000.00, 'data' => (clone $now)->addDays(1),
                'categoria_id' => $catSalario->id, 'descricao' => 'Salário Marcos',
                'status' => 'pago', 'forma_pagamento' => 'transferencia',
            ],
            [
                'user_id' => $keith->id, 
                'conta_id' => $contaKeith->id, 'tipo' => 'receita',
                'valor' => 6000.00, 'data' => (clone $now)->addDays(1),
                'categoria_id' => $catSalario->id, 'descricao' => 'Salário Keith',
                'status' => 'pago', 'forma_pagamento' => 'transferencia',
            ],
            [
                'user_id' => $sara->id, 
                'conta_id' => $contaSara->id, 'tipo' => 'receita',
                'valor' => 4500.00, 'data' => (clone $now)->addDays(1),
                'categoria_id' => $catSalario->id, 'descricao' => 'Salário Sara',
                'status' => 'pago', 'forma_pagamento' => 'transferencia',
            ],

            // --- Despesas no cartão de crédito (familiar) ---
            [
                'user_id' => $marcos->id, 
                'cartao_id' => $cartaoConjunto->id, 'tipo' => 'despesa',
                'valor' => 450.00, 'data' => (clone $now)->addDays(6),
                'categoria_id' => $catAlimentacao->id, 'descricao' => 'Jantar em família',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],
            [
                'user_id' => $keith->id, 
                'cartao_id' => $cartaoConjunto->id, 'tipo' => 'despesa',
                'valor' => 320.00, 'data' => (clone $now)->addDays(8),
                'categoria_id' => $catMercado->id, 'descricao' => 'Mercado extra',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],

            // --- Despesas no cartão individual (Marcos) ---
            [
                'user_id' => $marcos->id, 
                'cartao_id' => $cartaoMarcos->id, 'tipo' => 'despesa',
                'valor' => 380.00, 'data' => (clone $now)->addDays(12),
                'categoria_id' => $catCombustivel->id, 'descricao' => 'Gasolina',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],
            [
                'user_id' => $marcos->id, 
                'cartao_id' => $cartaoMarcos->id, 'tipo' => 'despesa',
                'valor' => 180.00, 'data' => (clone $now)->addDays(3),
                'categoria_id' => $catAlimentacao->id, 'descricao' => 'Almoço',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],

            // --- Despesas no cartão individual (Keith) ---
            [
                'user_id' => $keith->id, 
                'cartao_id' => $cartaoKeith->id, 'tipo' => 'despesa',
                'valor' => 250.00, 'data' => (clone $now)->addDays(7),
                'categoria_id' => $catCombustivel->id, 'descricao' => 'Gasolina Keith',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],

            // --- Despesas no cartão individual (Sara) ---
            [
                'user_id' => $sara->id, 
                'cartao_id' => $cartaoSara->id, 'tipo' => 'despesa',
                'valor' => 150.00, 'data' => (clone $now)->addDays(4),
                'categoria_id' => $catAlimentacao->id, 'descricao' => 'Lanche Sara',
                'status' => 'pago', 'forma_pagamento' => 'credito',
            ],

            // --- Pagamentos diretos (dinheiro/pix) das contas individuais ---
            [
                'user_id' => $marcos->id, 
                'conta_id' => $contaMarcos->id, 'tipo' => 'despesa',
                'valor' => 200.00, 'data' => (clone $now)->addDays(14),
                'categoria_id' => $catFarmacia->id, 'descricao' => 'Farmácia',
                'status' => 'pago', 'forma_pagamento' => 'dinheiro',
            ],
            [
                'user_id' => $sara->id, 
                'conta_id' => $contaSara->id, 'tipo' => 'despesa',
                'valor' => 350.00, 'data' => (clone $now)->addDays(11),
                'categoria_id' => $catEducacao->id, 'descricao' => 'Curso online',
                'status' => 'pago', 'forma_pagamento' => 'pix',
            ],
        ];

        foreach ($transacoes as $data) {
            Transacao::create($data);
        }

        // Criar faturas para as compras no cartão de crédito
        // Atualizar as faturas que foram criadas automaticamente pelo observer
        $faturas = Fatura::all();
        foreach ($faturas as $fatura) {
            $total = (float) Transacao::where('fatura_id', $fatura->id)
                ->where('tipo', 'despesa')
                ->sum('valor');
            $fatura->update(['valor_total' => $total]);
        }
    }
}
