# Vanilo Taxes Module Changelog

## 6.x Series

## Unreleased
##### 2026-XX-YY

- Changed the minimum Laravel versions to v12.77 and v13.46, respectively
- Added PHP 8.6 support
- Added the `EmbeddedTaxDeductionCalculator` (`embedded_tax_deduction`) that deducts the tax contained in gross prices
- Deprecated the `DeductiveTaxCalculator` in favor of the `EmbeddedTaxDeductionCalculator` - will be removed in Vanilo 7

## 6.1.0
##### 2026-11-06

- Changed the minimum Laravel versions to v12.69.0 and v13.30, respectively

## 6.0.0
##### 2026-09-25

- Dropped PHP 8.3 support
- Dropped Laravel 10 & 11 support
- Changed the minimum Laravel 12 version to v12.61.1
- Changed the minimum Laravel 13 version to v13.12
- Changed the minimum konekt/address module requirement to v3.9 (adds the `notes` field to addresses)
- Changed the implementation of the `TaxCalculators` to comply with the Extend's Registry interface
- BC: Changed the `TaxCalculator` interface method signatures:
   - The `calculate()` method now requires the `$subject` argument to be an instance of `Adjustable` (instead of `?object`)
   - The `getAdjuster()` method has `?Adjuster` return type instead of `?object`
   - The interface extends the `Registerable` interface
- BC: Changed the `TaxEngineDriver` interface to extend the `Registerable` interface

## 5.x Series

## 5.2.0
##### 2026-04-21

- Added Laravel 13 support
- Changed the minimal Laravel 12 versions from 12.38 to 12.50. Minimums for 10.48, and 11.46.2 have not changed.

## 5.1.0
##### 2025-12-02

- Added the `vanilo/adjustments` dependency to composer.json. In fact, parts of the code were dependent on it anyways
- Added support for the `included` config parameter for the `DefaultTaxCalculator` and the `DeductiveTaxCalculator` classes
- Added the `getDrivers()`, `choices()` and `ids()` static methods to the `TaxEngineManager` class
- Added the `TaxEngineManager::dropResolvedInstances()` method
- Added `Registerable` to all tax engine drivers (using the [konekt/xtend](https://github.com/artkonekt/xtend) interface)
- Added the passing of `vanilo.taxes.engine.use_shipping_address` config flag to the Simple Tax Engine driver's constructor
- Changed the minimum Laravel version requirements to v10.48, v11.46.2 and v12.38 respectively

## 5.0.0
##### 2025-09-03

- Dropped PHP 8.2 Support
- Changed the minimum Laravel 10 version to v10.48
- Added Laravel 12 Support

## 4.x Series

## 4.2.0
##### 2024-12-15

- Changed the minimal Address module requirement to v3.4.1
- Changed `TaxRate::hasConfiguration()` to return false on empty arrays as well

## 4.1.0
##### 2024-07-11

- Bump module version to mainline (no change)

## 4.0.0
##### 2024-04-25

- Dropped PHP 8.0 & PHP 8.1 Support
- Dropped Laravel 9 Support
- Upgraded to Konekt Address v3.3+
- Added PHP 8.3 Support
- Added Laravel 11 Support
- Changed minimum Laravel version to v10.43
- Changed the minimal Enum requirement to v4.2
- BC: Changed the `TaxRate` interface so that it extends the `Configurable` interface
- BC: Added the `findOneByZoneAndCategory` static method to the `TaxRate` interface
- Added the `DefaultTaxCalculator` class - calculates simply by rate
- Added the `DeductiveTaxCalculator` class similar to the default one, but it deducts the amount
- Added the `type` field to the TaxCategory model
- Added the `Taxable` interface
- Added the extendable `TaxEngine` (facade) that can resolve tax rates from taxables, billing/shipping addresses (a place for various country-specific taxation drivers)

## 3.x Series

## 3.8.0
##### 2023-05-24

- Bump module version to mainline (no change)

## 3.7.0
##### 2023-04-04

- Initial release of the module
- Added tax categories, rates and calculators along with calculator registry 
