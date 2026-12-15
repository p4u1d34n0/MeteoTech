<?php

namespace App\Weather;

enum Condition: string
{
    case Clear = 'clear';
    case PartlyCloudy = 'partly-cloudy';
    case Cloudy = 'cloudy';
    case Fog = 'fog';
    case Drizzle = 'drizzle';
    case Rain = 'rain';
    case Snow = 'snow';
    case Thunderstorm = 'thunderstorm';

    public function label(): string
    {
        return match ($this) {
            self::Clear => 'Clear',
            self::PartlyCloudy => 'Partly cloudy',
            self::Cloudy => 'Cloudy',
            self::Fog => 'Fog',
            self::Drizzle => 'Drizzle',
            self::Rain => 'Rain',
            self::Snow => 'Snow',
            self::Thunderstorm => 'Thunderstorm',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Clear => '☀️',
            self::PartlyCloudy => '⛅',
            self::Cloudy => '☁️',
            self::Fog => '🌫️',
            self::Drizzle => '🌦️',
            self::Rain => '🌧️',
            self::Snow => '❄️',
            self::Thunderstorm => '⛈️',
        };
    }
}
