<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// ✅ BACKWARD COMPATIBILITY for PHP < 8
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $length = strlen($needle);
        if ($length === 0) return true;
        return (substr($haystack, -$length) === $needle);
    }
}

$landingDir  = __DIR__ . '/../landing/';
$error       = null;
$success     = null;
$fileName    = '';
$fileContent = '';
$modeParam   = baby_katha_array_string($_GET, 'mode');
$mode        = in_array($modeParam, ['create', 'edit'], true) ? $modeParam : 'create';   // create | edit
$pageTitle   = ($mode === 'edit') ? 'Edit Landing Page' : 'Create New Landing Page';

// ✅ Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fileName    = baby_katha_array_string($_POST, 'filename');
    $fileContent = baby_katha_array_string($_POST, 'content', '', false);

    $fileName = basename($fileName);
    if (empty($fileName)) {
        $error = "⚠️ File name cannot be empty.";
    } else {
        if (!str_ends_with($fileName, '.php')) {
            $fileName .= '.php';
        }

        $filePath = $landingDir . $fileName;
        if (file_put_contents($filePath, $fileContent) !== false) {
            $success = 'Landing page saved successfully.';
            $mode = 'edit';
            $pageTitle = "Edit Landing Page: " . htmlspecialchars($fileName);
        } else {
            $error = "Could not save the file. Please check folder permissions.";
        }
    }
}

// ✅ Edit mode → load file
if ($mode === 'edit' && isset($_GET['page'])) {
    $pageParam = baby_katha_array_string($_GET, 'page');
    if ($pageParam === '') {
        header('Location: landing_pages.php');
        exit;
    }

    $fileName = basename($pageParam);
    $filePath = $landingDir . $fileName;

    if (file_exists($filePath) && is_readable($filePath)) {
        $fileContent = file_get_contents($filePath);
        $pageTitle   = "Edit Landing Page: " . htmlspecialchars($fileName);
    } else {
        header('Location: landing_pages.php');
        exit;
    }
}

// ✅ Default template (create mode)
if ($mode === 'create' && empty($fileContent)) {
    $fileContent = <<<'EOD'
<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ?");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Landing Page</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>body{font-family:'Hind Siliguri',sans-serif}</style>
</head>
<body>

<div class="container mx-auto p-8">
  <h1 class="text-4xl text-center font-bold">My Awesome Product</h1>
  <p class="text-center text-gray-600 mt-2">This is the best product ever. You should buy it now!</p>
</div>

<section id="checkout">
<?php
if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
    require __DIR__ . '/../includes/sections/checkout_section.php';
} else {
    echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
            <h2 class="text-2xl font-semibold">Checkout Not Available</h2>
            <p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p>
          </div>';
}
?>
</section>
</body>
</html>
EOD;
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1 class="text-2xl font-bold text-gray-800 mb-4"><?= $pageTitle ?></h1>

<?php if ($error): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
  <strong>Error:</strong> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>
<?php if ($success): ?>
<div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded mb-4 flex items-center justify-between">
  <span><strong>Success:</strong> <?= htmlspecialchars($success) ?></span>
  <button type="button" onclick="window.location.href='landing_pages.php'" class="text-sm font-semibold text-green-800 hover:underline">
    Close & Return
  </button>
</div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs/loader.min.js" integrity="sha512-Rek4unw7eJGTVwpnT1M5iXafXtFNK8p9CL+oRDDxStgYGC/Lv1VG5JP2m3n1R0mVAzx5vjuw0O5w4dNEpyLLcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<form method="POST" id="editor-form" action="edit_landing_page.php?mode=<?= htmlspecialchars($mode) ?>">
  <div class="bg-white p-6 rounded-xl shadow-md space-y-4">
    <div>
      <label for="filename" class="block text-sm font-medium text-gray-700">File Name</label>
      <input type="text" name="filename" id="filename"
        value="<?= htmlspecialchars($fileName) ?>"
        placeholder="e.g., book-sale-ui.php"
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono <?= $mode === 'edit' ? 'bg-gray-100' : '' ?>"
        <?= $mode === 'edit' ? 'readonly' : 'required' ?>>
      <?php if ($mode === 'edit'): ?>
        <p class="text-xs text-gray-500 mt-1">Renaming not supported. Delete and recreate for new filename.</p>
      <?php endif; ?>
    </div>

    <div>
      <label for="code-editor" class="block text-sm font-medium text-gray-700">Page Code (PHP & HTML)</label>
      <div id="code-editor" class="border rounded-md hidden" style="height:500px;width:100%;"></div>
      <textarea name="content" id="content" spellcheck="false"
        class="mt-2 w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm p-3"
        style="min-height:500px;"><?= htmlspecialchars($fileContent) ?></textarea>
      <p id="editor-fallback" class="hidden text-xs text-amber-700 mt-2">
        Advanced editor failed to load. Using basic textarea instead.
      </p>
    </div>
  </div>

  <div class="flex justify-end gap-3 mt-6">
    <button type="button" onclick="window.location.href='landing_pages.php'"
      class="bg-gray-200 text-gray-700 font-semibold px-4 py-2 rounded-lg">Close</button>
    <button type="submit" class="bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700">
      Save Page
    </button>
  </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const textarea = document.getElementById('content');
  const editorContainer = document.getElementById('code-editor');
  const fallbackNotice = document.getElementById('editor-fallback');
  const form = document.getElementById('editor-form');

  const showFallbackNotice = () => {
    if (fallbackNotice) {
      fallbackNotice.classList.remove('hidden');
    }
  };

  const hideFallbackNotice = () => {
    if (fallbackNotice) {
      fallbackNotice.classList.add('hidden');
    }
  };

  const initMonaco = () => {
    require.config({ paths: { 'vs': 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs' } });
    require(
      ['vs/editor/editor.main'],
      function () {
        const editor = monaco.editor.create(editorContainer, {
          value: textarea.value,
          language: 'php',
          theme: 'vs-dark',
          automaticLayout: true,
          fontSize: 15,
          minimap: { enabled: true },
          scrollBeyondLastLine: false,
        });

        editorContainer.classList.remove('hidden');
        textarea.classList.add('hidden');
        hideFallbackNotice();

        form.addEventListener('submit', () => {
          textarea.value = editor.getValue();
        });
      },
      function (error) {
        console.error('Monaco editor failed to load', error);
        showFallbackNotice();
      }
    );
  };

  if (typeof require === 'function') {
    initMonaco();
  } else {
    showFallbackNotice();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
