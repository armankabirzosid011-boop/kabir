<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/storage.php';

handleCors();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = trim((string) getParam('action', ''));
$db = Database::getInstance();

if ($method === 'GET') {
    $content = loadFrontPageContent($db);
    $hero = $content['siteConfig']['heroSection'] ?? defaultFrontPageConfig()['heroSection'];
    $admin = getParam('admin', '') === '1';
    if (!$admin) {
        if (($hero['published'] ?? true) !== true) errorResponse('Hero section is unpublished.', 404);
        successResponse(['hero' => $hero], 'Published hero retrieved');
    }
    requirePermission('manage_homepage_content');
    $draftStmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key='heroDraft' LIMIT 1");
    $draftStmt->execute();
    $draftRow = $draftStmt->fetchColumn();
    $draft = $draftRow ? json_decode((string) $draftRow, true) : null;
    if (!is_array($draft)) $draft = $hero;
    successResponse([
        'published' => $hero,
        'draft' => $draft,
        'versions' => [],
    ], 'Administrator hero retrieved');
}

requireMethod('POST');
$user = requirePermission('manage_homepage_content');
requireCsrfToken();
$input = getJsonInput();

if (!is_array($input)) errorResponse('A valid Hero configuration is required.', 422);
$hero = $input['hero'] ?? $input;
if (!is_array($hero)) errorResponse('A valid Hero configuration is required.', 422);

$allowed = [
    'taglineEn','taglineBn','subheadingEn','subheadingBn','heroTaglineEn','heroTaglineBn',
    'heroDescriptionEn','heroDescriptionBn','cta1Label','cta1LabelBn','cta2Label','cta2LabelBn',
    'backgroundType','primaryColor','secondaryColor','gradientDirection','backgroundImage',
    'imagePosition','imageSize','overlayOpacity','fallbackColor','headlineFontSize',
    'headlineAlignment','headlineColor','trustBadgesVisible','published',
];
$draft = [];
foreach ($allowed as $key) {
    if (array_key_exists($key, $hero)) $draft[$key] = $hero[$key];
}
if (isset($draft['overlayOpacity'])) {
    $draft['overlayOpacity'] = max(0, min(100, (int) $draft['overlayOpacity']));
}
if (isset($draft['backgroundType']) && !in_array($draft['backgroundType'], ['gradient','image','image_gradient'], true)) {
    errorResponse('Invalid Hero background type.', 422);
}
if (isset($draft['gradientDirection']) && !in_array($draft['gradientDirection'], ['horizontal','vertical','diagonal'], true)) {
    errorResponse('Invalid gradient direction.', 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $content = loadFrontPageContent($db);
    $siteConfig = $content['siteConfig'];
    $current = $siteConfig['heroSection'] ?? defaultFrontPageConfig()['heroSection'];

    if ($action === 'save_draft' || $action === '') {
        $draftConfig = mergeFrontPageContent($current, $draft);
        saveFrontPageSetting($db, 'heroDraft', $draftConfig, (int) ($user['id'] ?? 0));
        logAudit((int) $user['id'], null, 'save_draft', 'hero_section', null, $draftConfig);
        $db->commit();
        successResponse(['hero' => $draftConfig], 'Hero draft saved');
    }

    if ($action === 'publish') {
        $published = mergeFrontPageContent($current, $draft);
        $published['published'] = true;
        saveFrontPageSetting($db, 'siteConfig', mergeFrontPageContent($siteConfig, ['heroSection' => $published]), (int) ($user['id'] ?? 0));
        logAudit((int) $user['id'], null, 'publish', 'hero_section', $current, $published);
        $db->commit();
        successResponse(['hero' => $published], 'Hero published');
    }

    if ($action === 'unpublish') {
        $unpublished = mergeFrontPageContent($current, ['published' => false]);
        saveFrontPageSetting($db, 'siteConfig', mergeFrontPageContent($siteConfig, ['heroSection' => $unpublished]), (int) ($user['id'] ?? 0));
        logAudit((int) $user['id'], null, 'unpublish', 'hero_section', $current, $unpublished);
        $db->commit();
        successResponse(['hero' => $unpublished], 'Hero unpublished');
    }

    if ($action === 'reset') {
        $defaults = defaultFrontPageConfig()['heroSection'];
        saveFrontPageSetting($db, 'siteConfig', mergeFrontPageContent($siteConfig, ['heroSection' => $defaults]), (int) ($user['id'] ?? 0));
        logAudit((int) $user['id'], null, 'reset', 'hero_section', $current, $defaults);
        $db->commit();
        successResponse(['hero' => $defaults], 'Hero reset to default');
    }
    errorResponse('Unknown Hero action.', 400);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Hero section operation failed: ' . $e->getMessage());
    errorResponse('Could not update Hero section.', 500);
}
