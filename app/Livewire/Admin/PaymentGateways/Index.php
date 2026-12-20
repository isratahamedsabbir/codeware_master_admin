<?php

namespace App\Livewire\Admin\PaymentGateways;

use App\Models\PaymentGateway;
use App\Support\AdminActivity;
use Livewire\Component;

class Index extends Component
{
    /** @var array<string, array{id: int, name: string, is_enabled: bool, mode: ?string, credentials: array<string, mixed>}> */
    public array $gateways = [];

    public function mount(): void
    {
        $this->gateways = PaymentGateway::orderBy('sort_order')->get()
            ->mapWithKeys(fn (PaymentGateway $gateway) => [
                $gateway->code => [
                    'id' => $gateway->id,
                    'name' => $gateway->name,
                    'is_enabled' => $gateway->is_enabled,
                    'mode' => $gateway->mode,
                    'credentials' => $gateway->credentialsForForm(),
                ],
            ])
            ->all();
    }

    public function save(string $code): void
    {
        if (! isset($this->gateways[$code])) {
            return;
        }

        $gateway = $this->gateways[$code];

        $n = PaymentGateway::where('code', $code)->update([
            'name' => $gateway['name'],
            'is_enabled' => (bool) $gateway['is_enabled'],
            'mode' => $gateway['mode'],
            'credentials' => $gateway['credentials'],
        ]);

        AdminActivity::log('updated', "Payment gateway {$gateway['name']} updated");

        $this->dispatch('notify', message: "{$gateway['name']} saved.");
    }

    public function updated(string $name): void
    {
        if (! preg_match('/^gateways\.([^.]+)\.is_enabled$/', $name, $matches)) {
            return;
        }

        $code = $matches[1];

        if (! isset($this->gateways[$code])) {
            return;
        }

        $gateway = $this->gateways[$code];

        PaymentGateway::where('code', $code)->update([
            'is_enabled' => (bool) $gateway['is_enabled'],
        ]);

        AdminActivity::log('updated', "Payment gateway {$gateway['name']} enable status updated");

        $this->dispatch('notify', message: "{$gateway['name']} ".($gateway['is_enabled'] ? 'enabled' : 'disabled').'.');
    }

    public function render()
    {
        return view('livewire.admin.payment-gateways.index')->layout('layouts.admin', ['title' => 'Payment Gateways']);
    }
}
