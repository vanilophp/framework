# Changelog

## 6.x Series

## Unreleased
##### 2026-XX-YY

- Changed the minimum Laravel versions to v12.77 and v13.46, respectively
- Added PHP 8.6 support
- Added the `channel_id` field to carts (foundation) and the possibility to scope carts by channel (opt-in)
- Added the `ChannelContext` interface and its default implementation to the Channel module, that tells which channel (if any) the application is operating in. It stores the channel id in Laravel's Context
- Added the overridden `createFromDataArray()` method to Foundation's `OrderFactory` which taps into it and sets the order's channel id from the context if not explicitly passed in the data array
- Added the `restorableForUser` scope to the Cart model, that defines which carts can be restored/merged when the user logs in
- Added the `InvalidCartItemQuantityException` that gets thrown when attempting to save a cart item with a negative quantity
- Changed the Foundation cart: new carts get assigned to the channel in the `ChannelContext` (if any), and only the user's carts from the same channel get restored/merged on login. If there is no current channel, then only the carts without a channel. Existing carts have no channel, thus they won't be restored/merged within a channel
- Changed the Foundation `OrderFactory::createFromCheckout()` method to copy the channel of the cart to the order with fallback to the `ChannelContext` (if any)
- Changed the merging of carts on login to skip the items with a quantity below 1
- Added the possibility to pass the `is_published` field as an attribute to `Translation::createForModel()` and set it on the model, and not as the `fields.is_published`
- Added the `EmbeddedTaxDeduction` adjuster with the aim of applying tax deductions to gross priced items
- Added the `EmbeddedTaxDeductionCalculator` (`embedded_tax_deduction`) that deducts the tax contained in gross prices
- Added the support for net-based thresholds to the `SimpleShippingFee` adjuster
- Added the `ItemTaxes` helper class that sums the taxes that are added on top of the prices of the items of an adjustable
- Added the `foundation.shipping_thresholds_exclude_taxes` config option (default: `false`). When enabled, the built-in shipping fee calculators compare the items total without the taxes
- Added the `WeightBasedShippingFeeCalculator` (`weight_based_fee`) and the `WeightBasedShippingFee` adjuster. The fee is the price of the configured weight range that the weight of the cart/order belongs to
- Added the `ShippingWeightChecker` to the `AvailableShippingMethods` class: shipping methods with a weight based fee aren't offered if none of their ranges cover the weight of the checkout. Can be turned off with `withoutWeightCheck()`
- Added the `ShippingWeight` utility class (support) that tells the weight of a checkout, cart, order or product
- Added the `vanilo.checkout.default.length_unit` config key which defaults to 'cm'
- Deprecated the `SimpleTaxDeduction` adjuster due to its possibly incorrect calculations, and potential for confusion
- Deprecated the `DeductiveTaxCalculator` in favor of the `EmbeddedTaxDeductionCalculator` - will be removed in Vanilo 7
- Fixed the possibility of having cart items with negative quantities, which decreased the cart total
- Fixed the possibility of generating duplicate order numbers with the `TimeHashGenerator` within the same PHP process
- Fixed the `weight()` method of the checkout, which ignored the weight of the products and the item quantities
- Fixed the inverted "at least one product has to match" shipping category condition in the `ShippingCategoryChecker`: methods were offered if no product matched, and weren't if two or more did
- Fixed the missing Snapshot module from Foundation's box configuration
- Fixed deprecation notices in #212 Thanks [Andréas Lundgren](https://github.com/adevade)

## 6.1.0
##### 2026-11-06

- Added MySQL 9.7 support
- Added the `cart_id` field to the `orders` table along with a unique constraint. The scope is to prevent two orders from a single cart when a race condition occurs.
- Added the `findByCartId` method to the `Order` model
- Added the **Snapshot** module 
- Added the `Snapshot`, `SnapshotPayload`, and `Snapshottable` interfaces
- Added the `SnapshotPayloadTypes` registry
- Added the `IssuedPaymentRequest` model/table
- Added the `issuedRequests` relation to the `Payment` model
- Added the opt-in `RestoresPaymentRequestFromSnapshot` interface
- Added file attachment support (via the `attachments` media collection) to the Foundation `Product`, `MasterProduct` and `MasterProductVariant` models
- Added support for configurable thousand separator (`vanilo.foundation.currency.thousand_separator`) used by the `format_price()` helper function
- Changed the minimum Laravel versions to v12.69.0 and v13.30, respectively
- Fixed a rare cart bug where, with `preserve_for_user` and `merge_duplicates` enabled, merging on login picked the current session cart instead of the previous one

## 6.0.0
##### 2026-09-25

