<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /**
     * The attributes that are mass assignable.
     * 
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'whatsapp_number',
        'address',
        'borrowed_gallons',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var list<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_gallons' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Menyeragamkan format nomor WhatsApp (awalan 08 -> 628) untuk mencegah duplikasi pelanggan.
     */
    public static function normalizeWhatsapp(string $number): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($number)) ?? '';

        if (str_starts_with($digits, '08')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Mengembalikan variasi format WhatsApp (628... dan 08...) untuk pencocokan data lama & baru.
     *
     * @return list<string>
     */
    public static function whatsappVariants(string $number): array
    {
        $normalized = self::normalizeWhatsapp($number);
        $variants = [$normalized];

        if (str_starts_with($normalized, '628')) {
            $variants[] = '0' . substr($normalized, 2);
        }

        return array_values(array_unique(array_filter($variants)));
    }
}
