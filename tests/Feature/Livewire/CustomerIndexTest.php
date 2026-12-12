<?php

namespace Tests\Feature\Livewire;

use App\Http\Livewire\Customers\CustomerIndex;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_a_customer_can_be_added(): void
    {
        Livewire::test(CustomerIndex::class)
            ->call('create')
            ->assertSet('showingForm', true)
            ->set('name', 'Acme Storage')
            ->set('email', 'buying@acme.test')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showingForm', false)
            ->assertSee('Acme Storage');

        $this->assertDatabaseHas('customers', ['name' => 'Acme Storage', 'email' => 'buying@acme.test', 'phone' => null]);
    }

    public function test_a_customer_can_be_edited_without_changing_the_name(): void
    {
        $customer = Customer::factory()->create(['name' => 'Acme Storage']);

        Livewire::test(CustomerIndex::class)
            ->call('edit', $customer->id)
            ->assertSet('name', 'Acme Storage')
            ->set('phone', '555 0100')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('555 0100', $customer->refresh()->phone);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_customer_names_are_unique(): void
    {
        Customer::factory()->create(['name' => 'Acme Storage']);

        Livewire::test(CustomerIndex::class)
            ->call('create')
            ->set('name', 'Acme Storage')
            ->set('email', 'not-an-email')
            ->call('save')
            ->assertHasErrors(['name' => 'unique', 'email' => 'email']);
    }

    public function test_customers_can_be_searched(): void
    {
        Customer::factory()->create(['name' => 'Acme Storage']);
        Customer::factory()->create(['name' => 'Nordic Retail', 'email' => 'info@nordic.test']);

        Livewire::test(CustomerIndex::class)
            ->set('search', 'nordic.test')
            ->assertSee('Nordic Retail')
            ->assertDontSee('Acme Storage');
    }
}
