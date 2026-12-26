<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/lib/SmtpMailer.php';

$pdo = getDB();
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function verifyPass(string $pass, array $user): bool {
    if (!empty($user['password_hash'])) {
        return password_verify($pass, $user['password_hash']);
    }
    if (!empty($user['sha256_hash'])) {
        return hash_equals($user['sha256_hash'], hash('sha256', ($user['salt'] ?? '') . $pass));
    }
    return false;
}

$flash = $_SESSION['flash'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_type']);

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $u = trim((string)($_POST['username'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? LIMIT 1");
    $stmt->execute([$u]);
    $user = $stmt->fetch();
    if ($user && verifyPass($pw, $user)) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$user['id'];
        $_SESSION['admin_user'] = $user['username'];
        header('Location: admin.php');
        exit;
    } else {
        $flash = 'Invalid username or password.';
        $flashType = 'error';
    }
}

$isLoggedIn = !empty($_SESSION['admin_id']);
$activeTab = $_GET['tab'] ?? 'projects';

// Authenticated POST Actions
if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $flash = 'Security token mismatch. Please refresh and try again.';
        $flashType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Add / Update Project
        if ($action === 'save_project') {
            $activeTab = 'projects';
            $id = (int)($_POST['id'] ?? 0);
            $imgPath = trim((string)($_POST['existing_image'] ?? ''));
            if (!empty($_FILES['project_image']['name']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['project_image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $_FILES['project_image']['size'] <= 5 * 1024 * 1024) {
                    $destRel = 'uploads/project_' . time() . '_' . random_int(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['project_image']['tmp_name'], __DIR__ . '/' . $destRel)) {
                        $imgPath = $destRel;
                    }
                }
            }
            $url = trim((string)($_POST['url'] ?? ''));
            $displayUrl = rtrim(preg_replace('#^https?://(www\.)?#i', '', $url), '/');

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE projects SET title=?, tagline=?, badge=?, type=?, url=?, display_url=?, description=?, highlights=?, tags=?, image=? WHERE id=?");
                $stmt->execute([
                    trim((string)$_POST['title']),
                    trim((string)$_POST['tagline']),
                    trim((string)$_POST['badge']),
                    trim((string)$_POST['type']),
                    $url, $displayUrl,
                    trim((string)$_POST['description']),
                    trim((string)$_POST['highlights']),
                    trim((string)$_POST['tags']),
                    $imgPath, $id
                ]);
                $flash = 'Project updated.';
            } else {
                $nextSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM projects")->fetchColumn();
                $stmt = $pdo->prepare("INSERT INTO projects (title, tagline, badge, type, url, display_url, description, highlights, tags, image, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    trim((string)$_POST['title']),
                    trim((string)$_POST['tagline']),
                    trim((string)$_POST['badge']),
                    trim((string)$_POST['type']),
                    $url, $displayUrl,
                    trim((string)$_POST['description']),
                    trim((string)$_POST['highlights']),
                    trim((string)$_POST['tags']),
                    $imgPath,
                    $nextSort
                ]);
                $flash = 'Project added.';
            }
        }

        // 2. Delete Project
        if ($action === 'delete_project') {
            $activeTab = 'projects';
            $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([(int)$_POST['id']]);
            $flash = 'Project deleted.';
        }

        // 3. Add / Update Skill Group
        if ($action === 'save_skill') {
            $activeTab = 'skills';
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("UPDATE skill_groups SET title=?, category=?, icon=?, items=? WHERE id=?")
                    ->execute([trim((string)$_POST['title']), trim((string)$_POST['category']), trim((string)$_POST['icon']) ?: 'code', trim((string)$_POST['items']), $id]);
                $flash = 'Skill group updated.';
            } else {
                $nextSkillSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM skill_groups")->fetchColumn();
                $pdo->prepare("INSERT INTO skill_groups (title, category, icon, items, sort_order) VALUES (?,?,?,?,?)")
                    ->execute([trim((string)$_POST['title']), trim((string)$_POST['category']), trim((string)$_POST['icon']) ?: 'code', trim((string)$_POST['items']), $nextSkillSort]);
                $flash = 'Skill group added.';
            }
        }

        // 4. Delete Skill Group
        if ($action === 'delete_skill') {
            $activeTab = 'skills';
            $pdo->prepare("DELETE FROM skill_groups WHERE id = ?")->execute([(int)$_POST['id']]);
            $flash = 'Skill group deleted.';
        }

        // 5. Update Profile & Specialization
        if ($action === 'save_profile') {
            $activeTab = 'profile';
            $pdo->prepare("
                UPDATE site_profile SET
                    first_name=?, last_name=?, subtitle=?, badge_text=?, bio=?,
                    location_short=?, location_full=?, phone=?, whatsapp=?, email=?,
                    facebook=?, github=?, linkedin=?
                WHERE id = 1
            ")->execute([
                trim((string)$_POST['first_name']),
                trim((string)$_POST['last_name']),
                trim((string)$_POST['subtitle']),
                trim((string)$_POST['badge_text']),
                trim((string)$_POST['bio']),
                trim((string)$_POST['location_short']),
                trim((string)$_POST['location_full']),
                trim((string)$_POST['phone']),
                preg_replace('/\D+/', '', (string)$_POST['whatsapp']),
                trim((string)$_POST['email']),
                trim((string)$_POST['facebook']),
                trim((string)$_POST['github']),
                trim((string)$_POST['linkedin'])
            ]);

            if (!empty($_POST['spec_id']) && is_array($_POST['spec_id'])) {
                $upd = $pdo->prepare("UPDATE specializations SET label=?, percent=? WHERE id=?");
                foreach ($_POST['spec_id'] as $idx => $sid) {
                    $lbl = trim((string)($_POST['spec_label'][$idx] ?? ''));
                    $pct = max(0, min(100, (int)($_POST['spec_percent'][$idx] ?? 70)));
                    if ($lbl !== '') $upd->execute([$lbl, $pct, (int)$sid]);
                }
            }
            $flash = 'Profile details updated.';
        }

        // 6. Replace Profile Photo
        if ($action === 'upload_image') {
            $activeTab = 'profile';
            if (!empty($_FILES['profile_image']['name']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $flash = 'Only JPG, PNG, or WebP images are allowed.';
                    $flashType = 'error';
                } elseif ($_FILES['profile_image']['size'] > 8 * 1024 * 1024) {
                    $flash = 'Image must be under 8 MB.';
                    $flashType = 'error';
                } else {
                    $destRel = 'uploads/profile_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], __DIR__ . '/' . $destRel)) {
                        $pdo->prepare("UPDATE site_profile SET profile_image=? WHERE id=1")->execute([$destRel]);
                        $flash = 'Profile photo replaced live!';
                    } else {
                        $flash = 'Upload failed. Check uploads/ folder permissions.';
                        $flashType = 'error';
                    }
                }
            }
        }

        // 7. Replace Resume PDF
        if ($action === 'upload_resume') {
            $activeTab = 'profile';
            if (!isset($_FILES['resume_pdf']) || $_FILES['resume_pdf']['error'] === UPLOAD_ERR_NO_FILE) {
                $flash = 'Please select a PDF file before clicking Replace Resume PDF.';
                $flashType = 'error';
            } elseif ($_FILES['resume_pdf']['error'] !== UPLOAD_ERR_OK) {
                $flash = 'Upload error (PHP code ' . (int)$_FILES['resume_pdf']['error'] . '). Try a smaller PDF under 9 MB.';
                $flashType = 'error';
            } else {
                $tmpPath = $_FILES['resume_pdf']['tmp_name'];
                $ext = strtolower(pathinfo((string)$_FILES['resume_pdf']['name'], PATHINFO_EXTENSION));
                $head = @file_get_contents($tmpPath, false, null, 0, 4);
                $isPdf = ($ext === 'pdf') || ($head === '%PDF');
                if (!$isPdf) {
                    $flash = 'Please upload a valid PDF file.';
                    $flashType = 'error';
                } elseif ($_FILES['resume_pdf']['size'] > 9 * 1024 * 1024) {
                    $flash = 'Resume PDF must be under 9 MB.';
                    $flashType = 'error';
                } else {
                    if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);
                    $origName = basename((string)$_FILES['resume_pdf']['name']);
                    $baseName = pathinfo($origName, PATHINFO_FILENAME);
                    $safeBase = preg_replace('/[^A-Za-z0-9 _\-\.]+/', '', $baseName);
                    $safeBase = trim(preg_replace('/\s+/', ' ', $safeBase), " .");
                    if ($safeBase === '') $safeBase = 'Zameer-Resume';
                    $destRel = 'uploads/' . $safeBase . '.pdf';
                    $destAbs = __DIR__ . '/' . $destRel;
                    if (file_exists($destAbs)) @unlink($destAbs);
                    if (move_uploaded_file($tmpPath, $destAbs) || @copy($tmpPath, $destAbs)) {
                        $pdo->prepare("UPDATE site_profile SET resume_file=?, resume_preview='' WHERE id=1")->execute([$destRel]);
                        $flash = 'Resume PDF updated live (' . basename($destRel) . ')!';
                    } else {
                        $flash = 'Could not save PDF to uploads/. In File Manager, set uploads/ folder permissions to 755.';
                        $flashType = 'error';
                    }
                }
            }
        }

        // 8. Inbox Actions
        if ($action === 'mark_read') {
            $activeTab = 'inquiries';
            $pdo->prepare("UPDATE inquiries SET is_read = 1 WHERE id = ?")->execute([(int)$_POST['id']]);
            $flash = 'Marked as read.';
        }
        if ($action === 'delete_inquiry') {
            $activeTab = 'inquiries';
            $pdo->prepare("DELETE FROM inquiries WHERE id = ?")->execute([(int)$_POST['id']]);
            $flash = 'Inquiry deleted.';
        }

        // 9. Save Notification Settings & Optional Test Alert
        if ($action === 'save_notifications') {
            $activeTab = 'notifications';
            $smtpHost = trim((string)($_POST['smtp_host'] ?? 'smtp.gmail.com'));
            $smtpPort = (int)($_POST['smtp_port'] ?? 587);
            $smtpUser = trim((string)($_POST['smtp_user'] ?? ''));
            $smtpPass = trim((string)($_POST['smtp_pass'] ?? ''));
            $notifyEmail = trim((string)($_POST['notify_email'] ?? ''));
            $tgToken = trim((string)($_POST['telegram_bot_token'] ?? ''));
            $tgChat  = trim((string)($_POST['telegram_chat_id'] ?? ''));
            $ntfyServer = trim((string)($_POST['ntfy_server'] ?? 'https://ntfy.sh')) ?: 'https://ntfy.sh';
            $ntfyTopic  = trim((string)($_POST['ntfy_topic'] ?? ''));
            $ntfyToken  = trim((string)($_POST['ntfy_token'] ?? ''));

            // Keep existing secrets if left blank
            $cur = $pdo->query("SELECT smtp_pass, ntfy_token FROM site_profile WHERE id = 1")->fetch() ?: [];
            if ($smtpPass === '')  $smtpPass = $cur['smtp_pass'] ?? '';
            if ($ntfyToken === '') $ntfyToken = $cur['ntfy_token'] ?? '';

            $pdo->prepare("
                UPDATE site_profile SET
                    smtp_host=?, smtp_port=?, smtp_user=?, smtp_pass=?, notify_email=?,
                    telegram_bot_token=?, telegram_chat_id=?,
                    ntfy_server=?, ntfy_topic=?, ntfy_token=?
                WHERE id = 1
            ")->execute([$smtpHost, $smtpPort, $smtpUser, $smtpPass, $notifyEmail, $tgToken, $tgChat, $ntfyServer, $ntfyTopic, $ntfyToken]);

            if (!empty($_POST['send_test'])) {
                $msgs = [];
                if ($ntfyTopic !== '') {
                    $n = Notifier::sendNtfy($ntfyServer, $ntfyTopic, 'Portfolio Test Notification', "Your instant ntfy Hire & Contact alerts are active on InfinityFree!", 'high', 'white_check_mark,rocket', $ntfyToken);
                    $msgs[] = 'ntfy: ' . $n['message'];
                    if (!$n['ok']) $flashType = 'error';
                }
                if ($smtpUser && $smtpPass && $notifyEmail) {
                    $r = Notifier::sendSmtpEmail($smtpHost, $smtpPort, $smtpUser, $smtpPass, $notifyEmail, $smtpUser, 'Portfolio Test Notification', '<p>Your InfinityFree Portfolio Gmail SMTP notifications are working!</p>');
                    $msgs[] = 'Email: ' . $r['message'];
                    if (!$r['ok']) $flashType = 'error';
                }
                if ($tgToken && $tgChat) {
                    $t = Notifier::sendTelegram($tgToken, $tgChat, "<b>Portfolio Test Alert</b>\nYour instant Hire & Contact Telegram notifications are active!");
                    $msgs[] = 'Telegram: ' . $t['message'];
                    if (!$t['ok']) $flashType = 'error';
                }
                $flash = empty($msgs) ? 'Settings saved (enter an ntfy topic, Gmail App Password, or Telegram Bot to test).' : 'Settings saved — ' . implode(' | ', $msgs);
            } else {
                $flash = 'Notification settings saved.';
            }
        }

        // 10. Change Admin Credentials
        if ($action === 'change_password') {
            $activeTab = 'security';
            $newUser = trim((string)($_POST['new_username'] ?? 'admin')) ?: 'admin';
            $newPass = (string)($_POST['new_password'] ?? '');
            if (strlen($newPass) < 6) {
                $flash = 'Password must be at least 6 characters.';
                $flashType = 'error';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE admin_users SET username=?, salt='', sha256_hash='', password_hash=? WHERE id=?")
                    ->execute([$newUser, $hash, (int)$_SESSION['admin_id']]);
                $_SESSION['admin_user'] = $newUser;
                $flash = 'Admin credentials updated successfully.';
            }
        }
    }
    $_SESSION['flash'] = $flash;
    $_SESSION['flash_type'] = $flashType;
    header('Location: admin.php?tab=' . urlencode($activeTab));
    exit;
}

