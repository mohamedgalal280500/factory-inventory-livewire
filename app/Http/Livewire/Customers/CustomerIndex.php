<?php

namespace App\Http\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerIndex extends Component
{
    use InteractsWithBanner;
    use WithPagination;

    private const FIELDS = ['name', 'email', 'phone', 'address'];

    public string $search = '';

    public bool $showingForm = false;

    public ?Customer $editing = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    /**
     * @var array<string, array{except: string}>
     */
    protected $queryString = ['search' => ['except' => '']];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->openForm(null);
    }

    public function edit(Customer $customer): void
    {
        $this->openForm($customer);
    }

    public function save(): void
    {
        $attributes = array_map(
            fn (string $value): ?string => trim($value) ?: null,
            $this->validate(),
        );

        $this->editing === null
            ? Customer::query()->create($attributes)
            : $this->editing->update($attributes);

        $this->showingForm = false;
        $this->banner('Customer saved.');
    }

    public function render(): View
    {
        $customers = Customer::query()
            ->withCount('orders')
            ->when(trim($this->search), function (Builder $query, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.customers.customer-index', ['customers' => $customers])
            ->layoutData(['header' => 'Customers']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('customers')->ignore($this->editing)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function openForm(?Customer $customer): void
    {
        $this->resetErrorBag();
        $this->editing = $customer;

        foreach (self::FIELDS as $field) {
            $this->{$field} = (string) $customer?->{$field};
        }

        $this->showingForm = true;
    }
}
