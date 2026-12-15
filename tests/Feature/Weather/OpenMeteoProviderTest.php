<?php

namespace Tests\Feature\Weather;

use App\Weather\Condition;
use App\Weather\OpenMeteoProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpenMeteoProviderTest extends TestCase
{
    public function test_search_maps_results_to_locations(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('search-london'))]);

        $locations = $this->provider()->search('London');

        $this->assertCount(5, $locations);
        $this->assertSame('London, England, United Kingdom', $locations[0]->label());
        $this->assertSame(51.50853, $locations[0]->latitude);
        $this->assertSame(-0.12574, $locations[0]->longitude);
    }

    public function test_search_sends_the_query_to_the_configured_url(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('search-london'))]);

        $this->provider()->search('London');

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), config('weather.open_meteo.search_url'))
            && $request['name'] === 'London'
            && $request['count'] === 5);
    }

    public function test_search_returns_an_empty_list_when_nothing_matches(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('search-no-results'))]);

        $this->assertSame([], $this->provider()->search('Xyzzyqwv'));
    }

    public function test_forecast_maps_current_weather_in_the_locations_timezone(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('forecast-london'))]);

        $current = $this->provider()->forecast(51.50853, -0.12574)->current;

        $this->assertSame('2026-12-15 13:15', $current->observedAt->format('Y-m-d H:i'));
        $this->assertSame('Europe/London', $current->observedAt->tzName);
        $this->assertSame(Condition::Cloudy, $current->condition);
        $this->assertSame(13.6, $current->temperature);
        $this->assertSame(11.4, $current->feelsLike);
        $this->assertSame(83, $current->humidity);
        $this->assertSame(17.3, $current->windSpeed);
    }

    public function test_forecast_maps_seven_days(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('forecast-london'))]);

        $days = $this->provider()->forecast(51.50853, -0.12574)->days;

        $this->assertCount(7, $days);
        $this->assertSame('2026-12-16', $days[1]->date->toDateString());
        $this->assertSame(Condition::Rain, $days[1]->condition);
        $this->assertSame(12.5, $days[1]->high);
        $this->assertSame(6.4, $days[1]->low);
        $this->assertSame(82, $days[1]->chanceOfRain);
    }

    #[DataProvider('weatherCodes')]
    public function test_weather_codes_map_to_conditions(int $code, Condition $expected): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastWithCode($code))]);

        $this->assertSame($expected, $this->provider()->forecast(51.5, -0.12)->current->condition);
    }

    public static function weatherCodes(): array
    {
        return [
            [0, Condition::Clear],
            [1, Condition::PartlyCloudy], [2, Condition::PartlyCloudy],
            [3, Condition::Cloudy],
            [45, Condition::Fog], [48, Condition::Fog],
            [51, Condition::Drizzle], [53, Condition::Drizzle], [55, Condition::Drizzle], [56, Condition::Drizzle], [57, Condition::Drizzle],
            [61, Condition::Rain], [63, Condition::Rain], [65, Condition::Rain], [66, Condition::Rain], [67, Condition::Rain],
            [80, Condition::Rain], [81, Condition::Rain], [82, Condition::Rain],
            [71, Condition::Snow], [73, Condition::Snow], [75, Condition::Snow], [77, Condition::Snow], [85, Condition::Snow], [86, Condition::Snow],
            [95, Condition::Thunderstorm], [96, Condition::Thunderstorm], [99, Condition::Thunderstorm],
        ];
    }

    public function test_unknown_weather_code_throws_weather_unavailable(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastWithCode(42))]);

        $this->expectException(WeatherUnavailable::class);

        $this->provider()->forecast(51.5, -0.12);
    }

    public function test_server_error_throws_weather_unavailable(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(status: 500)]);

        $this->expectException(WeatherUnavailable::class);

        $this->provider()->forecast(51.5, -0.12);
    }

    public function test_empty_response_throws_weather_unavailable(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('')]);

        $this->expectException(WeatherUnavailable::class);

        $this->provider()->forecast(51.5, -0.12);
    }

    public function test_connection_failure_throws_weather_unavailable(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::failedConnection()]);

        $this->expectException(WeatherUnavailable::class);

        $this->provider()->search('London');
    }

    private function provider(): OpenMeteoProvider
    {
        return $this->app->make(OpenMeteoProvider::class);
    }

    private function forecastWithCode(int $code): array
    {
        $forecast = $this->fixture('forecast-london');
        $forecast['current']['weather_code'] = $code;

        return $forecast;
    }

    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/open-meteo/{$name}.json")), true);
    }
}