$p = $isLoggedIn ? ($pdo->query("SELECT * FROM site_profile WHERE id = 1")->fetch() ?: []) : [];
$projects = $isLoggedIn ? $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, id ASC")->fetchAll() : [];
$skills = $isLoggedIn ? $pdo->query("SELECT * FROM skill_groups ORDER BY sort_order ASC, id ASC")->fetchAll() : [];
$specs = $isLoggedIn ? $pdo->query("SELECT * FROM specializations ORDER BY sort_order ASC, id ASC")->fetchAll() : [];
$inquiries = $isLoggedIn ? $pdo->query("SELECT * FROM inquiries ORDER BY id DESC")->fetchAll() : [];
$unreadCount = 0;
foreach ($inquiries as $inq) { if (empty($inq['is_read'])) $unreadCount++; }

$editProject = null;
if ($isLoggedIn && isset($_GET['edit_project'])) {
    foreach ($projects as $pr) { if ((int)$pr['id'] === (int)$_GET['edit_project']) { $editProject = $pr; break; } }
}
$editSkill = null;
if ($isLoggedIn && isset($_GET['edit_skill'])) {
    foreach ($skills as $sk) { if ((int)$sk['id'] === (int)$_GET['edit_skill']) { $editSkill = $sk; break; } }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Control Panel</title>
  <meta name="robots" content="noindex, nofollow" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Orbitron:wght@600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <style>
    body { background: #050507; color: #f4f4f5; font-family: 'Inter', sans-serif; }
    .font-display { font-family: 'Orbitron', sans-serif; }
    .neon-btn { background: linear-gradient(135deg, #ff172e, #c80019); color: #fff; box-shadow: 0 0 18px rgba(255,23,46,0.45); }
    .neon-btn:hover { filter: brightness(1.08); }
    .card { background: #0f0f15; border: 1px solid rgba(255,255,255,0.09); }
    .input { width: 100%; background: #07070b; border: 1px solid rgba(255,255,255,0.14); border-radius: 0.5rem; padding: 0.55rem 0.8rem; font-size: 0.875rem; color: #fff; }
    .input:focus { outline: none; border-color: #ff172e; }
  </style>
</head>
<body class="min-h-screen flex flex-col">

<?php if (!$isLoggedIn): ?>
  <div class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-md card rounded-2xl p-8 space-y-6 shadow-[0_0_40px_rgba(255,23,46,0.15)]">
      <div class="text-center space-y-2">
        <div class="w-12 h-12 mx-auto rounded-xl bg-[#ff172e]/20 border border-[#ff172e]/50 flex items-center justify-center">
          <i data-lucide="lock" class="w-6 h-6 text-[#ff172e]"></i>
        </div>
        <h1 class="font-display font-bold text-xl text-white uppercase">Private <span class="text-[#ff172e]">Admin</span></h1>
        <p class="text-xs text-zinc-400">Sign in to manage your portfolio database</p>
      </div>
      <?php if ($flash): ?>
        <div class="p-3 rounded-lg bg-red-500/15 border border-red-500/40 text-xs text-red-200"><?= h($flash) ?></div>
      <?php endif; ?>
      <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="login" />
        <div><label class="block text-xs font-semibold text-zinc-300 mb-1">Username</label><input name="username" type="text" required class="input" placeholder="admin" /></div>
        <div><label class="block text-xs font-semibold text-zinc-300 mb-1">Password</label><input name="password" type="password" required class="input" placeholder="Enter password" /></div>
        <button type="submit" class="neon-btn w-full py-2.5 rounded-lg text-sm font-bold uppercase tracking-wider">Sign In</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <header class="sticky top-0 z-40 border-b border-white/10 bg-[#08080c]/95 backdrop-blur">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <div class="flex items-center gap-2.5">
        <span class="w-8 h-8 rounded-lg bg-[#ff172e] flex items-center justify-center"><i data-lucide="sliders" class="w-4 h-4 text-white"></i></span>
        <span class="font-display font-bold text-sm sm:text-base text-white">ADMIN <span class="text-[#ff172e]">PANEL</span></span>
      </div>
      <div class="flex items-center gap-3">
        <a href="index.php" target="_blank" class="px-3.5 py-1.5 rounded-lg border border-white/15 text-xs font-semibold text-zinc-200 hover:border-[#ff172e] inline-flex items-center gap-1.5">
          <i data-lucide="external-link" class="w-3.5 h-3.5 text-[#ff172e]"></i> View Site
        </a>
        <a href="admin.php?logout=1" class="px-3 py-1.5 rounded-lg bg-white/5 text-xs font-semibold text-zinc-300 hover:text-white">Logout</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl w-full mx-auto px-4 py-8 space-y-6 flex-1">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div class="card rounded-xl p-4"><p class="text-xs text-zinc-400">Projects</p><p class="font-display text-2xl font-bold text-white mt-1"><?= count($projects) ?></p></div>
      <div class="card rounded-xl p-4"><p class="text-xs text-zinc-400">Skill Groups</p><p class="font-display text-2xl font-bold text-white mt-1"><?= count($skills) ?></p></div>
      <div class="card rounded-xl p-4"><p class="text-xs text-zinc-400">Unread Alerts</p><p class="font-display text-2xl font-bold text-[#ff172e] mt-1"><?= $unreadCount ?></p></div>
      <div class="card rounded-xl p-4"><p class="text-xs text-zinc-400">Total Inquiries</p><p class="font-display text-2xl font-bold text-white mt-1"><?= count($inquiries) ?></p></div>
    </div>

    <?php if ($flash): ?>
      <div class="p-4 rounded-xl border text-xs font-semibold <?= $flashType === 'error' ? 'bg-red-500/15 border-red-500/40 text-red-200' : 'bg-emerald-500/15 border-emerald-500/40 text-emerald-200' ?>">
        <?= h($flash) ?>
      </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-white/10 pb-3">
      <?php
      $tabs = [
        'projects'      => 'Projects',
        'skills'        => 'Skills',
        'profile'       => 'Profile, Photo & Resume',
        'inquiries'     => 'Hire & Contact Inbox' . ($unreadCount ? " ({$unreadCount} new)" : ''),
        'notifications' => 'Notifications',
        'security'      => 'Security'
      ];
      foreach ($tabs as $k => $lbl):
        $cls = $activeTab === $k ? 'bg-[#ff172e] text-white' : 'bg-white/5 text-zinc-300 hover:bg-white/10';
      ?>
        <a href="admin.php?tab=<?= $k ?>" class="px-4 py-2 rounded-lg text-xs font-bold transition <?= $cls ?>"><?= h($lbl) ?></a>
      <?php endforeach; ?>
    </div>

    <!-- TAB: PROJECTS -->
    <?php if ($activeTab === 'projects'): ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-4">
          <?php foreach ($projects as $pr): ?>
            <div class="card rounded-xl p-5 space-y-3">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <h3 class="font-bold text-white text-base"><?= h($pr['title']) ?></h3>
                  <a href="<?= h($pr['url']) ?>" target="_blank" class="text-xs text-[#ff5b6c] hover:underline"><?= h($pr['url']) ?></a>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <a href="admin.php?tab=projects&edit_project=<?= (int)$pr['id'] ?>" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-semibold">Edit</a>
                  <form method="POST" onsubmit="return confirm('Delete this project?')">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
                    <input type="hidden" name="action" value="delete_project" />
                    <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>" />
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-500/20 text-red-300 text-xs font-semibold">Delete</button>
                  </form>
                </div>
              </div>
              <p class="text-xs text-zinc-400"><?= h($pr['description']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="lg:col-span-5 card rounded-xl p-6 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-sm uppercase text-white"><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h2>
            <?php if ($editProject): ?><a href="admin.php?tab=projects" class="text-xs text-zinc-400">Cancel</a><?php endif; ?>
          </div>
          <form method="POST" enctype="multipart/form-data" class="space-y-3">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="action" value="save_project" />
            <input type="hidden" name="id" value="<?= (int)($editProject['id'] ?? 0) ?>" />
            <input type="hidden" name="existing_image" value="<?= h($editProject['image'] ?? '') ?>" />
            <div><label class="block text-xs text-zinc-400 mb-1">Title *</label><input name="title" required class="input" value="<?= h($editProject['title'] ?? '') ?>" /></div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">Badge</label><input name="badge" class="input" value="<?= h($editProject['badge'] ?? 'Featured Project') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">Type</label><input name="type" class="input" value="<?= h($editProject['type'] ?? 'Web App') ?>" /></div>
            </div>
            <div><label class="block text-xs text-zinc-400 mb-1">Live URL *</label><input name="url" type="url" required class="input" value="<?= h($editProject['url'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Tagline</label><input name="tagline" class="input" value="<?= h($editProject['tagline'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Description *</label><textarea name="description" rows="3" required class="input"><?= h($editProject['description'] ?? '') ?></textarea></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Highlights (one per line)</label><textarea name="highlights" rows="3" class="input"><?= h($editProject['highlights'] ?? '') ?></textarea></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Tech Tags (comma-separated)</label><input name="tags" class="input" value="<?= h($editProject['tags'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Project Image (Optional)</label><input name="project_image" type="file" accept=".jpg,.jpeg,.png,.webp" class="input text-xs" /></div>
            <button type="submit" class="neon-btn w-full py-2.5 rounded-lg text-xs font-bold uppercase"><?= $editProject ? 'Update Project' : 'Add Project' ?></button>
          </form>
        </div>
      </div>

    <!-- TAB: SKILLS -->
    <?php elseif ($activeTab === 'skills'): ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-4">
          <?php foreach ($skills as $sk): ?>
            <div class="card rounded-xl p-5 space-y-2">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <h3 class="font-bold text-white text-sm"><?= h($sk['title']) ?></h3>
                  <span class="text-[11px] text-zinc-400"><?= h($sk['category']) ?></span>
                </div>
                <div class="flex gap-2">
                  <a href="admin.php?tab=skills&edit_skill=<?= (int)$sk['id'] ?>" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-semibold">Edit</a>
                  <form method="POST" onsubmit="return confirm('Delete this skill group?')">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
                    <input type="hidden" name="action" value="delete_skill" />
                    <input type="hidden" name="id" value="<?= (int)$sk['id'] ?>" />
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-500/20 text-red-300 text-xs font-semibold">Delete</button>
                  </form>
                </div>
              </div>
              <p class="text-xs text-zinc-300"><?= h($sk['items']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="lg:col-span-5 card rounded-xl p-6 space-y-4">
          <h2 class="font-display font-bold text-sm uppercase text-white"><?= $editSkill ? 'Edit Skill Group' : 'Add Skill Group' ?></h2>
          <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="action" value="save_skill" />
            <input type="hidden" name="id" value="<?= (int)($editSkill['id'] ?? 0) ?>" />
            <div><label class="block text-xs text-zinc-400 mb-1">Group Title *</label><input name="title" required class="input" value="<?= h($editSkill['title'] ?? '') ?>" /></div>
            <div>
              <label class="block text-xs text-zinc-400 mb-1">Category</label>
              <select name="category" class="input">
                <?php foreach (['languages'=>'Languages','web-mobile'=>'Web & Mobile','db-cloud'=>'Databases & Cloud','tools'=>'Tools & Suite'] as $ck=>$cl): ?>
                  <option value="<?= $ck ?>" <?= ($editSkill['category'] ?? '') === $ck ? 'selected' : '' ?>><?= $cl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div><label class="block text-xs text-zinc-400 mb-1">Icon (Lucide name)</label><input name="icon" class="input" value="<?= h($editSkill['icon'] ?? 'code') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Skills (comma-separated) *</label><textarea name="items" rows="3" required class="input"><?= h($editSkill['items'] ?? '') ?></textarea></div>
            <button type="submit" class="neon-btn w-full py-2.5 rounded-lg text-xs font-bold uppercase"><?= $editSkill ? 'Update Skills' : 'Add Skill Group' ?></button>
          </form>
        </div>
      </div>

    <!-- TAB: PROFILE, PHOTO & RESUME -->
    <?php elseif ($activeTab === 'profile'): ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 space-y-6">
          <div class="card rounded-xl p-6 space-y-4">
            <h2 class="font-display font-bold text-sm uppercase text-white">Profile Photo</h2>
            <div class="flex items-center gap-4">
              <img src="<?= h($p['profile_image'] ?? 'uploads/profile.jpg') ?>?v=<?= time() ?>" alt="Profile" class="w-20 h-20 rounded-full object-cover object-top border-2 border-[#ff172e]" />
              <span class="text-xs text-zinc-400">JPG, PNG, or WebP (max 8 MB)</span>
            </div>
            <form method="POST" enctype="multipart/form-data" class="space-y-3">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
              <input type="hidden" name="action" value="upload_image" />
              <input type="file" name="profile_image" accept=".jpg,.jpeg,.png,.webp" required class="input text-xs" />
              <button type="submit" class="neon-btn w-full py-2 rounded-lg text-xs font-bold uppercase">Replace Profile Photo</button>
            </form>
          </div>

          <div class="card rounded-xl p-6 space-y-4">
            <h2 class="font-display font-bold text-sm uppercase text-white">Resume File (PDF)</h2>
            <p class="text-xs text-zinc-400">Current: <a href="<?= h($p['resume_file'] ?? 'uploads/Zameer-Resume.pdf') ?>" target="_blank" class="text-[#ff5b6c] underline"><?= h(basename($p['resume_file'] ?? 'Zameer-Resume.pdf')) ?></a></p>
            <form method="POST" action="admin.php?tab=profile" enctype="multipart/form-data" class="space-y-3">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
              <input type="hidden" name="action" value="upload_resume" />
              <input type="file" name="resume_pdf" accept="application/pdf,.pdf" required class="input text-xs" />
              <button type="submit" class="neon-btn w-full py-2 rounded-lg text-xs font-bold uppercase">Replace Resume PDF</button>
            </form>
          </div>
        </div>

        <div class="lg:col-span-7 card rounded-xl p-6 space-y-4">
          <h2 class="font-display font-bold text-sm uppercase text-white">Profile Details</h2>
          <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
            <input type="hidden" name="action" value="save_profile" />
            <div class="grid grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">First Name</label><input name="first_name" class="input" value="<?= h($p['first_name'] ?? '') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">Last Name</label><input name="last_name" class="input" value="<?= h($p['last_name'] ?? '') ?>" /></div>
            </div>
            <div><label class="block text-xs text-zinc-400 mb-1">Subtitle</label><input name="subtitle" class="input" value="<?= h($p['subtitle'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Badge Text</label><input name="badge_text" class="input" value="<?= h($p['badge_text'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Bio</label><textarea name="bio" rows="4" class="input"><?= h($p['bio'] ?? '') ?></textarea></div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">Phone</label><input name="phone" class="input" value="<?= h($p['phone'] ?? '') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">WhatsApp Digits</label><input name="whatsapp" class="input" value="<?= h($p['whatsapp'] ?? '') ?>" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">Email</label><input name="email" class="input" value="<?= h($p['email'] ?? '') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">Short Address</label><input name="location_short" class="input" value="<?= h($p['location_short'] ?? '') ?>" /></div>
            </div>
            <div><label class="block text-xs text-zinc-400 mb-1">Full Address</label><input name="location_full" class="input" value="<?= h($p['location_full'] ?? '') ?>" /></div>
            <div class="grid grid-cols-3 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">Facebook</label><input name="facebook" class="input" value="<?= h($p['facebook'] ?? '') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">GitHub</label><input name="github" class="input" value="<?= h($p['github'] ?? '') ?>" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">LinkedIn</label><input name="linkedin" class="input" value="<?= h($p['linkedin'] ?? '') ?>" /></div>
            </div>
            <div class="pt-2 border-t border-white/10 space-y-2">
              <p class="text-xs font-semibold text-zinc-300">Specialization Bars</p>
              <?php foreach ($specs as $sp): ?>
                <div class="grid grid-cols-3 gap-2">
                  <input type="hidden" name="spec_id[]" value="<?= (int)$sp['id'] ?>" />
                  <input name="spec_label[]" class="input col-span-2" value="<?= h($sp['label']) ?>" />
                  <input name="spec_percent[]" type="number" min="0" max="100" class="input" value="<?= (int)$sp['percent'] ?>" />
                </div>
              <?php endforeach; ?>
            </div>
            <button type="submit" class="neon-btn w-full py-2.5 rounded-lg text-xs font-bold uppercase">Save Profile</button>
          </form>
        </div>
      </div>

    <!-- TAB: INBOX -->
    <?php elseif ($activeTab === 'inquiries'): ?>
      <div class="space-y-4">
        <?php if (empty($inquiries)): ?>
          <div class="card rounded-xl p-8 text-center text-sm text-zinc-400">No hire or contact messages yet.</div>
        <?php else: foreach ($inquiries as $inq): ?>
          <div class="card rounded-xl p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 <?= empty($inq['is_read']) ? 'border-[#ff172e]/60' : '' ?>">
            <div class="space-y-1.5">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2 py-0.5 rounded text-[11px] font-bold <?= $inq['source_type'] === 'Hire' ? 'bg-[#ff172e]/20 text-[#ff5b6c]' : 'bg-blue-500/20 text-blue-300' ?>"><?= h($inq['source_type']) ?> &bull; <?= h($inq['ref_code']) ?></span>
                <?php if (empty($inq['is_read'])): ?><span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold uppercase">New</span><?php endif; ?>
                <span class="text-sm font-bold text-white"><?= h($inq['name']) ?></span>
                <span class="text-xs text-zinc-400">&lt;<?= h($inq['email']) ?>&gt;</span>
                <span class="text-[11px] text-zinc-500"><?= h($inq['created_at']) ?></span>
              </div>
              <p class="text-xs text-zinc-400">
                <?= $inq['engagement_type'] ? 'Type: ' . h($inq['engagement_type']) . ' ' : '' ?>
                <?= $inq['budget'] ? '• Budget: ' . h($inq['budget']) . ' ' : '' ?>
                <?= $inq['timeline'] ? '• Timeline: ' . h($inq['timeline']) . ' ' : '' ?>
                <?= $inq['phone'] ? '• Phone: ' . h($inq['phone']) : '' ?>
              </p>
              <p class="text-sm text-zinc-200 pt-1"><?= nl2br(h($inq['message'])) ?></p>
              <p class="text-[11px] text-zinc-500 pt-1">Alert status: <?= h($inq['notify_status']) ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <a href="mailto:<?= h($inq['email']) ?>?subject=Re:%20<?= urlencode($inq['ref_code']) ?>" class="px-3 py-1.5 rounded-lg bg-white/10 text-xs font-semibold">Reply</a>
              <?php if (empty($inq['is_read'])): ?>
                <form method="POST">
                  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
                  <input type="hidden" name="action" value="mark_read" />
                  <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>" />
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-500/20 text-emerald-300 text-xs font-semibold">Mark Read</button>
                </form>
              <?php endif; ?>
              <form method="POST" onsubmit="return confirm('Delete this message?')">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
                <input type="hidden" name="action" value="delete_inquiry" />
                <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>" />
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-500/20 text-red-300 text-xs font-semibold">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>

    <!-- TAB: NOTIFICATIONS -->
    <?php elseif ($activeTab === 'notifications'): ?>
      <div class="max-w-2xl card rounded-xl p-6 space-y-5">
        <div>
          <h2 class="font-display font-bold text-sm uppercase text-white">Instant Hire &amp; Contact Notifications</h2>
          <p class="text-xs text-zinc-400 mt-1">Get instant phone alerts via <strong>ntfy.sh</strong> (fastest setup — no passwords needed), plus optional Gmail SMTP (Port 587) or Telegram.</p>
        </div>
        <form method="POST" class="space-y-5">
          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
          <input type="hidden" name="action" value="save_notifications" />

          <!-- Primary: ntfy Push Notifications -->
          <div class="p-4 rounded-xl bg-[#ff172e]/10 border border-[#ff172e]/35 space-y-3">
            <div class="flex items-center justify-between">
              <p class="text-xs font-bold uppercase tracking-wider text-white">ntfy Push Notifications (Recommended)</p>
              <span class="px-2 py-0.5 rounded bg-[#ff172e]/20 text-[#ff5b6c] text-[10px] font-bold">Instant Phone Alert</span>
            </div>
            <p class="text-[11px] text-zinc-300">Install the free <strong>ntfy</strong> app on Android/iOS, subscribe to a unique secret topic name, and enter that exact topic below.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">ntfy Server URL</label><input name="ntfy_server" class="input" value="<?= h($p['ntfy_server'] ?? 'https://ntfy.sh') ?>" placeholder="https://ntfy.sh" /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">Your Private ntfy Topic *</label><input name="ntfy_topic" class="input" value="<?= h($p['ntfy_topic'] ?? '') ?>" placeholder="e.g. zameer-hire-alerts-9821" /></div>
            </div>
            <div><label class="block text-xs text-zinc-400 mb-1">Access Token (Optional — only if using a protected ntfy topic)</label><input name="ntfy_token" type="password" class="input" placeholder="<?= !empty($p['ntfy_token']) ? 'Saved (leave blank to keep)' : 'Optional tk_...' ?>" /></div>
          </div>

          <p class="text-xs font-bold text-zinc-300 pt-1">Optional Backup: Gmail SMTP (Port 587)</p>
          <div class="grid grid-cols-3 gap-3">
            <div class="col-span-2"><label class="block text-xs text-zinc-400 mb-1">SMTP Host</label><input name="smtp_host" class="input" value="<?= h($p['smtp_host'] ?? 'smtp.gmail.com') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">SMTP Port</label><input name="smtp_port" type="number" class="input" value="<?= (int)($p['smtp_port'] ?? 587) ?>" /></div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label class="block text-xs text-zinc-400 mb-1">Gmail Address (SMTP User)</label><input name="smtp_user" type="email" class="input" value="<?= h($p['smtp_user'] ?? '') ?>" /></div>
            <div><label class="block text-xs text-zinc-400 mb-1">Gmail 16-Char App Password</label><input name="smtp_pass" type="password" class="input" placeholder="<?= !empty($p['smtp_pass']) ? 'Saved (leave blank to keep)' : 'xxxx xxxx xxxx xxxx' ?>" /></div>
          </div>
          <div><label class="block text-xs text-zinc-400 mb-1">Receive Notifications At (Email)</label><input name="notify_email" type="email" class="input" value="<?= h($p['notify_email'] ?? '') ?>" /></div>
          <div class="pt-3 border-t border-white/10 space-y-3">
            <p class="text-xs font-bold text-zinc-300">Optional: Instant Telegram Mobile Push Alerts</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div><label class="block text-xs text-zinc-400 mb-1">Telegram Bot Token</label><input name="telegram_bot_token" class="input" value="<?= h($p['telegram_bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF..." /></div>
              <div><label class="block text-xs text-zinc-400 mb-1">Telegram Chat ID</label><input name="telegram_chat_id" class="input" value="<?= h($p['telegram_chat_id'] ?? '') ?>" placeholder="e.g. 987654321" /></div>
            </div>
          </div>
          <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="neon-btn px-5 py-2.5 rounded-lg text-xs font-bold uppercase">Save Settings</button>
            <button type="submit" name="send_test" value="1" class="px-5 py-2.5 rounded-lg bg-white/10 border border-[#ff172e]/50 text-xs font-bold text-white hover:bg-[#ff172e]/20">Save &amp; Send Test Alert</button>
          </div>
        </form>
      </div>

    <!-- TAB: SECURITY -->
    <?php elseif ($activeTab === 'security'): ?>
      <div class="max-w-md card rounded-xl p-6 space-y-4">
        <h2 class="font-display font-bold text-sm uppercase text-white">Change Admin Credentials</h2>
        <form method="POST" class="space-y-3">
          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>" />
          <input type="hidden" name="action" value="change_password" />
          <div><label class="block text-xs text-zinc-400 mb-1">Username</label><input name="new_username" required class="input" value="<?= h($_SESSION['admin_user'] ?? 'admin') ?>" /></div>
          <div><label class="block text-xs text-zinc-400 mb-1">New Password (min 6 chars)</label><input name="new_password" type="password" minlength="6" required class="input" placeholder="Enter strong new password" /></div>
          <button type="submit" class="neon-btn w-full py-2.5 rounded-lg text-xs font-bold uppercase">Update Credentials</button>
        </form>
      </div>
    <?php endif; ?>
  </main>
<?php endif; ?>
<script>if (window.lucide) window.lucide.createIcons();</script>
</body>
</html>
