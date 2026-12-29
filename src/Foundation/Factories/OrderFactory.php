<?php

declare(strict_types=1);

/**
 * Contains the OrderFactory class.
 *
 * @copyright   Copyright (c) 2017 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2017-12-02
 *
 */

namespace Vanilo\Foundation\Factories;

use Illuminate\Support\Arr;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Contracts\AdjustmentCollection;
use Vanilo\Cart\Contracts\CartManager;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Checkout\Contracts\Checkout;
use Vanilo\Contracts\CheckoutSubject;
use Vanilo\Contracts\Configurable;
use Vanilo\Foundation\Models\ShippingMethod;
use Vanilo\Order\Contracts\Order;
use Vanilo\Order\Contracts\OrderItem;
use Vanilo\Order\Factories\OrderFactory as BaseOrderFactory;

class OrderFactory extends BaseOrderFactory
{
    protected ?AdjustmentCollection $sourceAdjustments = null;

    public function createFromDataArray(array $data, array $items, callable|array|null $hooks = null, callable|array|null $itemHooks = null): Order
    {
        if (!isset($data['channel_id']) && app(ChannelContext::class)?->exists()) {
            $data['channel_id'] = app(ChannelContext::class)->id();
        }

        return parent::createFromDataArray($data, $items, $hooks, $itemHooks);
    }


    public function createFromCheckout(Checkout $checkout)
    {
        $cart = $checkout->getCart();
        $cartModel = $cart instanceof CartManager ? $cart->model() : $cart;

        $orderData = [
            'billpayer' => $checkout->getBillpayer()->toArray(),
            'shippingAddress' => $checkout->getShippingAddress()->toArray(),
            'shipping_method_id' => $checkout->getShippingMethodId(),
            'payment_method_id' => $checkout->getPaymentMethodId(),
            'channel_id' => $cartModel->channel_id ?? null,
        ];

        $items = $this->convertCartItemsToDataArray($cart);

        $this->sourceAdjustments = $cart->adjustments();

        return $this->createFromDataArray($orderData, $items, $this->copyAdjustmentsHook(...), $this->copyItemAdjustmentsHook(...));
    }

    protected function copyAdjustmentsHook(Order $order): void
    {
        if ($order instanceof Adjustable) {
            foreach ($this->sourceAdjustments as $adjustment) {
                $clone = $adjustment->newInstance(
                    Arr::except($adjustment->getAttributes(), ['id', 'adjustable_type', 'adjustable_id', 'created_at', 'updated_at'])
                );
                $clone->data = $adjustment->data; // This gets flattened to string for some reason when fetching from "getAttributes"
                $order->adjustments()->add($clone);
                $clone->lock();
            }
        }
    }

    protected function copyItemAdjustmentsHook(OrderItem $item, Order $order, array $sourceItems, array $sourceItem): void
    {
        foreach (($sourceItem['adjustments'] ?? []) as $adjustment) {
            $clone = $adjustment->newInstance(
                Arr::except($adjustment->getAttributes(), ['id', 'adjustable_type', 'adjustable_id', 'created_at', 'updated_at'])
            );
            $clone->data = $adjustment->data;
            $item->adjustments()->add($clone);
            $clone->lock();
        }
    }

    protected function convertCartItemsToDataArray(CheckoutSubject $cart)
    {
        return $cart->getItems()->map(function ($cartItem) {
            $result = [
                'product' => $cartItem->getBuyable(),
                'quantity' => $cartItem->getQuantity(),
                'configuration' => $cartItem instanceof Configurable ? $cartItem->configuration() : null,
                'adjustments' => $cartItem instanceof Adjustable ? $cartItem->adjustments() : [],
            ];

            if ($cartItem->getBuyable() instanceof ShippingMethod) { // @todo Fix this temporary hack
                $result['price'] = $cartItem->price;
            }

            $result['ref'] = $cartItem->id;
            if (isset($cartItem->parent_id)) {
                $result['parent_ref'] = $cartItem->parent_id;
            }

            return $result;
        })->all();
    }
}
