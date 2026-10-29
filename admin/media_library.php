<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$searchTerm = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT id, filename, filepath, created_at FROM media WHERE filetype LIKE :type';
$params = ['type' => 'image/%'];

if ($searchTerm !== '') {
    $sql .= ' AND filename LIKE :term';
    $params['term'] = '%' . $searchTerm . '%';
}

$sql .= ' ORDER BY created_at DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$baseUrl = rtrim(BASE_URL, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Media Library &bull; Image Picker</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .media-card { cursor: pointer; transition: transform .2s ease, box-shadow .2s ease; }
        .media-card:hover { transform: translateY(-4px); box-shadow: 0 15px 35px rgba(15, 23, 42, 0.15); }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">
    <div class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        <header class="space-y-1">
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-400">Media Library</p>
            <h1 class="text-2xl font-semibold text-slate-900">Select an Image</h1>
            <p class="text-sm text-slate-500">Double-click any image to send it back to the Visual Builder.</p>
        </header>

        <form method="get" class="flex gap-3" role="search">
            <label for="mediaLibrarySearch" class="sr-only">Search by filename</label>
            <input
                type="text"
                id="mediaLibrarySearch"
                name="q"
                value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Search by filename"
                autocomplete="off"
                aria-label="Search by filename"
                class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none"
            >
            <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-500">Search</button>
        </form>

        <?php if (empty($images)): ?>
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-500">
                No images found. Upload assets first via the main Media Center.
            </div>
        <?php else: ?>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($images as $image): ?>
                    <?php
                        $relativePath = ltrim((string)$image['filepath'], '/');
                        $imageUrl = $relativePath !== '' ? $baseUrl . '/' . $relativePath : '';
                        if ($imageUrl === '') {
                            continue;
                        }
                    ?>
                    <article
                        class="media-card rounded-2xl border border-slate-200 bg-white overflow-hidden"
                        data-image-url="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                        <div class="aspect-video bg-slate-100">
                            <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($image['filename'], ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23f1f5f9\'/><text x=\'50%25\' y=\'50%25\' font-size=\'10\' fill=\'%2394a3b8\' text-anchor=\'middle\' dominant-baseline=\'middle\'>No Image</text></svg>';" class="h-full w-full object-cover">
                        </div>
                        <div class="px-4 py-3">
                            <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($image['filename'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars((string)$image['created_at'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const cards = document.querySelectorAll('.media-card');

        function sendImageToParent(url) {
            if (!url) return;

            try {
                if (window.opener && typeof window.opener.postMessage === 'function') {
                    window.opener.postMessage({ type: 'media-image-selected', url }, '*');
                } else if (window.opener && typeof window.opener.updateImageSrc === 'function') {
                    window.opener.updateImageSrc(url);
                }
            } catch (error) {
                console.error('Unable to pass image back to the parent window', error);
            }
            window.close();
        }

        cards.forEach((card) => {
            card.addEventListener('dblclick', () => {
                sendImageToParent(card.dataset.imageUrl || '');
            });
            card.addEventListener('click', () => {
                card.classList.add('ring-2', 'ring-indigo-300');
                setTimeout(() => card.classList.remove('ring-2', 'ring-indigo-300'), 800);
            });
        });
    </script>
</body>
</html>
