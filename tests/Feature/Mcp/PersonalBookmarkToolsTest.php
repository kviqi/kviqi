<?php

use App\Enums\ContainerType;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\AddBookmark;
use App\Mcp\Tools\Personal\ListBookmarks;
use App\Mcp\Tools\Personal\RemoveBookmark;
use App\Mcp\Tools\Personal\ReorderBookmarks;
use App\Models\Bookmark;
use App\Models\Container;

describe('add_bookmark', function (): void {
    it('bookmarks a project tab, which list_bookmarks shows after the overview', function (): void {
        $fixture = stackFixture();
        $fixture['container']->update(['type' => ContainerType::Project, 'name' => 'Website']);
        $server = PersonalServer::actingAs($fixture['admin']);
        $target = ['kind' => 'container', 'target' => $fixture['container']->public_id];

        $server->tool(AddBookmark::class, $target)->assertOk();
        $server->tool(AddBookmark::class, [...$target, 'tab' => 'files'])
            ->assertOk()
            ->assertStructuredContentPath('tab', 'files')
            ->assertStructuredContentPath('container_public_id', $fixture['container']->public_id);

        $server->tool(ListBookmarks::class, [])
            ->assertOk()
            ->assertStructuredContentPath('bookmarks.0.tab', null)
            ->assertStructuredContentPath('bookmarks.1.tab', 'files');
    });

    it('refuses a container the person cannot see, and a tab of one that is not a project', function (): void {
        $fixture = stackFixture();
        $list = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'type' => ContainerType::List, 'visibility' => 'stack']);

        PersonalServer::actingAs($fixture['member'])
            ->tool(AddBookmark::class, ['kind' => 'container', 'target' => $fixture['container']->public_id])
            ->assertHasErrors(['There is nothing you can bookmark with that id.']);
        PersonalServer::actingAs($fixture['member'])
            ->tool(AddBookmark::class, ['kind' => 'container', 'target' => $list->public_id, 'tab' => 'tasks'])
            ->assertHasErrors(['Only a project has tabs to bookmark.']);

        expect(Bookmark::query()->where('user_id', $fixture['member']->id)->exists())->toBeFalse();
    });
});

describe('remove_bookmark and reorder_bookmarks', function (): void {
    it('reorders and removes the person\'s own bookmarks', function (): void {
        $fixture = stackFixture();
        $make = fn (string $name): Container => Container::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => $name, 'visibility' => 'stack']);
        $first = Bookmark::factory()->of($fixture['member'], $make('A'))->create(['sort_order' => 0]);
        $second = Bookmark::factory()->of($fixture['member'], $make('B'))->create(['sort_order' => 1]);
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(ReorderBookmarks::class, ['bookmarks' => [$second->public_id, $first->public_id]])
            ->assertOk()
            ->assertStructuredContentPath('bookmarks.0.name', 'B')
            ->assertStructuredContentPath('bookmarks.1.name', 'A');
        $server->tool(RemoveBookmark::class, ['bookmark' => $first->public_id])->assertOk();

        expect(Bookmark::query()->whereKey($first->id)->exists())->toBeFalse();
    });

    it('does not remove someone else\'s bookmark', function (): void {
        $fixture = stackFixture();
        $bookmark = Bookmark::factory()->of($fixture['admin'], $fixture['container'])->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(RemoveBookmark::class, ['bookmark' => $bookmark->public_id])
            ->assertHasErrors(['is visible to you']);

        expect(Bookmark::query()->whereKey($bookmark->id)->exists())->toBeTrue();
    });
});
