<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::with(['user', 'category'])->latest()->get();

        return view('posts.index', compact('posts'));
    }

    public function show(Post $post)
    {
        // リプライは古い順（同じ時刻なら作った順）に並べる
        $post->load([
            'user',
            'category',
            'replies' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
            'replies.user',
        ]);

        return view('posts.show', compact('post'));
    }

    public function edit(Post $post)
    {
        $this->authorize('update', $post);

        $categories = Category::orderBy('id')->get();

        return view('posts.edit', compact('post', 'categories'));
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        // ブラウザは textarea の改行を \r\n で送ってくる。画面の残り文字数と同じく改行を1文字と数えるため、\n にそろえてからチェックする
        if (is_string($request->input('content'))) {
            $request->merge(['content' => str_replace("\r\n", "\n", $request->input('content'))]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:'.Post::CONTENT_MAX_LENGTH,
            'category_id' => 'required|exists:categories,id',
        ], [
            'content.max' => '本文は'.Post::CONTENT_MAX_LENGTH.'文字以内で入力してください',
        ]);

        $post->update($validated);

        return redirect()->route('posts.index');
    }

    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $post->delete();

        return redirect()->route('posts.index');
    }
}
