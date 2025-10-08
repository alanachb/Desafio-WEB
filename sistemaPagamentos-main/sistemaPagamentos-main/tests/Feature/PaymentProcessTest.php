<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FraudDetectionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function fraudulent_transaction_is_refused_and_not_saved()
    {
        // 1️⃣ Simula respostas das APIs externas
        Http::fake([
            'https://api.fraude.falsa/*' => Http::response(['fraudulent' => true], 200),
            'https://api.pagamentos.falsa/*' => Http::response(['success' => true], 200),
        ]);

        // 2️ Faz a requisição para o controller
        $response = $this->postJson('/api/payments/process', [
            'amount' => 100.00,
            'card_number' => '4111111111111111',
            'card_holder' => 'João Silva',
        ]);

        // 3️ Verifica se foi recusada e não salva
        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'recusado',
                     'message' => 'Transação recusada por suspeita de fraude.',
                     'payment_id' => null,
                 ]);

        $this->assertDatabaseCount('payments', 0);
    }
}