<?php

namespace Tests\Feature\Weather;

use App\Weather\Condition;
use App\Weather\OpenMeteoProvider;
use App\Weather\PressureTrend;
use App\Weather\WeatherUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpenMeteoProviderTest extends TestCase
{
    public function test_search_maps_results_to_locations(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/search-london'))]);

        $locations = $this->provider()->search('London');

        $this->assertCount(5, $locations);
        $this->assertSame('London, England, United Kingdom', $locations[0]->label());
        $this->assertSame(51.50853, $locations[0]->latitude);
        $this->assertSame(-0.12574, $locations[0]->longitude);
    }

    public function test_search_sends_the_query_to_the_configured_url(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/search-london'))]);

        $this->provider()->search('London');

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), config('weather.open_meteo.search_url'))
            && $request['name'] === 'London'
            && $request['count'] === 5);
    }

    public function test_search_returns_an_empty_list_when_nothing_matches(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/search-no-results'))]);

        $this->assertSame([], $this->provider()->search('Xyzzyqwv'));
    }

    public function test_forecast_maps_current_weather_in_the_locations_timezone(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london'))]);

        $current = $this->provider()->forecast(51.50853, -0.12574)->current;

        $this->assertSame('2026-12-15 18:15', $current->observedAt->format('Y-m-d H:i'));
        $this->assertSame('Europe/London', $current->observedAt->tzName);
        $this->assertSame(Condition::Drizzle, $current->condition);
        $this->assertSame('Drizzle', $current->description);
        $this->assertFalse($current->isDay);
        $this->assertSame(12.7, $current->temperature);
        $this->assertSame(10.5, $current->feelsLike);
        $this->assertSame(91, $current->humidity);
        $this->assertSame(11.3, $current->dewPoint);
        $this->assertSame(1017.0, $current->pressure);
        $this->assertSame(PressureTrend::Steady, $current->pressureTrend);
        $this->assertSame(18.0, $current->windSpeed);
        $this->assertSame(220, $current->windDirection);
        $this->assertSame(38.9, $current->windGusts);
    }

    public function test_forecast_maps_twelve_hours(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london'))]);

        $hours = $this->provider()->forecast(51.50853, -0.12574)->hours;

        $this->assertCount(12, $hours);
        $this->assertSame('2026-12-15 19:00', $hours[1]->time->format('Y-m-d H:i'));
        $this->assertSame(Condition::Drizzle, $hours[1]->condition);
        $this->assertFalse($hours[1]->isDay);
        $this->assertSame(12.6, $hours[1]->temperature);
        $this->assertSame(24, $hours[1]->chanceOfRain);
    }

    public function test_forecast_maps_ten_days(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london'))]);

        $days = $this->provider()->forecast(51.50853, -0.12574)->days;

        $this->assertCount(10, $days);
        $this->assertSame('2026-12-16', $days[1]->date->toDateString());
        $this->assertSame(Condition::Rain, $days[1]->condition);
        $this->assertSame(12.7, $days[1]->high);
        $this->assertSame(6.3, $days[1]->low);
        $this->assertSame(92, $days[1]->chanceOfRain);
        $this->assertSame('08:00', $days[1]->sunrise->format('H:i'));
        $this->assertSame('15:51', $days[1]->sunset->format('H:i'));
    }

    public function test_fetches_enough_hours_for_the_pressure_trend_but_shows_the_configured_number(): void
    {
        config(['weather.forecast_hours' => 2]);
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london'))]);

        $forecast = $this->provider()->forecast(51.5, -0.12);

        $this->assertCount(2, $forecast->hours);
        $this->assertSame(PressureTrend::Steady, $forecast->current->pressureTrend);
        Http::assertSent(fn (Request $request) => $request['forecast_hours'] === 4);
    }

    public function test_pressure_trend_compares_now_with_three_hours_ahead(): void
    {
        $forecast = $this->fixture('open-meteo/forecast-london');
        $forecast['hourly']['surface_pressure'][3] = $forecast['current']['surface_pressure'] - 2;
        Http::fake(['api.open-meteo.com/*' => Http::response($forecast)]);

        $this->assertSame(PressureTrend::Falling, $this->provider()->forecast(51.5, -0.12)->current->pressureTrend);
    }

    #[DataProvider('weatherCodes')]
    public function test_weather_codes_map_to_conditions_and_descriptions(int $code, Condition $condition, string $description): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastWithCode($code))]);

        $current = $this->provider()->forecast(51.5, -0.12)->current;

        $this->assertSame($condition, $current->condition);
        $this->assertSame($description, $current->description);
    }

    public static function weatherCodes(): array
    {
        return [
            [0, Condition::Clear, 'Clear'],
            [1, Condition::Clear, 'Mainly clear'],
            [2, Condition::PartlyCloudy, 'Partly cloudy'],
            [3, Condition::Cloudy, 'Overcast'],
            [45, Condition::Fog, 'Fog'],
            [48, Condition::Fog, 'Fog'],
            [51, Condition::Drizzle, 'Light drizzle'],
            [53, Condition::Drizzle, 'Drizzle'],
            [55, Condition::Drizzle, 'Heavy drizzle'],
            [56, Condition::Drizzle, 'Freezing drizzle'],
            [57, Condition::Drizzle, 'Freezing drizzle'],
            [61, Condition::Rain, 'Light rain'],
            [63, Condition::Rain, 'Rain'],
            [65, Condition::Rain, 'Heavy rain'],
            [66, Condition::Rain, 'Freezing rain'],
            [67, Condition::Rain, 'Freezing rain'],
            [71, Condition::Snow, 'Light snow'],
            [73, Condition::Snow, 'Snow'],
            [75, Condition::Snow, 'Heavy snow'],
            [77, Condition::Snow, 'Snow grains'],
            [80, Condition::Rain, 'Light showers'],
            [81, Condition::Rain, 'Showers'],
            [82, Condition::Rain, 'Heavy showers'],
            [85, Condition::Snow, 'Light snow showers'],
            [86, Condition::Snow, 'Heavy snow showers'],
            [95, Condition::Thunderstorm, 'Thunderstorm'],
            [96, Condition::Thunderstorm, 'Thunderstorm with hail'],
            [99, Condition::Thunderstorm, 'Thunderstorm with hail'],
        ];
    }

    public function test_unknown_weather_code_is_shown_as_unknown_and_logged(): void
    {
        Log::spy();
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecastWithCode(42))]);

        $current = $this->provider()->forecast(51.5, -0.12)->current;

        $this->assertSame(Condition::Unknown, $current->condition);
        $this->assertSame('Unknown conditions', $current->description);
        Log::shouldHaveReceived('warning')->once()->with('Unknown Open-Meteo weather code', ['code' => 42]);
    }

    #[DataProvider('httpErrors')]
    public function test_http_errors_throw_weather_unavailable(int $status): void
    {
        Http::fake(['*' => Http::response(['error' => true, 'reason' => 'Something went wrong'], $status)]);

        $this->assertThrows(fn () => $this->provider()->search('London'), WeatherUnavailable::class);
        $this->assertThrows(fn () => $this->provider()->forecast(51.5, -0.12), WeatherUnavailable::class);
    }

    public static function httpErrors(): array
    {
        return [
            'bad request' => [400],
            'rate limited' => [429],
            'server error' => [500],
            'service unavailable' => [503],
        ];
    }

    public function test_empty_response_throws_weather_unavailable(): void
    {
        Http::fake(['*' => Http::response('')]);

        $this->assertThrows(fn () => $this->provider()->search('London'), WeatherUnavailable::class);
        $this->assertThrows(fn () => $this->provider()->forecast(51.5, -0.12), WeatherUnavailable::class);
    }

    public function test_connection_failure_throws_weather_unavailable(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertThrows(fn () => $this->provider()->search('London'), WeatherUnavailable::class);
        $this->assertThrows(fn () => $this->provider()->forecast(51.5, -0.12), WeatherUnavailable::class);
    }

    #[DataProvider('brokenForecasts')]
    public function test_a_forecast_in_an_unexpected_shape_throws_weather_unavailable(callable $break): void
    {
        $forecast = $this->fixture('open-meteo/forecast-london');
        $break($forecast);
        Http::fake(['api.open-meteo.com/*' => Http::response($forecast)]);

        $this->assertThrows(fn () => $this->provider()->forecast(51.5, -0.12), WeatherUnavailable::class);
    }

    public static function brokenForecasts(): array
    {
        return [
            'current conditions missing' => [function (array &$forecast) {
                unset($forecast['current']);
            }],
            'temperature is null' => [function (array &$forecast) {
                $forecast['current']['temperature_2m'] = null;
            }],
            'fewer hours than asked for' => [function (array &$forecast) {
                $forecast['hourly']['time'] = array_slice($forecast['hourly']['time'], 0, 2);
            }],
            'a day with an unreadable date' => [function (array &$forecast) {
                $forecast['daily']['time'][0] = 'not a date';
            }],
        ];
    }

    public function test_a_search_result_in_an_unexpected_shape_throws_weather_unavailable(): void
    {
        $search = $this->fixture('open-meteo/search-london');
        unset($search['results'][0]['latitude']);
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response($search)]);

        $this->assertThrows(fn () => $this->provider()->search('London'), WeatherUnavailable::class);
    }

    private function provider(): OpenMeteoProvider
    {
        return $this->app->make(OpenMeteoProvider::class);
    }

    private function forecastWithCode(int $code): array
    {
        $forecast = $this->fixture('open-meteo/forecast-london');
        $forecast['current']['weather_code'] = $code;

        return $forecast;
    }
}
