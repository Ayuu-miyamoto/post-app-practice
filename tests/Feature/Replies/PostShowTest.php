<?php

namespace Tests\Feature\Replies;

/** テスト観点「表示」 */
class PostShowTest extends ReplyTestCase
{
    public function test_自分のポストの詳細画面を開ける(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertOk()
            ->assertSee('Aのポスト')
            ->assertSee('Aの本文です');
    }

    public function test_他人のポストの詳細画面も開ける(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfB))
            ->assertOk()
            ->assertSee('Bのポスト')
            ->assertSee('Bの本文です')
            ->assertSee('だいち');
    }

    public function test_そのポストのリプライだけが出る(): void
    {
        $this->createReply($this->postOfA, $this->userB, 'Aのポストへのリプライ');
        $this->createReply($this->postOfB, $this->userA, 'Bのポストへのリプライ');

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertSee('Aのポストへのリプライ')
            ->assertDontSee('Bのポストへのリプライ')
            ->assertSee('1件');
    }

    public function test_リプライは古い順に並ぶ(): void
    {
        // 新しいリプライを先に作り、id の順ではなく書いた日時の順で並ぶことを確かめる
        $this->travelTo(now()->subMinutes(5));
        $this->createReply($this->postOfA, $this->userB, '3番目のリプライ');
        $this->travelBack();

        $this->travelTo(now()->subMinutes(30));
        $this->createReply($this->postOfA, $this->userA, '1番目のリプライ');
        $this->travelBack();

        $this->travelTo(now()->subMinutes(10));
        $this->createReply($this->postOfA, $this->userB, '2番目のリプライ');
        $this->travelBack();

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertSeeInOrder(['1番目のリプライ', '2番目のリプライ', '3番目のリプライ']);
    }

    public function test_リプライが0件なら案内が出る(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertSee('まだリプライはありません');
    }

    public function test_リプライがあれば案内は出ない(): void
    {
        $this->createReply($this->postOfA, $this->userB, 'リプライです');

        $this->actingAs($this->userA)
            ->get(route('posts.show', $this->postOfA))
            ->assertDontSee('まだリプライはありません');
    }

    public function test_存在しないポストは404(): void
    {
        $this->actingAs($this->userA)
            ->get(route('posts.show', 9999))
            ->assertNotFound();
    }

    public function test_ログインしていないとログイン画面へ移される(): void
    {
        $this->get(route('posts.show', $this->postOfA))
            ->assertRedirect(route('login'));
    }
}
