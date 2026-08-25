<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contestant;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContestantController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number' => ['required', 'integer', 'min:1', 'unique:contestants,number,NULL,id,event_id,'.$event->id],
            'avatar_url' => ['nullable', 'string', 'max:2048'],
            'avatar_focal_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'avatar_focal_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'metadata' => ['nullable', 'array'],
        ]);

        $validated['avatar_url'] = $this->normalizeAvatarUrl($validated['avatar_url'] ?? null);

        $event->contestants()->create($validated);

        return back();
    }

    public function update(Request $request, Event $event, Contestant $contestant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'number' => ['sometimes', 'integer', 'min:1', 'unique:contestants,number,'.$contestant->id.',id,event_id,'.$event->id],
            'avatar_url' => ['nullable', 'string', 'max:2048'],
            'avatar_focal_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'avatar_focal_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'metadata' => ['nullable', 'array'],
        ]);

        if (array_key_exists('avatar_url', $validated)) {
            $validated['avatar_url'] = $this->normalizeAvatarUrl($validated['avatar_url']);

            // A focal point only makes sense paired with the photo it was
            // computed from — if the URL changes without a fresh focal
            // point accompanying it, drop the stale one rather than apply
            // yesterday's face position to a different image.
            if (! array_key_exists('avatar_focal_x', $validated)) {
                $validated['avatar_focal_x'] = null;
                $validated['avatar_focal_y'] = null;
            }
        }

        $contestant->update($validated);

        return back();
    }

    /**
     * Google Drive's "Copy link" share URL renders an HTML preview page, not
     * raw image bytes — unusable as an <img src>. Rewrite it to the direct
     * file-serving host so pasting a normal share link just works.
     */
    private function normalizeAvatarUrl(?string $url): ?string
    {
        if (! $url) {
            return $url;
        }

        if (! str_contains($url, 'drive.google.com')) {
            return $url;
        }

        if (preg_match('#/file/d/([a-zA-Z0-9_-]+)#', $url, $matches)
            || preg_match('#[?&]id=([a-zA-Z0-9_-]+)#', $url, $matches)) {
            return "https://lh3.googleusercontent.com/d/{$matches[1]}";
        }

        return $url;
    }

    public function destroy(Event $event, Contestant $contestant): RedirectResponse
    {
        $contestant->delete();

        return back();
    }
}
