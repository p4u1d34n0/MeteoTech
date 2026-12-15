<?php

namespace Tests\Feature\Weather;

use App\Weather\OpenMeteoProvider;
use App\Weather\WeatherProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class OpenMeteoProviderContractTest extends WeatherProviderContract
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'geocoding-api.open-meteo.com/*' => fn (Request $request) => Http::response($this->fixture(
                $request['name'] === 'London' ? 'open-meteo/search-london' : 'open-meteo/search-no-results',
            )),
            'api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london')),
        ]);
    }

    protected function provider(): WeatherProvider
    {
        return $this->app->make(OpenMeteoProvider::class);
    }
}
