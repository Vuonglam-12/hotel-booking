<?php

namespace Tests\Feature;

use App\Services\Itinerary\ConversationState;
use Illuminate\Foundation\Testing\TestCase;

final class ConversationStateMergeTest extends TestCase
{
    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function merge(array $prev, array $patch): array
    {
        return app(ConversationState::class)->merge($prev, $patch, [['id' => 1, 'name' => 'Đà Lạt']]);
    }

    public function test_new_list_items_are_added_to_the_old_ones_without_duplicates(): void
    {
        $state = $this->merge(['interests' => ['văn hóa', 'Cà phê'], 'food_restrictions' => ['hải sản'], 'budget' => 5000000], ['interests' => ['cà phê', 'thiên nhiên'], 'food_restrictions' => ['chay']]);
        $this->assertSame(['văn hóa', 'Cà phê', 'thiên nhiên'], $state['interests']);   // không mất mục cũ, không trùng
        $this->assertSame(['hải sản', 'chay'], $state['food_restrictions']);
        $this->assertSame(5000000, $state['budget']);                                   // trường không nhắc tới vẫn giữ
        $this->assertArrayNotHasKey('replace_lists', $state);
    }

    public function test_a_list_is_replaced_only_when_the_customer_says_so_or_cleared_with_null(): void
    {
        $prev = ['interests' => ['văn hóa', 'mua sắm'], 'constraints' => ['đi nhẹ'], 'excluded_ids' => ['a:1']];
        $replaced = $this->merge($prev, ['interests' => ['thiên nhiên'], 'replace_lists' => ['interests']]);
        $this->assertSame(['thiên nhiên'], $replaced['interests']);
        $this->assertSame(['đi nhẹ'], $replaced['constraints']);
        $cleared = $this->merge($prev, ['constraints' => null]);
        $this->assertNull($cleared['constraints']);
        $this->assertSame(['văn hóa', 'mua sắm'], $cleared['interests']);
    }

    public function test_excluded_places_accumulate_and_unknown_replace_targets_are_rejected(): void
    {
        $state = $this->merge(['excluded_ids' => ['a:1']], ['excluded_ids' => ['b:2', 'a:1']]);
        $this->assertSame(['a:1', 'b:2'], $state['excluded_ids']);
        $this->expectException(\Illuminate\Http\Exceptions\HttpResponseException::class);
        $this->merge([], ['replace_lists' => ['budget']]);
    }

    public function test_a_first_mention_works_like_before(): void
    {
        $this->assertSame(['ẩm thực'], $this->merge([], ['interests' => ['ẩm thực']])['interests']);
    }
}
