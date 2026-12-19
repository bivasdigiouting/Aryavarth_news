<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Share;
use App\Support\ArticleAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArticleShareController extends Controller
{
    public function redirect(
        Request $request,
        Article $article,
        string $platform,
        ArticleAnalytics $analytics,
    ): RedirectResponse {
        abort_unless($article->isPublished(), 404);

        $shareUrl = $article->getCanonicalUrl();
        $shareTargets = [
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($shareUrl),
            'twitter' => 'https://twitter.com/intent/tweet?url='.rawurlencode($shareUrl).'&text='.rawurlencode($article->title),
            'whatsapp' => 'https://api.whatsapp.com/send?text='.rawurlencode($article->title.' '.$shareUrl),
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($shareUrl),
            'email' => 'mailto:?subject='.rawurlencode($article->title).'&body='.rawurlencode($shareUrl),
        ];

        abort_unless(isset($shareTargets[$platform]), 404);

        if (! $analytics->isBot((string) $request->userAgent())) {
            Share::query()->create([
                'article_id' => $article->getKey(),
                'user_id' => $request->user('web')?->getAuthIdentifier(),
                'platform' => $platform,
            ]);
            $article->increment('share_count');
        }

        return redirect()->away($shareTargets[$platform]);
    }
}
