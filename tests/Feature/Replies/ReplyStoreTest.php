<?php

namespace Tests\Feature\Replies;

use App\Models\Reply;

/** テスト観点「リプライの投稿」 */
class ReplyStoreTest extends ReplyTestCase
{
    private function postReply(string $content, $post = null)
    {
        $post ??= $this->postOfA;

        return $this->from(route('posts.show', $post))
            ->post(route('replies.store', $post), ['content' => $content]);
    }

    public function test_本文を入れて送るとリプライが増え詳細画面に戻る(): void
    {
        $response = $this->actingAs($this->userA)->postReply('自分のポストに返信');

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.show', $this->postOfA));
        $this->assertSame(1, Reply::count());
        $this->assertDatabaseHas('replies', [
            'post_id' => $this->postOfA->id,
            'user_id' => $this->userA->id,
            'content' => '自分のポストに返信',
        ]);

        $this->get(route('posts.show', $this->postOfA))->assertSee('自分のポストに返信');
    }

    public function test_他人のポストにもリプライできる(): void
    {
        $this->actingAs($this->userA)->postReply('Bさんへ', $this->postOfB)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('replies', [
            'post_id' => $this->postOfB->id,
            'user_id' => $this->userA->id,
            'content' => 'Bさんへ',
        ]);
    }

    public function test_本文が空だとエラーになり増えない(): void
    {
        $this->actingAs($this->userA)->postReply('')
            ->assertRedirect(route('posts.show', $this->postOfA))
            ->assertSessionHasErrors(['content' => '本文を入力してください']);

        $this->assertSame(0, Reply::count());
    }

    public function test_空白や改行だけの本文も空として扱う(): void
    {
        $this->actingAs($this->userA)->postReply("   \r\n  \r\n ")
            ->assertSessionHasErrors(['content' => '本文を入力してください']);

        $this->assertSame(0, Reply::count());
    }

    public function test_本文が140文字なら送れる(): void
    {
        $this->actingAs($this->userA)->postReply(str_repeat('あ', 140))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Reply::count());
    }

    public function test_本文が141文字だとエラーになり増えない(): void
    {
        $this->actingAs($this->userA)->postReply(str_repeat('あ', 141))
            ->assertSessionHasErrors(['content' => '本文は140文字以内で入力してください']);

        $this->assertSame(0, Reply::count());
    }

    public function test_改行は1文字と数える(): void
    {
        // 「あ」138文字 + 改行2つ = 140文字。\r\n を2文字と数えると142文字になってしまう
        $content = str_repeat('あ', 46)."\r\n".str_repeat('あ', 46)."\r\n".str_repeat('あ', 46);

        $this->actingAs($this->userA)->postReply($content)
            ->assertSessionHasNoErrors();

        $this->assertSame(str_replace("\r\n", "\n", $content), Reply::first()->content);
    }

    public function test_エラーで戻ったとき入れた本文が残っている(): void
    {
        $tooLong = str_repeat('い', 141);

        $this->actingAs($this->userA)
            ->from(route('posts.show', $this->postOfA))
            ->followingRedirects()
            ->post(route('replies.store', $this->postOfA), ['content' => $tooLong])
            ->assertOk()
            ->assertSee('本文は140文字以内で入力してください')
            ->assertSee($tooLong)
            ->assertSee('1 字オーバー');
    }

    public function test_ログインしていないと送れない(): void
    {
        $this->post(route('replies.store', $this->postOfA), ['content' => 'こんにちは'])
            ->assertRedirect(route('login'));

        $this->assertSame(0, Reply::count());
    }
}
