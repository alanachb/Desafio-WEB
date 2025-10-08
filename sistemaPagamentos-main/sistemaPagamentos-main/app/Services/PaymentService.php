<?php
namespace App\Services;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    protected $paymentRepository;

    public function __construct(PaymentRepositoryInterface $paymentRepository)
    {
        $this->paymentRepository = $paymentRepository;
    }

    /**
     * Processa a transação completa, incluindo a lógica de detecção de fraude.
     */
    public function processTransaction(array $data): array
    {
        // 1 Verificação de fraude
        $fraudResponse = Http::post('https://api.fraude.falsa/check', [
            'amount' => $data['amount'],
            'card' => $data['card_number'],
            'card_holder' => $data['card_holder'],
        ]);

        // Se a API retorna true, a transação é fraudulenta
        if ($fraudResponse->ok() && $fraudResponse->json('fraudulent') === true) {
            return [
                'message' => 'Transação recusada por suspeita de fraude.',
                'status' => 'recusado',
                'payment_id' => null,
            ];
        }

        // 2 Processa a transação de pagamento normal
        $apiResponse = Http::post('https://api.pagamentos.falsa/process', [
            'amount' => $data['amount'],
            'card' => $data['card_number'],
        ]);

        $status = $apiResponse->successful() ? 'aprovado' : 'recusado';

        // 3 Só salva se não for fraudulenta e o pagamento for aprovado
        if ($status === 'aprovado') {
            $paymentData = [
                'amount' => $data['amount'],
                'card_number' => Str::substr($data['card_number'], -4),
                'status' => $status,
            ];

            $payment = $this->paymentRepository->create($paymentData);

            return [
                'message' => 'Transação processada com sucesso.',
                'status' => $status,
                'payment_id' => $payment->id,
            ];
        }

        // Caso recusado pelo gateway
        return [
            'message' => 'Transação recusada pelo provedor de pagamento.',
            'status' => $status,
            'payment_id' => null,
        ];
    }
}
