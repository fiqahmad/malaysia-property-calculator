<?php

namespace FiqAhmad\MalaysiaPropertyCalculator;

use Illuminate\Support\ServiceProvider;

class MalaysiaPropertyCalculatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/malaysia-property-calculator.php',
            'malaysia-property-calculator'
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/malaysia-property-calculator.php' => config_path('malaysia-property-calculator.php'),
            ], 'malaysia-property-calculator-config');
        }
    }
}
