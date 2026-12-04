<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => '雑記']);
        $this->post = Post::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => '元のタイトル',
            'content' => '元の本文',
        ]);
    }

    public function test_編集画面に本文の残り文字数が出る(): void
    {
        // 元の本文「元の本文」は4文字なので残り136字
        $this->actingAs($this->user)
            ->get(route('posts.edit', $this->post))
            ->assertOk()
            ->assertSee('残り 136 字');
    }

    public function test_本文が140文字なら更新できる(): void
    {
        $content = str_repeat('あ', 140);

        $response = $this->actingAs($this->user)->put(route('posts.update', $this->post), [
            'title' => '新しいタイトル',
            'content' => $content,
            'category_id' => $this->category->id,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('posts.index'));
        $this->assertSame($content, $this->post->fresh()->content);
    }

    public function test_本文が141文字ならエラーになり更新されない(): void
    {
        $response = $this->actingAs($this->user)->put(route('posts.update', $this->post), [
            'title' => '新しいタイトル',
            'content' => str_repeat('あ', 141),
            'category_id' => $this->category->id,
        ]);

        $response->assertSessionHasErrors(['content' => '本文は140文字以内で入力してください']);
        $this->assertSame('元の本文', $this->post->fresh()->content);
    }

    public function test_改行は1文字と数える(): void
    {
        // 「あ」138文字 + 改行2つ = 140文字。\r\n を2文字と数えると142文字になってしまう
        $content = str_repeat('あ', 46)."\r\n".str_repeat('あ', 46)."\r\n".str_repeat('あ', 46);

        $response = $this->actingAs($this->user)->put(route('posts.update', $this->post), [
            'title' => '新しいタイトル',
            'content' => $content,
            'category_id' => $this->category->id,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(str_replace("\r\n", "\n", $content), $this->post->fresh()->content);
    }
}
