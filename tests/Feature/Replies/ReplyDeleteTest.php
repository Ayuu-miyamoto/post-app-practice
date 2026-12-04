<?php

namespace Tests\Feature\Replies;

use App\Models\Reply;

/** テスト観点「リプライの削除」 */
class ReplyDeleteTest extends ReplyTestCase
{
    public function test_自分のリプライには削除ボタンが出る(): void
    {
        $reply = $this->createReply($this->postOfB, $this->userA, 'Aのリプライ');

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfB))
            ->assertSee(route('replies.destroy', $reply), false);
    }

    public function test_自分のリプライを消すと減り詳細画面に戻る(): void
    {
        $reply = $this->createReply($this->postOfB, $this->userA, 'Aのリプライ');

        $this->actingAs($this->userA)
            ->delete(route('replies.destroy', $reply))
            ->assertRedirect(route('posts.show', $this->postOfB));

        $this->assertModelMissing($reply);
        $this->get(route('posts.show', $this->postOfB))->assertDontSee('Aのリプライ');
    }

    public function test_他人のリプライには削除ボタンが出ない(): void
    {
        $reply = $this->createReply($this->postOfB, $this->userB, 'Bのリプライ');

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfB))
            ->assertSee('Bのリプライ')
            ->assertDontSee(route('replies.destroy', $reply), false);
    }

    public function test_他人のリプライに削除リクエストを送っても403で消えない(): void
    {
        $reply = $this->createReply($this->postOfB, $this->userB, 'Bのリプライ');

        $this->actingAs($this->userA)
            ->delete(route('replies.destroy', $reply))
            ->assertForbidden();

        $this->assertModelExists($reply);
    }

    public function test_自分のポストに付いた他人のリプライも消せない(): void
    {
        $reply = $this->createReply($this->postOfA, $this->userB, 'Aのポストへのリプライ');

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertDontSee(route('replies.destroy', $reply), false);

        $this->actingAs($this->userA)
            ->delete(route('replies.destroy', $reply))
            ->assertForbidden();

        $this->assertModelExists($reply);
    }

    public function test_ログインしていないと消せない(): void
    {
        $reply = $this->createReply($this->postOfA, $this->userA, 'Aのリプライ');

        $this->delete(route('replies.destroy', $reply))
            ->assertRedirect(route('login'));

        $this->assertSame(1, Reply::count());
    }
}
