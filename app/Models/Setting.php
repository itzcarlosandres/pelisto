<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Ajustes de la aplicación. Los valores sensibles se cifran en reposo.
 */
class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    /**
     * Valores que se guardan cifrados.
     *
     * @var list<string>
     */
    protected array $encrypted = [
        'tmdb_api_key',
        'scraper_proxy_list',
        'deepseek_api_key',
    ];

    public function setValueAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['value'] = null;

            return;
        }

        if (in_array($this->key, $this->encrypted, true)) {
            $this->attributes['value'] = Crypt::encryptString($value);

            return;
        }

        $this->attributes['value'] = $value;
    }

    public function getValueAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (in_array($this->key, $this->encrypted, true)) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return $value;
    }
}
