<?php

declare(strict_types=1);

use App\Modules\Pagos\Enums\PermisoPago;
use App\Modules\Pagos\Filament\Resources\Pagos\Pages\CreatePago;
use App\Modules\Pagos\Filament\Resources\Pagos\PagoResource;
use App\Modules\Pagos\Models\Concepto;
use App\Shared\Auth\Models\User;
use Livewire\Component;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoPago::Ver->value, PermisoPago::Registrar->value]));
});

it('forgets the error of a field as soon as it gets a new value and keeps the errors of the others', function (): void {
    $concepto = Concepto::factory()->create();

    Livewire::test(CreatePago::class)
        ->fillForm(['concepto_id' => null, 'numero_operacion' => ''])
        ->call('create')
        ->assertHasFormErrors(['concepto_id' => 'required', 'numero_operacion' => 'required'])
        ->set('data.concepto_id', $concepto->id)
        ->assertHasNoFormErrors(['concepto_id'])
        ->assertHasFormErrors(['numero_operacion']);
});

it('shows the error again when the form is sent with the field still wrong', function (): void {
    Livewire::test(CreatePago::class)
        ->fillForm(['numero_operacion' => ''])
        ->call('create')
        ->set('data.numero_operacion', str_repeat('9', 41))
        ->assertHasNoFormErrors(['numero_operacion'])
        ->call('create')
        ->assertHasFormErrors(['numero_operacion' => 'max']);
});

it('loads the script that hides a corrected field error in the browser on the panel pages', function (): void {
    $this->get(PagoResource::getUrl('create'))->assertOk()->assertSee('data-borrar-error-al-corregir', escape: false);
});

it('keeps the message a component adds when it checks the field on that same change', function (): void {
    Livewire::test(new class extends Component
    {
        public string $codigo = '';

        public function guardar(): void
        {
            $this->addError('codigo', 'Escribe el código.');
        }

        public function updatedCodigo(): void
        {
            if (strlen($this->codigo) < 3) {
                $this->addError('codigo', 'El código tiene al menos 3 caracteres.');
            }
        }

        public function render(): string
        {
            return '<div></div>';
        }
    })
        ->call('guardar')
        ->set('codigo', 'ab')
        ->assertHasErrors(['codigo' => 'El código tiene al menos 3 caracteres.'])
        ->assertHasNoErrors(['codigo' => 'Escribe el código.'])
        ->set('codigo', 'abcd')
        ->assertHasNoErrors(['codigo']);
});