- Dropped PHP 8.3 support
- Dropped Laravel 10 & 11 support
- Changed the minimum Laravel 12 version to v12.61.1
- Changed the minimum Laravel 13 version to v13.12
- Changed the minimum konekt/address module requirement to v3.9 (adds the `notes` field to addresses)
- Dropped MySQL 5.7 support (it still works, but it is no longer included in the CI tests)
- Dropped MySQL 8.0 support (it still works, but it is no longer included in the CI tests)
- Added explicit MySQL 8.4 support (being actively tested against in the CI)
- Added the konekt/xtend package dependency (v2.0) to the contracts and support modules
- Added vanilo/support dependency to the adjustments module
- Added the `Rounding` class that acts as a system-wide, configurable rounding handler
- Added rounding to all tax and the percentage discount adjusters (via Support\Rounding)
- Added the `is_active` field to the `Taxon` model/table
- Added the `activeRootLevelTaxons()` method to the `Taxonomy` model
- Added the `activeChildren` relationship to the `Taxon` model
- Added the `excerpt` and `description` fields to the `Property` model/table
- BC: Added the `getCart()` method to the `CartItem` interface
- Added the `LineItem` interface (Contracts)
- Added the `LineItemType` interface (Contracts)
- Added the `LineItemTypes` registry class (Support)
- Added `Taxable` and `Buyable` to the ShippingMethod model (Foundation)
- Added support for shipping line items, where the Buyable is a ShippingMethod (opt-in via the `foundation.use_shipping_lines` config flag)
- Added `usage_count` and `last_usage_at` fields to shipping methods
- Added the update of shipping method's usage count both for line-based and adjustment-based shipping fee modes
- Added the `feature()`, `feature_is_enabled()`, and `feature_is_disabled()` helpers
- Added the `WITHDRAWN` order status
- Added the `OrderStateChangedToPending` and `OrderWasWithdrawn` events
- Added the `taxonsIn()` and `firstTaxonIn()` methods to the `HasTaxons` trait.
- Changed the order of tax and promotion calculations so that promotions are applied before taxes
- Changed the Postgres testing policy to use v15 and v18
- Changed the Tax adjusters to take the adjusted amount as base for the tax calculation (taking discounts and other adjustments into account)
- BC: Added the `total()` method to the `Adjustable` interface
- BC: Changed the implementation of the `TaxCalculators` to comply with the Extend's Registry interface
- BC: Changed the `TaxCalculator` interface method signatures:
    - The `calculate()` method now requires the `$subject` argument to be an instance of `Adjustable` (instead of `?object`)
    - The `getAdjuster()` method has `?Adjuster` return type instead of `?object`
  - The interface extends the `Registerable` interface
- BC: Changed the `TaxEngineDriver` interface to extend the `Registerable` interface 
- BC: Changed the OrderFactory to use `ref`/`parent_ref` fields internally, instead of `id`/`parent_id` for setting `order_item.parent_id` relationships on the fly
- Changed the OrderFactory to remove the `ref`, `parent_ref`, and `parent_id` fields from raw order items before saving them to the database. These fields are not persisted and should only be used internally.
- Fixed errors in a possible race condition scenario (cart, adjustments)
- Fixed the stale data issue when removing adjustments by type from a relation-based adjustment collection

## 5.x Series

## 5.2.1
##### 2026-05-28

