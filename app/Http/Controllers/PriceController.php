<?php

namespace App\Http\Controllers;

use InvalidArgumentException;

class PriceController extends Controller
{
    // Tasa de cambio predeterminada de euros a dólares estadounidenses.
    private const float DEFAULT_EUR_TO_USD_RATE = 1.10;

    /**
     * Monedas admitidas para la conversión.
     *
     * @var array<int, string>
     */
    private const array SUPPORTED_CURRENCIES = ['EUR', 'USD'];

    /**
     * Convierte un importe entre euros (EUR) y dólares estadounidenses (USD).
     *
     * @throws InvalidArgumentException
     */
    public function convertCurrency(
        float $amount,
        string $fromCurrency,
        string $toCurrency,
        ?float $exchangeRate = null,
    ): float {
        // Evita convertir importes negativos.
        if ($amount < 0) {
            throw new InvalidArgumentException('Amount cannot be negative.');
        }

        // Normaliza los códigos de moneda a mayúsculas sin espacios.
        $from = strtoupper(trim($fromCurrency));
        $to = strtoupper(trim($toCurrency));

        // Valida que ambas monedas estén soportadas.
        if (! in_array($from, self::SUPPORTED_CURRENCIES, true) || ! in_array($to, self::SUPPORTED_CURRENCIES, true)) {
            throw new InvalidArgumentException("Unsupported currency conversion from {$from} to {$to}.");
        }

        // Si se indica una tasa personalizada, debe ser mayor que cero.
        if ($exchangeRate !== null && $exchangeRate <= 0) {
            throw new InvalidArgumentException('Exchange rate must be greater than zero.');
        }

        // Si la moneda de origen y destino coinciden, solo redondea el importe.
        if ($from === $to) {
            return round($amount, 2);
        }

        // Aplica la tasa de cambio personalizada si fue proporcionada.
        if ($exchangeRate !== null) {
            return round($amount * $exchangeRate, 2);
        }

        // Calcula la conversión usando la tasa predeterminada según la dirección.
        $converted = $from === 'EUR'
            ? $amount * self::DEFAULT_EUR_TO_USD_RATE
            : $amount / self::DEFAULT_EUR_TO_USD_RATE;

        return round($converted, 2);
    }

    /**
     * Calcula el precio final tras aplicar un porcentaje de descuento.
     *
     * @throws InvalidArgumentException
     */
    public function calculateDiscountedPrice(float $price, float $discountPercentage): float
    {
        // El precio base no puede ser negativo.
        if ($price < 0) {
            throw new InvalidArgumentException('Price cannot be negative.');
        }

        // El porcentaje de descuento debe estar entre 0 y 100.
        if ($discountPercentage < 0 || $discountPercentage > 100) {
            throw new InvalidArgumentException('Discount percentage must be between 0 and 100.');
        }

        // Aplica el descuento porcentual y redondea a dos decimales.
        $discountedPrice = $price * (1 - ($discountPercentage / 100));

        return round($discountedPrice, 2);
    }
}
