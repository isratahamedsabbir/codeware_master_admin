<?php

namespace App\Livewire\Admin\ProductDealers;

use App\Concerns\StaysOnForm;
use App\Models\ProductDealer;
use App\Support\AdminActivity;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Form extends Component
{
    use StaysOnForm;

    public ?int $dealerId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    public string $logo = '';

    #[Validate('nullable|string|max:30')]
    public string $mobile = '';

    #[Validate('nullable|email|max:255')]
    public string $email = '';

    #[Validate('nullable|string')]
    public string $address = '';

    public function mount(?int $id = null): void
    {
        if ($id) {
            $dealer = ProductDealer::findOrFail($id);
            $this->dealerId = $id;
            $this->name = $dealer->name;
            $this->logo = $dealer->logo ?? '';
            $this->mobile = $dealer->mobile ?? '';
            $this->email = $dealer->email ?? '';
            $this->address = $dealer->address ?? '';
        }
    }

    public function save(): void
    {
        $rules = $this->getRules();
        $rules['name'] = $this->dealerId
            ? 'required|string|max:255|unique:product_dealers,name,'.$this->dealerId
            : 'required|string|max:255|unique:product_dealers,name';

        $this->validate($rules);

        $data = [
            'name' => $this->name,
            'logo' => $this->logo ?: null,
            'mobile' => $this->mobile ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
        ];

        $creating = $this->dealerId === null;

        if ($this->dealerId) {
            // Status is toggled from the index list (see Index::toggleStatus()),
            // not this form — omit it here so saving never resets an already
            // deactivated dealer back to active.
            $dealer = ProductDealer::findOrFail($this->dealerId);
            $dealer->update($data);
            $this->dispatch('notify', message: 'Dealer updated successfully');
        } else {
            $data['status'] = 'active';
            $dealer = ProductDealer::create($data);
            $this->dealerId = $dealer->id;
            $this->dispatch('notify', message: 'Dealer created successfully');
        }

        AdminActivity::log(
            $creating ? 'created' : 'updated',
            "Product Dealer: {$this->name}",
        );

        $this->stayOnForm($creating, 'admin.product-dealers.edit', $this->dealerId);
    }

    public function render()
    {
        return view('livewire.admin.product-dealers.form')
            ->layout('layouts.admin', ['title' => $this->dealerId ? 'Edit Dealer' : 'New Dealer']);
    }
}
