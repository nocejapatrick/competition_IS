// Mirrors App\Http\Controllers\Admin\ContestantController::normalizeAvatarUrl.
// Needed client-side too: face detection has to run against the actual
// direct-view image URL, not the raw Drive share link (which serves an
// HTML preview page, not image bytes).
export function normalizeAvatarUrl(url) {
    if (!url) return url;
    if (!url.includes('drive.google.com')) return url;

    const fileMatch = url.match(/\/file\/d\/([a-zA-Z0-9_-]+)/);
    if (fileMatch) return `https://lh3.googleusercontent.com/d/${fileMatch[1]}`;

    const idMatch = url.match(/[?&]id=([a-zA-Z0-9_-]+)/);
    if (idMatch) return `https://lh3.googleusercontent.com/d/${idMatch[1]}`;

    return url;
}
