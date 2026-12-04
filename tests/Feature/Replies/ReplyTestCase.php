<?php

namespace Tests\Feature\Replies;

use App\Models\Category;
use App\Models\Post;
use App\Models\Reply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * リプライ機能のテストで使う共通の準備。
 * シーダーと同じく User A / User B の2人と、それぞれのポストを1件ずつ用意する。
 */
abstract class ReplyTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $userA;

    protected User $userB;

    protected Category $category;

    protected Post $postOfA;

    protected Post $postOfB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create(['name' => 'はるか']);
        $this->userB = User::factory()->create(['name' => 'だいち']);
        $this->category = Category::create(['name' => '雑記']);
        $this->postOfA = $this->createPost($this->userA, 'Aのポスト', 'Aの本文です');
        $this->postOfB = $this->createPost($this->userB, 'Bのポスト', 'Bの本文です');
    }

    protected function createPost(User $user, string $title, string $content): Post
    {
        return Post::create([
            'user_id' => $user->id,
            'category_id' => $this->category->id,
            'title' => $title,
            'content' => $content,
        ]);
    }

    protected function createReply(Post $post, User $user, string $content): Reply
    {
        return Reply::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'content' => $content,
        ]);
    }
}
