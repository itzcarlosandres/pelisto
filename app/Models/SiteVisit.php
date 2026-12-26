<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'visited_date',
        'country_code',
        'device_type',
        'source',
        'path',
        'visitor_hash',
        'created_at',
    ];

    protected $casts = [
        'visited_date' => 'date',
        'created_at' => 'datetime',
    ];

    public static function countryName(?string $code): string
    {
        if (! $code) {
            return 'Desconocido';
        }

        return match (strtoupper($code)) {
            'CO' => 'Colombia',
            'MX' => 'México',
            'ES' => 'España',
            'AR' => 'Argentina',
            'CL' => 'Chile',
            'PE' => 'Perú',
            'VE' => 'Venezuela',
            'EC' => 'Ecuador',
            'US' => 'Estados Unidos',
            'UY' => 'Uruguay',
            'PY' => 'Paraguay',
            'BO' => 'Bolivia',
            'CR' => 'Costa Rica',
            'PA' => 'Panamá',
            'DO' => 'Rep. Dominicana',
            'GT' => 'Guatemala',
            'HN' => 'Honduras',
            'SV' => 'El Salvador',
            'NI' => 'Nicaragua',
            'CU' => 'Cuba',
            'BR' => 'Brasil',
            'CA' => 'Canadá',
            'FR' => 'Francia',
            'DE' => 'Alemania',
            'IT' => 'Italia',
            'GB' => 'Reino Unido',
            'PT' => 'Portugal',
            default => strtoupper($code),
        };
    }

    public static function deviceLabel(string $type): string
    {
        return match ($type) {
            'mobile' => 'Móvil',
            'tablet' => 'Tableta',
            default => 'Ordenador',
        };
    }
}
