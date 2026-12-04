<?php

namespace Tests\Feature\Replies;

use App\Models\Reply;

/** テスト観点「既存機能が変わっていないこと」 */
class ExistingFeaturesTest extends ReplyTestCase
{
    public function test_投稿一覧のタイトルが詳細画面へのリンクになっている(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSee('<a href="'.route('posts.show', $this->postOfA).'">Aのポスト</a>', false)
            ->assertSee('<a href="'.route('posts.show', $this->postOfB).'">Bのポスト</a>', false);
    }

    public function test_投稿一覧の編集と削除は自分のポストにだけ出る(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.index'))
            ->assertSee(route('posts.edit', $this->postOfA), false)
            ->assertDontSee(route('posts.edit', $this->postOfB), false)
            ->assertSee('action="'.route('posts.destroy', $this->postOfA).'"', false)
            ->assertDontSee('action="'.route('posts.destroy', $this->postOfB).'"', false);
    }

    public function test_投稿一覧は新しい順のまま(): void
    {
        $this->travelTo(now()->addMinute());
        $this->createPost($this->userA, 'いちばん新しいポスト', '本文');
        $this->travelBack();

        $this->actingAs($this->userA)
            ->get(route('posts.index'))
            ->assertSeeInOrder(['いちばん新しいポスト', 'Aのポスト']);
    }

    public function test_他人のポストの編集と削除は今までどおり403(): void
    {
        $this->actingAs($this->userA)->get(route('posts.edit', $this->postOfB))->assertForbidden();
        $this->actingAs($this->userA)->delete(route('posts.destroy', $this->postOfB))->assertForbidden();

        $this->assertModelExists($this->postOfB);
    }

    public function test_リプライが付いたポストを削除するとリプライも消えて一覧へ戻る(): void
    {
        $replyByA = $this->createReply($this->postOfA, $this->userA, '自分で返信');
        $replyByB = $this->createReply($this->postOfA, $this->userB, 'Bから返信');
        $otherReply = $this->createReply($this->postOfB, $this->userA, 'Bのポストへの返信');

        $this->actingAs($this->userA)
            ->delete(route('posts.destroy', $this->postOfA))
            ->assertRedirect(route('posts.index'));

        $this->assertModelMissing($this->postOfA);
        $this->assertModelMissing($replyByA);
        $this->assertModelMissing($replyByB);
        $this->assertModelExists($otherReply);
        $this->assertSame(1, Reply::count());
    }
}