- Fixed the duplicate `SendEmailVerificationNotification` registration by adding an empty
  `configureEmailVerification()` method to the `EventServiceProvider` classes -   
  See also: [Laravel 11.x Upgrade Guide](https://laravel.com/docs/11.x/upgrade#email-verification-notification-on-registration) 

## 5.2.0
##### 2026-04-21

- Added Laravel 13 support
- Changed the minimal Laravel 12 versions from 12.38 to 12.5. Minimums for 10.48, and 11.46.2 have not changed.

## 5.1.1
##### 2025-12-16

- Fixed the dynamic resolution of the order number generator, when the config is changed after the app has booted

## 5.1.0
##### 2025-12-02

- Added the `SerializesModels` trait to the following event classes:
   - `BaseCartEvent` class => it applies to all cart events
   - `BaseCheckoutEvent` class => it applies to all checkout events
   - `BaseOrderEvent` and `BaseOrderItemEvent` classes => it applies to all order/order-item events
   - `BasePaymentEvent` class => it applies to all payment events
- Added shipment event classes (created, delivered, ready, lost, etc)
- Added index to the `status` column in the `payments` table as `payments_status_index`
- Added support to media settings `background` and `format` (passing "original" calls `keepOriginalFormat()`)
- Added the `getDrivers()`, `choices()` and `ids()` static methods to the `TaxEngineManager` class
- Added the `TaxEngineManager::dropResolvedInstances()` method
- Added `Registerable` to all tax engine drivers (using the [konekt/xtend](https://github.com/artkonekt/xtend) interface)
- Added the passing of `vanilo.taxes.engine.use_shipping_address` config flag to the Simple Tax Engine driver's constructor
- Added the `vanilo/adjustments` dependency to the Tax module. In fact, parts of the code were dependent on it anyways
- Added support for the `included` config parameter for the `DefaultTaxCalculator` and the `DeductiveTaxCalculator` classes
- Added the registration of `promotion` entry to the Eloquent morph map
- Added the cart item percent discount promotion action type
- Changed the cart fixed and percent discount promotion action types to only act on carts, not on cart items
- Added the `priority` and `subtitle` fields to the `products`, `master_products` and `master_product_variants` tables
- Added the `getListableVariants()` method / `$listable_variants` property to the `MasterProduct` model
- Added default sorting to `ProductSearch`: by priority, descending
- Added the static `getAvailableWithoutCoupon()` and `getAvailableOnes()` methods to the `Promotion` model (but not to the interface)
- Added the `active()` and `notDepeleted()` scopes to the `Promotion` model
- Added the `PromotionEvent` interface
- Added the `PromotionUtilized` event class (Foundation)
- Added the `UpdatePromotionUsage` listener which is bound to the `PromotionUtilized` event (Foundation)
- Changed the `UpdateCouponUsage` listener so that it no longer increments usage of the coupon's promotion
- Added the storing of promotion as a source to the created adjustments in the `CalculatePromotions` listener
- Added amount details to each promotion applied at the checkout (earlier it was a simple numeric grand total)
- Added the processing of non-coupon-based promotions and individual cart items<sup>*</sup> to the `CalculatePromotions` listener
- Added the polymorphic `source` relation/fields to the `Adjustment` model
- Added the `getSource` and `setSource` methods to the `Adjustment` model
- Changed the `setAdjustable` method to return the itself (was `void` before)
- Changed (fixed, in fact) the `SimpleTax`/`SimpleTaxDeduction` adjusters to properly calculate the tax amount when it is included in the price
- Changed the default-generated video hash to a base 58 ULID instead of nano id
- Changed the minimum Laravel version requirements to v10.48, v11.46.2 and v12.38 respectively

> \*: Cart Item support was half-baked in v5.0

## 5.0.0
##### 2025-09-03

- Dropped PHP 8.2 Support
- Changed the minimum Laravel 10 version to v10.48
- Added Laravel 12 Support
- BC: Added the `getBuyable()` method to the `OrderItem` interface
- BC: Added the `addSubItem()`, `getRootItems()` and `getState()` methods to the Cart interface
- BC: Added the `$forceNewItem` (default false) parameter to the `Cart::addItem()` method
- BC: Added the following methods to the CartItem interface:
    - `hasParent()`
    - `getParent()`
    - `hasChildItems()`
    - `getChildItems()`
- BC: Added the `getOriginalPrice()` and `hasAHigherOriginalPrice()` methods to the Buyable interface
- BC: Added the `isShippable()` method to the `CheckoutSubjectItem` interface
- BC: Added the `getShippableItems()` method to the `CheckoutSubject` interface
- BC: Added the `getName()` method to the `Carrier` interface
- BC: Added the following methods to the `ShippingMethod` interface:
    - `hasShippingCategory()`
    - `getShippingCategory()`
    - `getShippingCategoryMatchingCondition()`
- BC: Added the following methods to the `ProductState` interface:
    - `isListable()`
    - `isViewable()`
    - `isBuyable()`
    - `isInScope()`
    - `getListableStates()`
    - `getViewableStates()`
    - `getBuyableStates()`
    - `getStatesOfScope()`
- Added the `unlisted` product state
- Added the `ProductAvailabilityScope` enum class with `listing`, `viewing` and `buying` values
- Added the `gtin` field to the products and master product variants tables
- Fixed the missing float cast of the order item's price field
- Fixed PHP 8.4 deprecation notices
- Added support for calculating item-level promotions on checkout
- Added ETA fields to Shipping Methods
- Added Shipping Categories
- Added shipping category and matching condition fields to the shipping methods table
- Added a customizable Shipping Method eligibility checker class
- Added the Order::inChannel() scope (Foundation)
- Added the Video module
- Added the Translation module
- Added the `HasVideos` trait to the `Product`, `MasterProduct`, `MasterProductVariant`, `Taxon` and `Taxonomy` models in the Foundation module
- Added the possibility to extend the `Features` helper
- Added the MultiLanguage feature configuration wrapper
- Added the `StaggeredDiscount` promotion action type
- Added the `Sale` and `SaleItem` interfaces to the contracts module
- Changed the `Order` and `OrderItem` interfaces to extend the new `Sale` and `SaleItem` interfaces from the contracts module
- Changed the TimeHash order number generator to use uppercase by default
- Added the `extra_digit` flag to the Time Hash generator that created 4+4+4 char number (eg. "77IG-13T3-5FH9") instead of 3+4+4 ones (eg. "77I-13TX-C002")
- Fixed issue where the `linkable` pointed to a missing product thus returning null
- Added the following methods to the `ProductSearch` class:
   - `excludingSkus()`
   - `forListing()` - static factory method that initializes with a `listable` global scope
   - `forViewing()` - static factory method that initializes with a `viewable` global scope
   - `forBuying()` - static factory method that initializes with a `buyable` global scope
- Added SubItem support to the cart items
- Added SubItem support to the order items
- Added the `items.shippable_by_default` configuration option (default: null) which is used to determine whether a cart item is shippable or not by default
- Added the dual-field logic + Enum conversion to the MasterProductVariant model's `state` field
- Fixed linked products retrieval: linked products with the same ID but a different type are now returned correctly
- Removed the enum constraint from the `product.state` database field
- Marked the `Carrier::name()` method as deprecated in favor of the `getName()` method

## 4.x Series

## 4.2.1
##### 2025-05-12

- Improved PHP 8.4 compatibility by [Oli Mortimer](https://github.com/olimortimer) in [#202](https://github.com/vanilophp/framework/pull/202)

## 4.2.0
##### 2024-12-14

- Added PHP 8.4 support
- Added the Promotion module with promotions, actions, rules and coupons support
- Changed the minimal Address module requirement to v3.4.1
- Changed the minimal Customer module requirement to v3.2
- Changed the `ConfigurableModel::hasConfiguration()` trait to return false on empty arrays as well
  (until now, only `null` was considered as no config). It affects the following models:
    - `Carrier`
    - `CartItem`
    - `Channel`
    - `OrderItem`
    - `PaymentMethod`
    - `Shipment`
    - `ShippingMethod`
    - `TaxRate`
- Changed the product and variant Stockable logic so that the derived getters use `onStockQuantity()` and `backorderQuantity()`
  instead of direct `stock` and `backorder` field access. This makes possible to override stock logic and remain consistent
  in extended classes
- Changed the `Channelable` trait's MorphToMany relationship definition so that the pivot definitions are explicitly declared
- Added the following, v5 interface candidate methods to the Checkout implementations:
    - `addCoupon()`
    - `removeCoupon()`
    - `hasCoupon()`
    - `getCoupons()`
    - `hasAnyCoupon()`
    - `getPromotionsAmount()`
    - `setPromotionsAmount()`
- Added the following checkout events:
    - `CouponAdded` (to checkout)
    - `CouponRemoved` (from checkout)
    - `CouponUtilized` (after a successful checkout converted to an order)
    - `PaymentMethodSelected`
- Added a listener to update coupon and promo usage after a `CouponUtilized` event (Foundation)
- Added a listener to recalculate shipping fees after a `PaymentMethodSelected` event (Foundation)
- Added a promotion calculation listener (on CouponAdded and CouponRemoved events)
- Added the `PercentDiscount` adjuster class
- Added `domain` field to the orders table
- Added then automatic completion of `$order->domain` from the current request to the OrderFactory
- Added the `promotions_total` attribute getter to the Foundation `Order` model
- Added the search engine and inventory feature configuration wrappers 
- Fixed an error when attempting to remove a product from the cart which is not in the by [xujiongze](https://github.com/xujiongze) in [#188](https://github.com/vanilophp/framework/pull/188)
- Fixed the `Channel::getCurrency()` method returning the wrong attribute by [Ouail](https://github.com/ouail) in [#189](https://github.com/vanilophp/framework/pull/189)
- Fixed the logic of the payment-dependent shipping fee calculator
- Added the `OrderBillpayerUpdated` event
- Added the `OrderShippingAddressUpdated` event

## 4.1.0
##### 2024-07-11

- Added the `includeVariants()` method to the ProductSearch class ⚠️ DOES NOT WORK ON POSTGRES (YET) ⚠️
- Added the `priceGreaterThan`, `priceLessThan` and `priceBetween` methods to the ProductSearch class by [Matima](https://github.com/mahdirezaei-dev) in [#176](https://github.com/vanilophp/framework/pull/176)
- Added the `Macroable` trait to the `ProductSearch` class
- Added the unidirectional links feature
- Added the `isUnidirectional()`, `isOmnidirectional()` and `isEmpty()` methods to the `LinkGroup` class
- Added the `pointsTo()` method to the `LinkGroupItem` class
- Added the possibility to retrieve the link items directly using `linkItems()` method as `Get::the($type)->linkItems()->of($model)`
- Added the `link_items` helper, shortcut to Get::the()->linkItems()
- Added the possibility to force new link group creation using the `new()` method of the `Establish` class
- Added support for configurable decimal separator used by the `format_price()` helper function
- Added the discountable shipping fee calculator
- Added the `taxes_total`, `shipping_total` and `total` attribute getters to the Foundation `Order` model
- Added the follwing getters to the default Billpayer model (proxies down to the underlying address):
  - `country_id`
  - `province_id`
  - `postalcode`
  - `city`
  - `street_address` (fetches $billpayer->address->address) - can't use `address` since that collides with the address() relation
  - `address2`
  - `access_code`
- Added the following content fields to the Taxon model/table:
  - `subtitle`
  - `excerpt`
  - `description`
  - `top_content`
  - `bottom_content`
- Changed the offline payment gateway's icon from a circle to a plug+x
- Fixed the possible missing configuration copy from cart_items to order_items in the OrderFactory

## 4.0.1
##### 2024-04-25

- Removed the Doctrine DBAL dependency

## 4.0.0
##### 2024-04-25

- Dropped PHP 8.0 & PHP 8.1 Support
- Dropped Laravel 9 Support
- Dropped Enum v3 Support
- Added PHP 8.3 Support
- Added Laravel 11 Support
- Changed minimum Laravel version to v10.43
- Changed minimal Enum requirement to v4.2
- Changed minimal Address module requirement to v3.3
- Upgraded to Konekt Address, Customer and User modules to v3
- Upgraded to Laravel Media Library v11
- Removed the Vanilo v2 `Framework` namespace compatibility layer
- Removed the throwing of `CartUpdated` event when destroying a cart (`CartDeleting` and `CartDeleted` remains)
- Removed the deprecated `BuyableImageSpatieV7` and `BuyableImageSpatieV8` traits
- Added the `SimpleTaxDeduction` adjuster
- Added Cart item configuration support (different configurations constitute separate cart items) to the `Cart::addItem()` method
- Added the `currency` field to the orders table
- Added the following fields to the Channel model/table:
    - `currency`
    - `language`
    - `domain`
    - billing fields (emitter's data)
    - `billing_zone_id`
    - `shipping_zone_id`
    - `theme`
    - `color`
- Added `ProductSearch` features:
    - added the optional $limit parameter to the `getResults()` method
    - added the `orderBy()` method
    - added the `slugEquals()` method: it takes into account other query parameters as well, whereas the findBySlug solely queries by the given slug
- Added the `payment_method_id` to the orders table
- Added the processing of the `payment_method_id` field to the OrderFactory (Foundation)
- Added the `BillpayerChanged` checkout event
- Added the `is_hidden` field to the `Property` model
- Changed the behavior of assignPropertyValues/assignPropertyValue methods so that it throws an `UnknownPropertyException` when passing an inexistent property slug
- Added the `withImages` and `withChannels` methods to the product search class (eager loads media)
- Added the `channelables` table for being many-to-many polymorphic relationships with channels and arbitrary models
- Added the `mapInto()` method to the `RelationAdjustmentCollection` class, which forwards the call to the underlying Eloquent collection
- Added the `Zoneable` support to the Foundation PaymentMethod class
- Added the `Channelable` behavior to Foundation Product, MasterProduct, PaymentMethod, ShippingMethod and Taxonomy classes
- Added and extended Foundation Channel model that contains the known relationships to the "channelable" models
- Added the `withinChannel[s]` methods to the ProductSearch class
- Added the `Features` accessor class, which is a syntactic sugar for areas of the configuration
- Added `isZoneRestricted()` & `isNotZoneRestricted()` helper methods to the `ShippingMethod` class
- Added the payment dependent shipping fee calculator
- Added the `units_sold` and the `last_sale_at` attributes to the master product model (SUM/MAX from variants)
- Added the `Stockable` interface (Contracts)
- Added the `Stockable` interface to the `Product` and `MasterProductVariant` models
- Added the `backorder` field to products and product variants
- Added the `type` field to the TaxCategory model
- Added the `Taxable` interface
- Added the `Taxable` implementation to Foundation's CartItem, Product and MasterProductVariant classes
- Added the extendable `TaxEngine` (facade) that can resolve tax rates from taxables, billing/shipping addresses (a place for various country-specific taxation drivers)
- Added the `Merchant` interface
- Added the `DefaultTaxCalculator` class - calculates simply by rate
- Added the `DeductiveTaxCalculator` class similar to the default one, but it deducts the amount
- Added the `CalculateTaxes` listener to cart update and shipping address change events
- Added the `Merchant` DTO class, that complies with the common, v4 `Merchant` interface
- Added the `Address` DTO class (implements the `Address` interface)
- Added the `AdjusterAliases` class that for decoupling FQCNs from the database
- Added automatic mapping of adjuster FQCN <-> aliases when saving an adjustment into the DB and when calling the `getAdjuster()` method
- Added the `itemsPreAdjustmentTotal()` method to the Foundation's adjustable Cart model
- Added the `replacePropertyValues()` and `replacePropertyValuesByScalar()` methods to the `HasPropertyValues` trait
- BC: Added the following methods to the `PropertyValue` interface:
    - `findByPropertyAndValue()`
    - `getByScalarPropertiesAndValues()`
- BC: Added the mixed return type to the `getCastedValue` method of the `PropertyValue` interface
- BC: Added the `findBySku()` method to the `Product` and `MasterProductVariant` interfaces
- BC: The `MasterProduct` interface no longer extends the `Product` interface
- BC: The `Checkout` interface now extends the `ArrayAccess` and the `Shippable` interfaces (until here, only the concrete classes have implementation it)
- BC: Added cart and order item models to the Relation morph map: the `adjustable_type` field in the `adjustments` table needs to be converted!
- BC: Added the `?CheckoutSubject` return type to the `getCart()` method of the `Checkout` interface
- BC: Changed `Checkout::getShippingAddress()` return type to be nullable
- BC: Added the void return type to `Checkout::setShippingAddress()`
- BC: Added the following methods to the Checkout interface:
    - `removeShippingAddress()`
    - `getShipToBillingAddress()`
    - `setShipToBillingAddress()`
    - `getShippingMethodId()`
    - `setShippingMethodId()`
    - `getPaymentMethodId()`
    - `setPaymentMethodId()`
    - `getNotes()`
    - `setNotes()`
    - `clear()`
    - `getShippingAmount()`
    - `setShippingAmount()`
    - `getTaxesAmount()`
    - `setTaxesAmount()`
    - `itemsTotal()`
- BC: The unused `$config` parameter has been removed from the `RequestStore` checkout driver constructor
- BC: Removed the following traits from the Checkout module:
  - `HasCart`
  - `ComputesShipToName`
  - `FillsCommonCheckoutAttributes`
- BC: Added the `deleteByType()` and `clear()` methods to the `AdjustmentCollection` interface
- BC: Added the `getAddress2()` method to the `Address` interface
- BC: The `Adjustable::itemsTotal()` has been renamed to `preAdjustmentTotal()`
- BC: The `invalidateAdjustments()` method has been added to the `Adjustable` interface
- BC: The `exceptTypes()` method has been added to the `AdjustmentCollection` interface
- BC: The `AdjustmentType` interface extends the `EnumInterface`
- BC: Added the `isNotIncluded()` method to the `Adjustment` interface
- BC: Changed the behavior of `AdjustmentCollection::total()`:
    1. it ignores "included" adjustments by default,
    2. to incorporate the "included" adjustments pass true to the method: `$adjustments->total(withIncluded: true)`
- BC: Changed the `TaxRate` interface so that it extends the `Configurable` interface
- BC: Added the `itemsTotal()` method to the `CheckoutSubject` interface
- BC: Added argument and return types to all `Cart` and `CartManager` interface methods
- BC: Added the `findOneByZoneAndCategory` static method to the `TaxRate` interface
- BC: Changed the ShippingFeeCalculator, Carrier and Shipment interfaces to Configurable & Schematized
- BC: Changed the `CheckoutSubjectItem` interface into Configurable & Schematized
- BC: Added the `$hooks` and `$itemHooks` parameters to the `OrderFactory` interface
- BC: Changed the `OrderItem` interface into Configurable
- BC: Added 7 methods to the `OrderItem` interface
- BC: Added the `getLanguage()`, `getFulfillmentStatus()` and `itemsTotal()` methods to the `Order` interface
- BC: Added to float return type to the `total()` method of the `Order` interface
- BC: The `OrderStatus` and `FulfillmentStatus` interfaces extend the `EnumInterface`
- BC: Added the `getConfigurationSchema()` method to the `Configurable` interface
- BC: Changed the `PaymentMethod` interface into Configurable
- BC: Added the `getRemoteId()` method to the `PaymentRequest` interface
- BC: Added the following methods to the `Payment` interface:
  - `getSubtype()`
  - `hasRemoteId()`
  - `getRemoteId()`
  - `isOffline()`
- BC: Added the `getTransactionAmount()` method to the `PaymentResponse` interface
- BC: Added the `transactionHandler()` method to the `PaymentGateway` interface (**experimental** feature)
- BC: Added the `svgIcon()` static method to the `PaymentGateway` interface
- BC: Added the following methods to the `Payable` interface:
    - `getNumber()`
    - `getPayableRemoteId()`
    - `setPayableRemoteId()`
    - `findByPayableRemoteId()`
    - `hasItems()`
    - `getItems()`
- BC: The return type of the `getNumber()` method of the Order interface is no longer nullable
- BC: Added the `getCalculator()` & `estimate()` methods to the `ShippingMethod` interface
- BC: The `Channel` interface extends the `Configurable` interface
- BC: Added the following methods to the `Channel` interface:
    - `getLanguage()`
    - `getCurrency()`
    - `getDomain()`
    - `getMerchant()`
    - `getBillingCountries()`
    - `getShippingCountries()`
- Deprecated the `PaymentMethod::getConfiguration()` in favor of `configuration()`
- Deprecated the `PaymentResponse::getAmountPaid()` method in favor of `getTransactionAmount()`
- Added a series of **experimental** transaction-style interfaces. They shouldn't be used yet, but
  have been added so that they can be implemented during the v4.x lifecycle without breaking existing implementations
- Added the `Schematized` interface
- Added the nette/schema package requirement (v1.2.5+)
- Fixed possible null return type on Billpayer::getName() when is_organization is true but the company name is null
- Fixed the remnant orphan cart adjustments in the database during cart to order transformation

## 3.x Series

## 3.8.2
##### 2023-11-17

- Fixed the PHP `IteratorAggregate`, `ArrayAccess` and `Countable` interfaces-related deprecation notices

## 3.8.1
##### 2023-10-09

- Fixed the hinting of `Taxon` interface in the `ProductSearch` class (#163)
- Changed the visibility of `ProductSearch` properties  from `private` to `proteced` (#161)

## 3.8.0
##### 2023-05-24

- Added the `ofUser()` scope to the base Order model
- Added missing Payment Status magic comparison annotations to the interface/model
- Added the `hasRemoteId()`, `getRemoteId()` and `isOffline()` helper methods to the Payment model (v4 interface candidates)
- Added the `link_type_exists()` helper function (to be used in blade templates)

## 3.7.1
##### 2023-04-07

- Added the `is_master_product_variant()` helper function
- Added the `ProductSearch::findBySlugOrFail()` method
- Changed the `ProductSearch::findBySlug()` method to be static (it's backwards compatible)

## 3.7.0
##### 2023-04-04

- Added the `OrderProcessingStarted` event
- Added the following order item events: `OrderItemShipped`, `OrderItemPickedUp`, `OrderItemsIsReadyForDelivery`, `OrderItemsIsReadyForPickup` and `OrderItemHasBeenPutOnHold`
- Changed the visibility of the `OrderFactory::callHook` method from `private` to `protected`
- Added the Taxes module with: Tax Categories, Tax Rates and calculators
- Added `tax_category_id` field to products/master products/variants
- Added the `SimpleTax` adjuster (it calculates the tax amount based on a flat rate in %)
- Added the extended `CartItem` and `OrderItem` models to Foundation that are `Adjustable`
- Added the `fromKeyValuePairs` static factory and `getDetail()` methods to the DetailedAmount Dto class
- Added the `carrier_cost`, `label_url` and `label_base64` fields to the shipments table/model
- Added feature to assign shipments to order items, and vice versa (Foundation)
- Added optional hooks (callbacks) support to order items creation in the order factory class
- Added item adjustments total to the order grand total (Foundation)
- Added the `benefit` adjustment type
- Added the experimental `ProductSearch` class to replace ProductFinder with a multi-model (products + masters) variant
  - Added the required konekt/search v1.2+ dependency
- Changed the minimal Address module requirement to v2.7.1
-  Added getRemoteId to NullRequest (PaymentRequest interface v4 method candidate)
- Added testing against MySQL 8.0 (besides v5.7)

## 3.6.2
##### 2023-03-12

- Fixed the shipping adjustment's undesired JSON->string conversion when cloning the cart adjustment to the order
- Fixed the missing locking of shipping adjustments on orders
- Fixed the missing foreign key between `shipping_methods.zone_id` and the `zones` table

## 3.6.1
##### 2023-03-09

- Fixed the `ConfigurableModel` trait to handle json strings and other arrayable fields in the underlying model
- Fixed possibly incorrect zone member and shipping method list due to a bug in v2.5.0 of the Address module (bump to v2.5.1)

## 3.6.0
##### 2023-03-07

- Added Laravel 10 support
- Added the `CartCreated`, `CartUpdated`, `CartDeleted` and `CartDeleting` events
- Added master product & variant (Foundation) to the morph map
- Added the `processing` order status enum value
- Added the `ready_for_pickup` fulfillment status enum value
- Added the `DetailedAmount` interface (Contracts) and its Dto (Support)
- Added Zone support to shipping methods (optional)
- Added the `Order::getLanguage()` method
- Added the `ShippingMethodSelected` checkout event
- Added Shipping fee calculator support
- Added the flat fee shipping fee calculator (Foundation)
- Added a listener (Foundation) that calculates the shipping fee on checkout shipping method change
- Added the following fields as recognized, regular fields of the checkout:
    - `shipping_method_id`
    - `payment_method_id`
    - `ship_to_billing_address`
    - `notes`
- Added `ArrayAccess` to the CheckoutManager and to the Checkout Stores
- Added `Shippable` to the CheckoutManager and to the Checkout Stores
- Added the `vanilo.checkout.default.weight_unit` config key which defaults to 'kg'
- Added the following methods to the Checkout implementations (Manager, Stores but not the interfaces):
    - `getShipToBillingAddress()`
    - `setShipToBillingAddress()`
    - `getShippingMethodId()`
    - `setShippingMethodId()`
    - `getPaymentMethodId()`
    - `setPaymentMethodId()`
    - `getShippingAmount()`
    - `setShippingAmount()`
    - `getTaxesAmount()`
    - `setTaxesAmount()`
    - `getNotes()`
    - `setNotes()`
- Added optional hooks (callbacks) support to the `OrderFactory::createFromDataArray()` method
- Added `payable_remote_id` field with getter/setter methods to the Foundation Order model
- Added implementation of the `Adjustable` interface to the Foundation Order model
- Added the copying of checkout/cart adjustments to the order created by the Foundation OrderFactory
- Added `int` cast to OrderItem::quantity property
- Added `dimensions()` and `hasDimensions()` methods to the `MasterProductVariant` model
  Added the `Dimension` DTO class in the support module (provides a default implementation for the same name interface)
- Added the vanilo/support ^3.6 dependency to the Product module
- Added the `subtype` field and the `getSubtype()` method to the `Payment` model
- Added the `DeleteCartAdjustments` listener on `CartDeleting` event
- Added the `CalculateShippingFees` listener connected to shipping address/method change and cart updated events
- Added the `clear()` method to `AdjustmentCollection` implementations
- Added the `invalidateAdjustments()` method to `Adjustable` implementations
- Added the `shippingAdjustmentsTotal()`, `taxAdjustmentsTotal()` and `promotionAdjustmentsTotal()` methods to the Adjustable Cart model in foundation
- Refactored the internals of the Checkout stores (session and request)
- Changed the return value of `Product::dimension()` to be a `Dimension` object from the support package instead of an anonymous class object
- Changed minimum Address module requirement to v2.5
- Fixed the data loss issue when using the session checkout driver with cookie session driver in Laravel

## 3.5.1
##### 2023-02-23

- Fixed non-standard migration name in the order module

## 3.5.0
##### 2023-02-23

- Added the `description` and `state` fields to the master product variants table
- Added the Address comparison utility
- Added the `reference_number` field to the shipments model
- Added the `shippables` many-to-many, polymorphic relationship.  
  It allows all the following scenarios:  
    a) shipping one order in one shipment  
    b) shipping one order in multiple shipments  
    c) shipping multiple orders in one shipment  
- Added `Shipment::orders` and `Order::shipments` to the Foundation models
- Added the `FulfillmentStatus` enum to the Orders module
- Added `fulfillment_status` to the `orders` and `order_items` tables
- Added `language` field to orders
- Added `ordered_at` field to orders (defaults to `created_at` unless explicitly specified)
- Added `shippingMethod` and `customer` fields/relations to the extended (Foundation) Order model
- Changed the random number algo in `TimeHash` generator from `mt_rand` to `random_int` for a decreased collision probability
- Fixed the `Carrier::name()` method to overcome accessor infinite loop
- Fixed the address creation with order factory when passing an explicit address type

## 3.4.1
##### 2023-01-25

- Fixed the missing shipment module from foundation module config

## 3.4.0
##### 2023-01-25

- Added the `MasterProdcutVariant::findBySku()` method
- Added the `Product::findBySku()` method
- Added the `ConfigurableModel` trait
- Added processing of `configuration` to the order factory, if the checkout item is a configurable
- Added `Configurable` to the `CartItem` model (incl. implementing the interface)
- Added `Configurable` to the `OrderItem` model (incl. implementing the interface)
- Added the `Configurable` interface
- Added `Configurable` interface to the `PaymentMethod` model
- Added the missing `ShippingMethod` interface and proxy
- Added `Configurable` interface to the `Carrier`, `Shipment` and `ShippingMethod` models
- Changed the `Carrier`, `Shipment` and `ShippingMethod` models to use the `ConfigurableModel` trait
- Changed the `PaymentMethod` model to use the `ConfigurableModel` trait
- Fixed missing required argument from checkout drivers using the `update()` method

## 3.3.0
##### 2023-01-05

- Fixed the session checkout store persistence error
- Fixed float conversion of master product variant fields (price, original price and dimensions)
- Changed the product stock field to be cast to float
- Removed the Buyable interface/trait from `Foundation\MasterProduct` - it was conceptually wrong;
- Added `Buyable` to `Foundation\MasterProductVariant`
- Added the `Product::findBySku()` method to the base product class
- Added the `MasterProdcutVariant::findBySku()` method

## 3.2.0
##### 2022-12-08

- Added forwarding/proxying of method calls and property getters from the Checkout manager to the underlying store
- Added `is_active` flag to shipping methods
- Added `Cart::fresh()` method to the Cart facade
- Added the `is_master_product()` helper function (Foundation)
- Added the `MasterProduct::actives()` and `inactives()` query builder scopes
- Added the `Product::inactives()`query builder scope
- Added an extended `MasterProduct` model (Foundation)
- Changed checkout store resolution to happen via the Laravel DI instead of `new SpecificStoreClass()`
- Changed both built-in checkout stores to save unknown properties as custom attributes on the `update()` method call
- Changed minimum Concord version requirement to v1.12
- Fixed missing implementation parts of the checkout session store

## 3.1.0
##### 2022-11-07

- Added the Master Product module
- Added the Adjustments module
- Added the extended Adjustable Cart model to `Foundation` (original Cart model still there, intact)
- Added `channel_id` to the extended `Order` model in Foundation
- Added Shipping methods
- Added the `getGatewayName()` method to the PaymentMethod class.
  It can retrieve the gateway name without instantiating it,
  thus gateway configuration errors don't affect it
- Added the `PropertyValue::findByPropertyAndValue('color', 'red')` finder method
- Added the `valueOfProperty()`, `assignPropertyValue()` and `assignPropertyValues()` methods to the `HasPropertyValues` trait
- Added the Sluggable behavior to the Channel model
- Added configuration getter and setter methods to the Channel model
- Added PHP 8.2 Support
- Added Enum 4.0 Support
- Changed minimum Laravel requirement to 9.2
- Changed minimum Konekt module requirements to:
    - Address: 2.2
    - Concord: 1.11
    - Customer: 2.3.1
    - Enum: 3.1.1
    - Laravel Migration Compatibility: 1.5
    - User: 2.4

## 3.0.1
##### 2022-05-22

- Added `actives()` and `inactives()` scopes to the Carrier model
- Fixed the missing `Cart` alias registration when using the entire framework

## 3.0.0
##### 2022-02-28

- Dropped PHP 7.4 Support
- Dropped Laravel 6-8 Support
- Added Laravel 9 Support
- Added PHP 8.1 Support
- Removed Admin from "Framework" - it is available as an optional separate package see [vanilo/admin](https://github.com/vanilophp/admin)
- Changed minimum Laravel version to 9.0
- BC: Renamed Framework Module and Namespace to "Foundation"
- BC: Removed the `Vanilo\Foundation\Models\PaymentMethod` class. Use `Vanilo\Payment\Models\PaymentMethod` instead
- BC: Renamed `vanilo.framework.*` config values to `vanilo.foundation.*`
- BC: Added the static `findBySlug(string $slug): ?Property;` method to the Property interface
- Added the Shipment Module
- Added the Links Module
- Added `original_price` field to products
- Added product dimension (`width`, `height`, `depth`) and `weight` fields

## 2.x Series

## 2.2.0
##### 2021-09-11

- Upgrade to AppShell v2.2 (minimum requirement)
- Added order print page in admin
- Added payment history to order view page in admin
- Added payment method to order list in admin
- Added show/hide closed orders button to order list in admin
- Added `status_message` field to payment list on order view in admin
- Fixed missing query strings in admin paginators
- Improved permission migrations to add flexibility to projects that manage permissions differently
- Improved property value form handling on admin
- Changed internal CS ruleset from PSR-2 to PSR-12
- Changed all classes to declare strict types enabled

### 2.1.1
##### 2021-01-05

- Bumped min Properties module to v2.1.1 to fix type mismatch at `Property::findOneByName()` when
  using overridden Property model.

### 2.1.0
##### 2020-12-31

- Added PHP 8 support
- Added Spatie Media Library v9 Support
- Added Primary Image feature (products)
- Upgrade to AppShell 2.1
- Refactored image handling
- Added images to taxonomies and taxons
- Added option to define separate image conversions per entity type (product, taxonomy, taxon)
- Added the `HasImages` interface - extracted it from Buyable
- Added `Order` model that implements the `Payable`
- Added Payment method CRUD
- Added dispatching of order cancelled and completed events when updating their status in the admin panel
- Fixed model registration to takes into account Concord's `register_route_models` setting
- Switched CI from Travis to Github Actions

### 2.0.0
##### 2020-10-31

- BC: Upgrade to Spatie MediaLibrary v8
- Added Laravel 8 support
- Dropped Laravel 5 support
- Dropped support for PHP 7.2 and PHP 7.3 (due to MediaLibrary)
- Minimum Laravel requirement is v6.18 (due to MediaLibrary)
- Upgrade to AppShell 2.0
- Admin and admin icons are themeable (AppShell 2.0 feature)

## 1.x Series

### 1.2.1
##### 2020-05-24

- Changed minimum AppShell version to 1.7
- Fixes the "taxons" vs "taxa" permission problem caused by Doctrine Inflector 1.4+

### 1.2.0
##### 2020-03-29

- Added Laravel 7 support
- Added PHP 7.4 support
- Dropped PHP 7.1 support
- Combination of PHP 7.4 & Laravel 5.6|5.7 is not recommended
  due to improper order of `implode()` arguments in eloquent-sluggable dependency

### 1.1.1
##### 2019-12-01

- Fixed a bug with Category editing in Admin under Laravel 6

### 1.1.0
##### 2019-11-25

- Added Laravel 6 Support

### 1.0.0
##### 2019-11-11

- Added simple product stock
- Added ProductFinder pagination support
- Added Channel Module

## 0.5 Series

### 0.5.3
##### 2019-03-19

- Fixed migrations fail bug when the `admin` role is not present in the target system

### 0.5.2
##### 2019-03-17

- Technical release: fixed inexistent version constraint (other than that same as 0.5.1)

### 0.5.1
##### 2019-03-17

- Complete Laravel 5.8 support

### 0.5.0
##### 2019-02-11

- Support for Product Properties has been added (via Properties module)
- Using AppShell v1.3
- ProductFinder has been added (supports: taxons, property values and search terms in product name)

## 0.4 Series

### 0.4.2
##### 2019-01-20

- Improved SQLite compatibility in migrations (to fix certain testing scenarios)

### 0.4.1
##### 2018-11-15

- Product image upload validation has been improved

### 0.4.0
##### 2018-11-12

- Added Product Category Support
- Laravel 5.7 Compatibility
- PHP 7.3 Compatibility
- Product sales figures (units sold, last sale date)
- Using AppShell v1.2
- Admin UI fixes & improvements
- Vanilo Address module has been dropped

## 0.3 Series

### 0.3.0
##### 2018-08-19

- Product Image support via Spatie Laravel Media Library v7
- Laravel 5.4 support dropped (due to Spatie Media Library v7 conflicts)
- Concord v1.2, AppShell 0.9.9

## 0.2 Series

### 0.2.1
##### 2018-06-24

- Fixed breaking change with AppShell > v0.9.6

### 0.2.0
##### 2018-02-19

- Laravel 5.6 compatible
- Cart handles user associations
- Admin UI polishes
- Concord v1.1

## 0.1 Series

### 0.1.1
##### 2017-12-17

- Fixed Billpayer related problems
- Checkout => Order works properly
- Order CRUD on admin has been added

### 0.1.0
##### 2017-12-11

- 🚀 Yet another E-commerce platform has born 🚀
- 🚀 This will be a very good one 🚀
