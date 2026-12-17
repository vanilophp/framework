<?php

declare(strict_types=1);

namespace Vanilo\Promotion\Tests\Examples;

use Nette\Schema\Elements\Structure;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Vanilo\Promotion\Contracts\PromotionRuleType;

class CartTotalRule implements PromotionRuleType
{
    public static function getName(): string
    {
        return 'Cart Total';
    }

    public function getTitle(array $configuration): string
    {
        return 'Cart Total';
    }

    public function isPassing(object $subject, array $configuration): bool
    {
        return true;
    }

    public function getSchema(): Schema
    {
        return Expect::structure(['amount' => Expect::float()->min(0)]);
    }

    public function getSchemaSample(?array $mergeWith = null): array
    {
        return ['amount' => 100];
    }
}
