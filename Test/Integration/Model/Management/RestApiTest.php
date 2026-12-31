<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Management;

use Magento\Framework\Exception\InputException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\ServiceInputProcessor;
use Magento\Framework\Webapi\ServiceOutputProcessor;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Webapi\Controller\Rest\Router;
use PHPUnit\Framework\TestCase;

/**
 * Exercise the merged REST routes, service contract reflection and real repositories.
 *
 * @magentoAppArea webapi_rest
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
final class RestApiTest extends TestCase
{
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function test_admin_routes_use_the_entity_acl_and_round_trip_links_on_partial_updates(): void
    {
        $entities = ['author' => 'authors', 'category' => 'categories', 'tag' => 'tags', 'post' => 'posts'];
        $ids = [];
        foreach ($entities as $entity => $plural) {
            $name = $entity === 'author' ? 'name' : 'title';
            $input = [$name => 'Test ' . $entity];
            if ($entity !== 'author') {
                $input['store_ids'] = [0];
            }
            if ($entity === 'post') {
                $input['author_id'] = $ids['author'];
                $input['category_ids'] = [$ids['category']];
                $input['tag_ids'] = [$ids['tag']];
            }

            $row = $this->call($entity, 'POST', $plural, [$entity => $input]);
            $key = $entity . '_id';
            $id = $ids[$entity] = $row[$key];
            $path = $plural . '/' . $id;
            self::assertGreaterThan(0, $id);
            self::assertSame($row, $this->call($entity, 'GET', $path));

            $list = $this->call($entity, 'GET', $plural, ['searchCriteria' => [
                'filter_groups' => [['filters' => [['field' => $key, 'value' => (string) $id]]]],
                'page_size' => 1,
            ]]);
            self::assertSame(1, $list['total_count']);
            self::assertSame([$row], $list['items']);

            $updated = $this->call($entity, 'PUT', $path, [$entity => [$name => 'Updated ' . $entity]]);
            self::assertSame('Updated ' . $entity, $updated[$name]);
            self::assertSame($row, array_replace($updated, [$name => $input[$name]]));
        }

        foreach (array_reverse($entities) as $entity => $plural) {
            self::assertTrue($this->call($entity, 'DELETE', $plural . '/' . $ids[$entity]));
        }
    }

    public function test_create_cannot_overwrite_an_entity_and_put_cannot_change_its_id(): void
    {
        $row = $this->call('tag', 'POST', 'tags', ['tag' => ['title' => 'Existing']]);
        $path = 'tags/' . $row['tag_id'];
        foreach (['POST' => 'tags', 'PUT' => $path] as $method => $url) {
            try {
                $this->call('tag', $method, $url, ['tag' => [
                    'title' => 'Other',
                    'tag_id' => $row['tag_id'] + ($method === 'PUT' ? 1 : 0),
                ]]);
                self::fail('An explicit ID must not redirect a write.');
            } catch (InputException) {
                self::assertSame($row, $this->call('tag', 'GET', $path));
            }
        }
    }

    public function test_a_post_keeps_its_unpublish_date_until_null_is_sent(): void
    {
        $date = '2099-01-31 10:00:00';
        $row = $this->call('post', 'POST', 'posts', ['post' => ['title' => 'Post', 'unpublish_date' => $date]]);
        self::assertSame($date, $row['unpublish_date']);

        $path = 'posts/' . $row['post_id'];
        $row = $this->call('post', 'PUT', $path, ['post' => ['title' => 'Changed']]);
        self::assertSame($date, $row['unpublish_date']);
        $row = $this->call('post', 'PUT', $path, ['post' => ['unpublish_date' => null]]);
        self::assertNull($row['unpublish_date'] ?? null);
    }

    public function test_a_post_stays_featured_until_the_field_is_sent_again(): void
    {
        $row = $this->call('post', 'POST', 'posts', ['post' => ['title' => 'Post', 'is_featured' => true]]);
        self::assertTrue($row['is_featured']);

        $path = 'posts/' . $row['post_id'];
        self::assertTrue($this->call('post', 'PUT', $path, ['post' => ['title' => 'Changed']])['is_featured']);
        self::assertFalse($this->call('post', 'PUT', $path, ['post' => ['is_featured' => false]])['is_featured']);
    }

    public function test_a_category_cannot_be_moved_below_its_own_child(): void
    {
        $parent = $this->call('category', 'POST', 'categories', ['category' => ['title' => 'Parent']]);
        $child = $this->call('category', 'POST', 'categories', ['category' => [
            'title' => 'Child',
            'parent_id' => $parent['category_id'],
        ]]);

        $this->expectException(InputException::class);
        $this->call('category', 'PUT', 'categories/' . $parent['category_id'], [
            'category' => ['parent_id' => $child['category_id']],
        ]);
    }

    /**
     * The writer must own the outermost transaction to exercise a real rollback.
     *
     * @magentoDbIsolation disabled
     */
    public function test_invalid_links_do_not_disclose_sql_or_partially_update_a_post(): void
    {
        $tag = $this->call('tag', 'POST', 'tags', ['tag' => ['title' => 'Rollback tag']]);
        try {
            $row = $this->call('post', 'POST', 'posts', ['post' => [
                'title' => 'Original',
                'store_ids' => [0],
                'tag_ids' => [$tag['tag_id']],
            ]]);
            $path = 'posts/' . $row['post_id'];

            foreach (['author_id' => 99999999, 'tag_ids' => [99999999]] as $field => $value) {
                try {
                    $this->call('post', 'PUT', $path, ['post' => ['title' => 'Changed', $field => $value]]);
                    self::fail('A missing reference must fail.');
                } catch (InputException $e) {
                    self::assertStringNotContainsString('SQLSTATE', $e->getMessage());
                    self::assertSame($row, $this->call('post', 'GET', $path));
                }
            }
        } finally {
            if (isset($path)) {
                $this->call('post', 'DELETE', $path);
            }
            $this->call('tag', 'DELETE', 'tags/' . $tag['tag_id']);
        }
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>|bool
     */
    private function call(string $entity, string $method, string $path, array $body = []): array|bool
    {
        $request = $this->objectManager->create(Request::class);
        $request->setMethod($method);
        $request->setPathInfo('/V1/blog/' . $path);
        $route = $this->objectManager->get(Router::class)->match($request);
        self::assertSame(['MageOS_Blog::' . $entity], $route->getAclResources());

        $class = $route->getServiceClass();
        $operation = $route->getServiceMethod();
        $params = $this->objectManager->get(ServiceInputProcessor::class)->process(
            $class,
            $operation,
            $route->match($request) + $body,
        );
        $result = $this->objectManager->get($class)->$operation(...$params);

        return $this->objectManager->get(ServiceOutputProcessor::class)->process($result, $class, $operation);
    }
}
