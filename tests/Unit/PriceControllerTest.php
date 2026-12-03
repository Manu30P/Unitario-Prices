<?php

use App\Http\Controllers\PriceController;

// Pruebas unitarias para la conversión de monedas entre euros y dólares.
describe('currency conversion', function () {
    // Verifica la conversión de EUR a USD con la tasa predeterminada.
    it('converts euros to dollars using the default exchange rate', function (float $euros, float $expectedUsd) {
        $controller = new PriceController;

        $result = $controller->convertCurrency($euros, 'EUR', 'USD');

        expect($result)->toBe($expectedUsd);
    })->with([
        'one hundred euros' => [100.0, 110.0],
        'zero euros' => [0.0, 0.0],
        'decimal euros' => [45.55, 50.11],
    ]);

    // Verifica la conversión inversa de USD a EUR con la tasa predeterminada.
    it('converts dollars to euros using the default exchange rate', function (float $dollars, float $expectedEur) {
        $controller = new PriceController;

        $result = $controller->convertCurrency($dollars, 'USD', 'EUR');

        expect($result)->toBe($expectedEur);
    })->with([
        'one hundred ten dollars' => [110.0, 100.0],
        'fifty five dollars' => [55.0, 50.0],
        'zero dollars' => [0.0, 0.0],
    ]);

    // Comprueba la conversión usando una tasa de cambio personalizada.
    it('converts currency using a custom exchange rate', function () {
        $controller = new PriceController;

        $result = $controller->convertCurrency(100.0, 'EUR', 'USD', 1.08);

        expect($result)->toBe(108.0);
    });

    // Comprueba que códigos con minúsculas o espacios se normalicen y redondeen si la moneda coincide.
    it('normalizes currency codes and returns rounded amount when currencies match', function () {
        $controller = new PriceController;

        $result = $controller->convertCurrency(99.995, ' eur ', 'EUR');

        expect($result)->toBe(100.0);
    });

    // Comprueba que se lance una excepción si el importe es negativo.
    it('throws an exception when converting a negative amount', function () {
        $controller = new PriceController;

        expect(fn () => $controller->convertCurrency(-10.0, 'EUR', 'USD'))
            ->toThrow(InvalidArgumentException::class, 'Amount cannot be negative.');
    });

    // Comprueba que se rechacen monedas no admitidas.
    it('throws an exception when converting unsupported currencies', function (string $from, string $to) {
        $controller = new PriceController;

        expect(fn () => $controller->convertCurrency(50.0, $from, $to))
            ->toThrow(InvalidArgumentException::class);
    })->with([
        'unsupported source currency' => ['GBP', 'USD'],
        'unsupported target currency' => ['EUR', 'JPY'],
    ]);

    // Comprueba que una tasa personalizada menor o igual a cero lance una excepción.
    it('throws an exception when the custom exchange rate is zero or negative', function (float $rate) {
        $controller = new PriceController;

        expect(fn () => $controller->convertCurrency(50.0, 'EUR', 'USD', $rate))
            ->toThrow(InvalidArgumentException::class, 'Exchange rate must be greater than zero.');
    })->with([
        'zero rate' => [0.0],
        'negative rate' => [-1.05],
    ]);
});

// Pruebas unitarias para el cálculo de descuentos sobre precios.
describe('discount calculation', function () {
    // Verifica el cálculo del precio final con distintos porcentajes válidos.
    it('calculates the discounted price for a valid percentage', function (float $price, float $discount, float $expected) {
        $controller = new PriceController;

        $result = $controller->calculateDiscountedPrice($price, $discount);

        expect($result)->toBe($expected);
    })->with([
        'twenty percent discount' => [100.0, 20.0, 80.0],
        'fifteen percent on decimal price' => [49.99, 15.0, 42.49],
        'fractional discount percentage' => [250.0, 12.5, 218.75],
    ]);

    // Verifica que un descuento del 0 % devuelva el precio original.
    it('returns the original price when the discount is zero percent', function () {
        $controller = new PriceController;

        $result = $controller->calculateDiscountedPrice(99.95, 0.0);

        expect($result)->toBe(99.95);
    });

    // Verifica que un descuento del 100 % devuelva 0.
    it('returns zero when the discount is one hundred percent', function () {
        $controller = new PriceController;

        $result = $controller->calculateDiscountedPrice(150.0, 100.0);

        expect($result)->toBe(0.0);
    });

    // Comprueba que un precio negativo lance una excepción.
    it('throws an exception when the price is negative', function () {
        $controller = new PriceController;

        expect(fn () => $controller->calculateDiscountedPrice(-10.0, 10.0))
            ->toThrow(InvalidArgumentException::class, 'Price cannot be negative.');
    });

    // Comprueba que porcentajes de descuento fuera del rango 0-100 lancen una excepción.
    it('throws an exception when the discount percentage is out of range', function (float $discount) {
        $controller = new PriceController;

        expect(fn () => $controller->calculateDiscountedPrice(100.0, $discount))
            ->toThrow(InvalidArgumentException::class, 'Discount percentage must be between 0 and 100.');
    })->with([
        'negative percentage' => [-5.0],
        'greater than one hundred' => [101.0],
    ]);
});
