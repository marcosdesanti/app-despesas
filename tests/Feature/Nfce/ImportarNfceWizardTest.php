<?php

namespace Tests\Feature\Nfce;

use App\Filament\Pages\ImportarNfce;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImportarNfceWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_wizard_monta_e_renderiza_sem_erro(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ImportarNfce::class)
            ->assertOk();
    }

    public function test_cancelar_redireciona_para_a_pagina_do_wizard(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ImportarNfce::class)
            ->call('resetar')
            ->assertRedirect(ImportarNfce::getUrl());
    }
}