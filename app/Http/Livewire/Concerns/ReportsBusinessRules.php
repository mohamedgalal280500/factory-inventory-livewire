<?php

namespace App\Http\Livewire\Concerns;

use App\Exceptions\BusinessRuleException;
use Closure;
use Laravel\Jetstream\InteractsWithBanner;

trait ReportsBusinessRules
{
    use InteractsWithBanner;

    /**
     * Run an action and show the reason in the banner if a business rule refuses it.
     */
    protected function attempt(Closure $action): bool
    {
        try {
            $action();

            return true;
        } catch (BusinessRuleException $exception) {
            $this->dangerBanner($exception->getMessage());

            return false;
        }
    }
}
