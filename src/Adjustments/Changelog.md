# Vanilo Adjustments Module Changelog

## 6.x Series

## Unreleased
##### 2026-XX-YY

- Changed the minimum Laravel versions to v12.77 and v13.46, respectively
- Added PHP 8.6 support
- Added the `EmbeddedTaxDeduction` adjuster with the aim of applying tax deductions to gross priced items
- Added the support for net-based thresholds to the `SimpleShippingFee` adjuster
- Added the `ItemTaxes` helper class that sums the taxes that are added on top of the prices of the items of an adjustable
- Deprecated the `SimpleTaxDeduction` adjuster due to its possibly incorrect calculations, and potential for confusion 

## 6.1.0
##### 2026-11-06

- Changed the minimum Laravel versions to v12.69.0 and v13.30, respectively

## 6.0.0
##### 2026-09-25

- Dropped PHP 8.3 support
- Dropped Laravel 10 & 11 support
- Changed the minimum Laravel 12 version to v12.61.1
- Changed the minimum Laravel 13 version to v13.12
- BC: Added the `total()` method to the `Adjustable` interface
- Fixed the possible error in a race condition scenario when invalidating an adjustment collection
- Fixed the stale data issue when removing adjustments by type from a relation-based adjustment collection
- Changed the Tax adjusters to take the adjusted amount as base for the tax calculation (taking discounts and other adjustments into account)
- Added rounding to all tax and the percentage discount adjusters (based on Support\Rounding)
- Added vanilo/support dependency

## 5.x Series

## 5.2.0
##### 2026-04-21

- Added Laravel 13 support
- Changed the minimal Laravel 12 versions from 12.38 to 12.50. Minimums for 10.48, and 11.46.2 have not changed.

## 5.1.0
##### 2025-12-02

- Added the polymorphic `source` relation/fields to the `Adjustment` model
- Added the `getSource` and `setSource` methods to the `Adjustment` model
- Changed the `setAdjustable` method to return the itself (was `void` before)
- Changed the minimum Laravel version requirements to v10.48, v11.46.2 and v12.38 respectively
- Changed (fixed, in fact) the `SimpleTax`/`SimpleTaxDeduction` adjusters to properly calculate the tax amount when it is included in the price

## 5.0.0
##### 2025-09-03

- Dropped PHP 8.2 Support
- Changed the minimum Laravel 10 version to v10.48
- Added Laravel 12 Support

## 4.x Series

## 4.2.0
##### 2024-12-14

- Added the `PercentDiscount` adjuster class

## 4.1.0
##### 2024-07-11

- Bump module version to mainline (no change)

## 4.0.0
##### 2024-04-25

- Dropped PHP 8.0 & PHP 8.1 Support
- Dropped Laravel 9 Support
- Dropped Enum v3 Support
- Added PHP 8.3 Support
- Added Laravel 11 Support
- Changed minimum Laravel version to v10.43
- Changed minimal Enum requirement to v4.2
- Added the `SimpleTaxDeduction` adjuster
- Added the `AdjusterAliases` class that for decoupling FQCNs from the database
- Added automatic mapping of adjuster FQCN <-> aliases when saving an adjustment into the DB and when calling the `getAdjuster()` method
- Added the `mapInto()` method to the `RelationAdjustmentCollection` class, which forwards the call to the underlying Eloquent collection
- BC: Added the `deleteByType()` method to the `AdjustmentCollection` interface + both implementation
- BC: Changed the behavior of `AdjustmentCollection::total()`:
  1. it ignores "included" adjustments by default,
  2. to incorporate the "included" adjustments pass true to the method: `$adjustments->total(withIncluded: true)` 
- BC: The `Adjustable::itemsTotal()` has been renamed to `preAdjustmentTotal()`
- BC: The `invalidateAdjustments()` method has been added to the `Adjustable` interface
- BC: The `exceptTypes()` method has been added to the `AdjustmentCollection` interface
- BC: The `AdjustmentType` interface extends the `EnumInterface`
- BC: Added the `isNotIncluded()` method to the `Adjustment` interface

## 3.x Series

## 3.8.2
##### 2023-11-17

- Fixed the PHP `IteratorAggregate`, `ArrayAccess` and `Countable` interfaces-related deprecation notices

## 3.8.0
##### 2023-05-24

- Bump module version to mainline (no change)

## 3.7.0
##### 2023-04-04

- Added the `SimpleTax` adjuster (it calculates the tax amount based on a flat rate in %)
- Added the `benefit` adjustent type

## 3.6.0
##### 2023-03-07

- Added Laravel 10 support
- Added the `clear()` method to `AdjustmentCollection` implementations
- Added the `invalidateAdjustments()` method to `Adjustable` implementations

## 3.5.0
##### 2023-02-23

- Bump module version to mainline (no change)

## 3.4.0
##### 2023-01-25

- Bump module version to mainline (no change)

## 3.3.0
##### 2023-01-05

- Added final PHP 8.2 support

## 3.2.0
##### 2022-12-08

- Changed minimum Concord version requirement to v1.12

## 3.1.0
##### 2022-11-07

- Initial Release
