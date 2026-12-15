<?php

namespace Tests\Feature\Weather;

use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;

class FakeWeatherProviderContractTest extends WeatherProviderContract
{
    protected function provider(): WeatherProvider
    {
        return $this->app->make(FakeWeatherProvider::class);
    }
}
