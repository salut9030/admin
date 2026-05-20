<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. CONFIGURATION DE LA BASE DE DONNÉES
$host    = 'sql205.byethost8.com';
$db      = 'b8_38555197_n8n';
$user    = 'b8_38555197';
$pass    = 'soheyB25102013';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// 2. VARIABLES GLOBALES DU SITE
$site_name = "GazaIntel";

// 3. INITIALISATION DU JETON CSRF S'IL N'EXISTE PAS
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 4. FONCTION DE VÉROUILLAGE ET D'ACCÈS
function check_admin_access() {
    if (!isset($_SESSION['logged']) || $_SESSION['logged'] !== true) {
        // Si une tentative de connexion est soumise
        if (isset($_POST['login']) && isset($_POST['p']) && $_POST['p'] === "soheyB25102013") { // Remplace par ton mot de passe admin global si différent
            $_SESSION['logged'] = true;
            header("Location: admin.php");
            exit;
        }
        return false; // L'utilisateur n'est pas connecté
    }
    return true; // L'utilisateur est connecté
}

// Gestion de la déconnexion
if (isset($_GET['logout'])) {
    unset($_SESSION['logged']);
    session_destroy();
    header("Location: admin.php");
    exit;
}

/**
 * LOGIQUE D'ENVOI D'EMAIL
 */
function sendCustomEmail($to, $subject, $content, $site_name) {
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: $site_name <noreply@gazaintel.ps>\r\n";
    
    $template = "
    <html><body style='background:#f1f5f9;padding:20px;font-family:sans-serif;'>
        <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.1);'>
            <div style='background:#000;padding:30px;text-align:center;'><h1 style='color:#fff;margin:0;'>GAZA<span style='color:#ef4444;'>INTEL</span></h1></div>
            <div style='padding:40px;color:#1e293b;'>$content</div>
            <div style='background:#f8fafc;padding:20px;text-align:center;font-size:12px;color:#94a3b8;'>© 2026 $site_name - Information Indépendante</div>
        </div>
    </body></html>";
    return @mail($to, $subject, $template, $headers);
}

// Vérification de l'authentification
$is_authenticated = check_admin_access();

if (!$is_authenticated):
    // ------------------------------------------------------------------
    // AFFICHAGE DU FORMULAIRE DE CONNEXION (SI NON CONNECTÉ)
    // ------------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion | GazaIntel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-slate-100 dark:bg-black flex items-center justify-center h-screen px-4 transition-colors duration-300">
    <form method="POST" class="bg-white dark:bg-zinc-900 p-10 rounded-[2.5rem] w-full max-w-sm border border-slate-200 dark:border-zinc-800 shadow-2xl transition-colors duration-300">
        <h1 class="text-slate-900 dark:text-white text-3xl font-black mb-8 text-center italic tracking-tighter">GAZA<span class="text-red-600">INTEL</span></h1>
        <input type="password" name="p" placeholder="Clé d'accès" class="w-full p-4 bg-slate-50 dark:bg-black border border-slate-300 dark:border-zinc-700 rounded-2xl text-slate-900 dark:text-white mb-6 text-center focus:border-red-600 dark:focus:border-red-600 outline-none transition-all" required>
        <button name="login" class="w-full bg-red-600 text-white font-black p-4 rounded-2xl hover:bg-slate-900 dark:hover:bg-white dark:hover:text-black transition-all uppercase tracking-widest text-xs">Ouvrir le Terminal</button>
    </form>
</body>
</html>
<?php 
exit; 
else:
    // ------------------------------------------------------------------
    // TRAITEMENT DES ACTIONS (UNIQUEMENT SI CONNECTÉ)
    // ------------------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token'])) {
        die("Action non autorisée (CSRF Invalid)");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['delete_sub']) || isset($_GET['delete_stat']) || isset($_GET['purge_stats']) || isset($_GET['delete_affiliate']))) {
        if (!isset($_GET['csrf']) || $_GET['csrf'] !== $_SESSION['csrf_token']) {
            die("Action non autorisée (CSRF Invalid)");
        }
    }

    // 1. Envoyer une campagne à tout le monde
    if (isset($_POST['send_broadcast'])) {
        $subs = $pdo->query("SELECT email FROM newsletter")->fetchAll();
        foreach ($subs as $sub) {
            sendCustomEmail($sub['email'], $_POST['mail_subject'], nl2br($_POST['mail_body']), $site_name);
        }
        header("Location: admin.php?msg=" . urlencode("Campagne envoyée")); exit;
    }

    // 2. Supprimer un inscrit newsletter
    if (isset($_GET['delete_sub'])) {
        $pdo->prepare("DELETE FROM newsletter WHERE id = ?")->execute([$_GET['delete_sub']]);
        header("Location: admin.php?msg=" . urlencode("Inscrit supprimé")); exit;
    }

    // 3. Supprimer une ligne de statistique précise
    if (isset($_GET['delete_stat'])) {
        $pdo->prepare("DELETE FROM visit_stats WHERE id = ?")->execute([$_GET['delete_stat']]);
        header("Location: admin.php?msg=" . urlencode("Statistique supprimée")); exit;
    }

    // 4. Purger toutes les stats de visite
    if (isset($_GET['purge_stats'])) {
        $pdo->query("DELETE FROM visit_stats");
        header("Location: admin.php?msg=" . urlencode("Stats purgées")); exit;
    }

    // 5. Sauvegarder Réglages Sécurité
    if (isset($_POST['save_settings'])) {
        $pdo->beginTransaction();
        $stmt1 = $pdo->prepare("INSERT INTO site_settings (name, value) VALUES ('security_mode', :mode) ON DUPLICATE KEY UPDATE value = :mode");
        $stmt1->execute(['mode' => $_POST['security_mode']]);
        
        $stmt2 = $pdo->prepare("INSERT INTO site_settings (name, value) VALUES ('security_duration', :duration) ON DUPLICATE KEY UPDATE value = :duration");
        $stmt2->execute(['duration' => $_POST['security_duration']]);
        $pdo->commit();
        header("Location: admin.php?msg=" . urlencode("Configuration mise à jour")); exit;
    }

    // 6. Ajouter un affilié Discord
    if (isset($_POST['add_affiliate'])) {
        $aff_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['affiliate_id']);
        $server_name = $_POST['server_name'];
        $percentage = floatval($_POST['commission_percentage']);

        if (!empty($aff_id) && !empty($server_name)) {
            $stmt = $pdo->prepare("INSERT INTO affiliates (affiliate_id, server_name, commission_percentage) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE server_name = VALUES(server_name), commission_percentage = VALUES(commission_percentage)");
            $stmt->execute([$aff_id, $server_name, $percentage]);
            header("Location: admin.php?msg=" . urlencode("Affilié ajouté/modifié")); exit;
        }
    }

    // 7. Supprimer un affilié
    if (isset($_GET['delete_affiliate'])) {
        $target_id = $_GET['delete_affiliate'];
        $pdo->prepare("DELETE FROM affiliates WHERE affiliate_id = ?")->execute([$target_id]);
        $pdo->prepare("DELETE FROM affiliate_earnings WHERE affiliate_id = ?")->execute([$target_id]);
        header("Location: admin.php?msg=" . urlencode("Affilié supprimé")); exit;
    }

    /**
     * RÉCUPÉRATION DES DONNÉES (Uniquement si connecté)
     */
    $subs = $pdo->query("SELECT * FROM newsletter ORDER BY created_at DESC")->fetchAll();
    $visits = $pdo->query("SELECT * FROM visit_stats ORDER BY created_at DESC")->fetchAll();
    $total_subs = $pdo->query("SELECT COUNT(*) FROM newsletter")->fetchColumn();
    $geo_stats = $pdo->query("SELECT country as label, COUNT(*) as value FROM visit_stats GROUP BY country ORDER BY value DESC LIMIT 5")->fetchAll();

    $affiliate_stats = $pdo->query("
        SELECT a.affiliate_id, a.server_name, a.commission_percentage, 
               IFNULL(SUM(e.amount_donated), 0) as total_donated, 
               IFNULL(SUM(e.commission_earned), 0) as total_commission, 
               COUNT(e.id) as total_dons 
        FROM affiliates a
        LEFT JOIN affiliate_earnings e ON a.affiliate_id = e.affiliate_id
        GROUP BY a.affiliate_id 
        ORDER BY total_commission DESC
    ")->fetchAll();

    $settings_query = $pdo->query("SELECT name, value FROM site_settings");
    $set = $settings_query ? $settings_query->fetchAll(PDO::FETCH_KEY_PAIR) : [];

    // Valeurs par défaut pour le mode de sécurité si non définies en BDD
    $current_security_mode = $set['security_mode'] ?? 'standard';
    $current_security_duration = $set['security_duration'] ?? '60';

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $root_url = $protocol . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/don.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Terminal de Contrôle | GazaIntel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght=400;600;800&display=swap'); 
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-600 dark:bg-[#0a0a0a] dark:text-zinc-400 min-h-screen transition-colors duration-300">

    <div class="flex">
        <aside class="w-72 bg-white border-r border-slate-200 dark:bg-zinc-950 dark:border-zinc-900 h-screen sticky top-0 p-8 hidden lg:block transition-colors duration-300">
            <div class="text-slate-900 dark:text-white font-black text-2xl mb-12 italic tracking-tighter">GAZA<span class="text-red-600">INTEL</span></div>
            <nav class="space-y-2">
                <a href="#" class="flex items-center gap-3 p-4 bg-slate-100 text-slate-900 dark:bg-zinc-900 dark:text-white rounded-2xl font-bold transition-colors duration-300"><i data-lucide="activity" class="w-5 h-5 text-red-600"></i> Dashboard</a>
                <a href="#campaign" class="flex items-center gap-3 p-4 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-2xl transition-all"><i data-lucide="send" class="w-5 h-5"></i> Campagne Mail</a>
                <a href="#affiliates" class="flex items-center gap-3 p-4 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-2xl transition-all"><i data-lucide="award" class="w-5 h-5"></i> Affiliés Discord</a>
                <a href="#security-settings" class="flex items-center gap-3 p-4 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-2xl transition-all"><i data-lucide="shield-check" class="w-5 h-5"></i> Sécurité</a>
                <a href="#database" class="flex items-center gap-3 p-4 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-2xl transition-all"><i data-lucide="database" class="w-5 h-5"></i> Base de données</a>
                
                <button onclick="toggleTheme()" class="w-full flex items-center gap-3 p-4 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-2xl transition-all text-left text-slate-600 dark:text-zinc-400">
                    <i data-lucide="sun-moon" class="w-5 h-5 text-amber-500 dark:text-violet-400"></i> <span id="themeBtnText">Mode Sombre</span>
                </button>

                <div class="pt-20">
                    <a href="admin.php?logout=1" class="flex items-center gap-3 p-4 text-slate-400 dark:text-zinc-600 hover:text-red-500"><i data-lucide="power" class="w-5 h-5"></i> Déconnexion</a>
                </div>
            </nav>
        </aside>

        <main class="flex-1 p-6 lg:p-12">
            <header class="flex justify-between items-center mb-12">
                <div>
                    <h2 class="text-slate-900 dark:text-white text-3xl font-black tracking-tight uppercase">Centre de <span class="text-red-600">Commandement</span></h2>
                    <p class="text-sm font-bold text-slate-400 dark:text-zinc-600 uppercase tracking-widest mt-1">Données d'Analytique Intégrales</p>
                </div>
                <div class="flex gap-4">
                    <div class="bg-white dark:bg-zinc-900 px-6 py-3 rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-sm transition-colors duration-300">
                        <p class="text-[10px] uppercase font-black text-slate-400 dark:text-zinc-500">Inscrits Total</p>
                        <p class="text-slate-900 dark:text-white font-black text-xl"><?= (int)$total_subs ?></p>
                    </div>
                    <div class="bg-white dark:bg-zinc-900 px-6 py-3 rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-sm transition-colors duration-300">
                        <p class="text-[10px] uppercase font-black text-slate-400 dark:text-zinc-500">Visites Totales</p>
                        <p class="text-slate-900 dark:text-white font-black text-xl"><?= count($visits) ?></p>
                    </div>
                </div>
            </header>

            <?php if (isset($_GET['msg'])): ?>
                <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-500 p-4 rounded-2xl mb-8 font-bold text-sm">
                    <?= htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
                <div class="bg-white dark:bg-zinc-900 p-8 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 shadow-xl h-[350px] transition-colors duration-300">
                    <h3 class="text-xs font-black uppercase text-slate-400 dark:text-zinc-500 mb-6 flex items-center gap-2"><i data-lucide="globe" class="w-4 h-4 text-red-600"></i> Origine du Trafic</h3>
                    <div class="relative h-64">
                        <canvas id="geoChart"></canvas>
                    </div>
                </div>

                <div id="campaign" class="bg-white dark:bg-zinc-900 p-8 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 shadow-xl transition-colors duration-300">
                    <h3 class="text-xs font-black uppercase text-slate-400 dark:text-zinc-500 mb-6 flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4 text-red-600"></i> Envoyer une Newsletter Flash</h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="text" name="mail_subject" placeholder="Sujet de l'email" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none transition-all" required>
                        <textarea name="mail_body" placeholder="Message (HTML autorisé)..." rows="4" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none transition-all" required></textarea>
                        <button name="send_broadcast" class="w-full bg-slate-900 text-white dark:bg-white dark:text-black font-black p-4 rounded-xl hover:bg-red-600 hover:text-white dark:hover:bg-red-600 dark:hover:text-white transition-all uppercase text-xs">Diffuser à tous les membres</button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 mb-12">
                <div class="bg-white dark:bg-zinc-900 p-8 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 shadow-xl transition-colors duration-300 xl:col-span-1">
                    <h3 class="text-xs font-black uppercase text-slate-400 dark:text-zinc-500 mb-6 flex items-center gap-2"><i data-lucide="plus-circle" class="w-4 h-4 text-red-600"></i> Configurer un Affilié</h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-400 mb-2">Tag Unique de référence (ex: `serveur1` dans l'url)</label>
                            <input type="text" name="affiliate_id" placeholder="Ex: poudlard-discord" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none text-sm font-mono" required>
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-400 mb-2">Nom Réel du Partenaire Discord</label>
                            <input type="text" name="server_name" placeholder="Ex: Discord Communauté Fr" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none text-sm font-bold" required>
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-400 mb-2">Pourcentage attribué (%)</label>
                            <input type="number" step="0.5" name="commission_percentage" value="10.00" min="0" max="100" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none font-mono text-sm font-bold" required>
                        </div>
                        <button name="add_affiliate" class="w-full bg-red-600 text-white font-black p-4 rounded-xl hover:bg-slate-900 dark:hover:bg-white dark:hover:text-black transition-all uppercase text-xs">Générer le Lien Partenaire</button>
                    </form>
                </div>

                <div id="affiliates" class="bg-white dark:bg-zinc-900 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 overflow-hidden shadow-xl transition-colors duration-300 xl:col-span-2">
                    <div class="p-8 border-b border-slate-200 dark:border-zinc-800 flex justify-between items-center bg-slate-50/50 dark:bg-zinc-900/50">
                        <h3 class="text-xs font-black uppercase text-slate-800 dark:text-zinc-200 flex items-center gap-2"><i data-lucide="award" class="w-4 h-4 text-red-600"></i> Partenariats & Liens Affiliés Actifs</h3>
                    </div>
                    <div class="overflow-x-auto max-h-[380px] overflow-y-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="text-[10px] uppercase text-slate-400 dark:text-zinc-600 font-black border-b border-slate-200 dark:border-zinc-800 sticky top-0 bg-white dark:bg-zinc-900">
                                <tr>
                                    <th class="p-5">Serveur (Tag)</th>
                                    <th class="p-5">Pourcentage</th>
                                    <th class="p-5">Dons (Qté)</th>
                                    <th class="p-5">Gains Totaux</th>
                                    <th class="p-5">Commission Due</th>
                                    <th class="p-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <?php if(empty($affiliate_stats)): ?>
                                <tr>
                                    <td colspan="6" class="p-6 text-center text-slate-400">Aucun serveur affilié créé. Utilisez le formulaire de gauche.</td>
                                </tr>
                                <?php endif; ?>
                                <?php foreach($affiliate_stats as $aff): 
                                    $link = $root_url . "?ref=" . urlencode($aff['affiliate_id']);
                                ?>
                                <tr class="border-b border-slate-100 dark:border-zinc-800/50 hover:bg-slate-50 dark:hover:bg-black/40 transition-all">
                                    <td class="p-5">
                                        <div class="font-bold text-slate-900 dark:text-zinc-200"><?= htmlspecialchars($aff['server_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-xs font-mono text-slate-400">ref=<?= htmlspecialchars($aff['affiliate_id'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td class="p-5"><span class="bg-red-500/10 text-red-500 px-2.5 py-1 rounded-md font-mono font-bold text-xs"><?= htmlspecialchars($aff['commission_percentage'], ENT_QUOTES, 'UTF-8') ?> %</span></td>
                                    <td class="p-5 font-mono text-slate-500"><?= (int)$aff['total_dons'] ?> don(s)</td>
                                    <td class="p-5 text-emerald-600 dark:text-emerald-400 font-bold"><?= number_format($aff['total_donated'], 2, ',', ' ') ?> €</td>
                                    <td class="p-5 text-red-600 dark:text-red-400 font-black font-mono"><?= number_format($aff['total_commission'], 2, ',', ' ') ?> €</td>
                                    <td class="p-5 text-right space-x-2">
                                        <button onclick="navigator.clipboard.writeText('<?= addslashes($link) ?>'); alert('Lien copié : <?= addslashes($link) ?>')" class="bg-slate-100 dark:bg-zinc-800 p-2 rounded-lg text-slate-600 dark:text-zinc-300 hover:bg-red-600 hover:text-white transition-all inline-block" title="Copier le lien affilié"><i data-lucide="copy" class="w-4 h-4"></i></button>
                                        <a href="?delete_affiliate=<?= urlencode($aff['affiliate_id']) ?>&csrf=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Supprimer cet affilié ainsi que TOUT son historique de gains ?')" class="bg-slate-100 dark:bg-zinc-800 p-2 rounded-lg text-slate-400 dark:text-zinc-500 hover:text-red-500 transition-all inline-block"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 mb-12" id="security-settings">
                <div class="bg-white dark:bg-zinc-900 p-8 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 shadow-xl transition-colors duration-300 xl:col-span-1">
                    <h3 class="text-xs font-black uppercase text-slate-400 dark:text-zinc-500 mb-6 flex items-center gap-2"><i data-lucide="shield" class="w-4 h-4 text-red-600"></i> Mode de Sécurité</h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-400 mb-2">Niveau de restriction</label>
                            <select name="security_mode" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none text-sm font-bold">
                                <option value="standard" <?= $current_security_mode === 'standard' ? 'selected' : '' ?>>Standard (Tout autorisé)</option>
                                <option value="strict" <?= $current_security_mode === 'strict' ? 'selected' : '' ?>>Strict (Vérification Captcha/Clefs)</option>
                                <option value="lockdown" <?= $current_security_mode === 'lockdown' ? 'selected' : '' ?>>Lockdown (Bloquer nouvelles entrées)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase font-bold text-slate-400 mb-2">Durée du verrouillage (minutes)</label>
                            <input type="number" name="security_duration" value="<?= htmlspecialchars($current_security_duration, ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-slate-50 dark:bg-black border border-slate-200 dark:border-zinc-800 p-4 rounded-xl text-slate-900 dark:text-white focus:border-red-600 dark:focus:border-red-600 outline-none font-mono text-sm font-bold" required>
                        </div>
                        <button name="save_settings" class="w-full bg-red-600 text-white font-black p-4 rounded-xl hover:bg-slate-900 dark:hover:bg-white dark:hover:text-black transition-all uppercase text-xs">Mettre à jour la sécurité</button>
                    </form>
                </div>

                <div class="xl:col-span-2 bg-white dark:bg-zinc-900 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 overflow-hidden shadow-xl transition-colors duration-300">
                    <div class="p-8 border-b border-slate-200 dark:border-zinc-800 flex justify-between items-center bg-slate-50/50 dark:bg-zinc-900/50">
                        <h3 class="text-xs font-black uppercase text-slate-800 dark:text-zinc-200 flex items-center gap-2"><i data-lucide="users" class="w-4 h-4 text-red-600"></i> Membres inscrits</h3>
                        <span class="text-[10px] bg-red-600/10 text-red-500 px-3 py-1 rounded-full font-bold">BASE NEWSLETTER</span>
                    </div>
                    <div class="overflow-x-auto max-h-[400px] overflow-y-auto">
                        <table class="w-full text-left">
                            <thead class="text-[10px] uppercase text-slate-400 dark:text-zinc-600 font-black border-b border-slate-200 dark:border-zinc-800 sticky top-0 bg-white dark:bg-zinc-900">
                                <tr>
                                    <th class="p-6">Email</th>
                                    <th class="p-6">Date d'inscription</th>
                                    <th class="p-6 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <?php if(empty($subs)): ?>
                                <tr>
                                    <td colspan="3" class="p-6 text-center text-slate-400">Aucun inscrit trouvé.</td>
                                </tr>
                                <?php endif; ?>
                                <?php foreach($subs as $s): ?>
                                <tr class="border-b border-slate-100 dark:border-zinc-800/50 hover:bg-slate-50 dark:hover:bg-black/40 transition-all">
                                    <td class="p-6 text-slate-900 dark:text-zinc-200 font-bold"><?= htmlspecialchars($s['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-6 text-slate-400 dark:text-zinc-500 text-xs font-mono"><?= htmlspecialchars($s['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-6 text-right">
                                        <a href="?delete_sub=<?= urlencode($s['id']) ?>&csrf=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Supprimer cet inscrit ?')" class="bg-slate-100 dark:bg-zinc-800 p-2 rounded-lg text-slate-400 dark:text-zinc-500 hover:text-red-500 transition-all inline-block"><i data-lucide="trash-2" class="w-4 h-4"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="database" class="space-y-12">
                <div class="bg-white dark:bg-zinc-900 rounded-[2.5rem] border border-slate-200 dark:border-zinc-800 overflow-hidden shadow-xl transition-colors duration-300">
                    <div class="p-8 border-b border-slate-200 dark:border-zinc-800 flex justify-between items-center bg-slate-50/50 dark:bg-zinc-900/50">
                        <h3 class="text-xs font-black uppercase text-slate-800 dark:text-zinc-200 flex items-center gap-2"><i data-lucide="eye" class="w-4 h-4 text-red-600"></i> Journaux des Visites complets</h3>
                        <a href="?purge_stats=1&csrf=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Voulez-vous purger l\'intégralité des statistiques de visite ?')" class="text-[10px] bg-red-600 text-white px-3 py-1 rounded-full font-bold uppercase tracking-wider hover:bg-slate-900 dark:hover:bg-white dark:hover:text-black transition-all">Purger la table</a>
                    </div>
                    <div class="overflow-x-auto max-h-[500px] overflow-y-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="text-[10px] uppercase text-slate-400 dark:text-zinc-600 font-black border-b border-slate-200 dark:border-zinc-800 sticky top-0 bg-white dark:bg-zinc-900 z-10">
                                <tr>
                                    <th class="p-5">ID</th>
                                    <th class="p-5">Adresse IP</th>
                                    <th class="p-5">Pays</th>
                                    <th class="p-5">Ville</th>
                                    <th class="p-5">OS</th>
                                    <th class="p-5">Navigateur</th>
                                    <th class="p-5">Appareil</th>
                                    <th class="p-5">Date / Heure</th>
                                    <th class="p-5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="text-xs">
                                <?php if(empty($visits)): ?>
                                <tr>
                                    <td colspan="9" class="p-6 text-center text-slate-400">Aucune statistique de visite disponible.</td>
                                </tr>
                                <?php endif; ?>
                                <?php foreach($visits as $v): ?>
                                <tr class="border-b border-slate-100 dark:border-zinc-800/50 hover:bg-slate-50 dark:hover:bg-black/40 transition-all">
                                    <td class="p-5 font-mono text-slate-400"><?= htmlspecialchars($v['id'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5 font-bold text-slate-900 dark:text-zinc-300"><?= htmlspecialchars($v['ip'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5"><span class="bg-slate-100 dark:bg-zinc-800 px-2 py-1 rounded font-semibold text-slate-700 dark:text-zinc-300"><?= htmlspecialchars($v['country'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="p-5 text-slate-700 dark:text-zinc-300 font-medium"><?= htmlspecialchars($v['city'] ?? 'Inconnue', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5 text-slate-500 dark:text-zinc-400"><?= htmlspecialchars($v['os'] ?? 'Détecté', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5 text-slate-500 dark:text-zinc-400"><?= htmlspecialchars($v['browser'] ?? 'Navigateur', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5">
                                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded <?= (string)($v['device_type']??'') == 'Desktop' ? 'bg-blue-500/10 text-blue-500' : 'bg-amber-500/10 text-amber-500' ?>">
                                            <?= htmlspecialchars($v['device_type'] ?? 'Desktop', ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="p-5 text-slate-400 dark:text-zinc-500 font-mono"><?= htmlspecialchars($v['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-5 text-right">
                                        <a href="?delete_stat=<?= urlencode($v['id']) ?>&csrf=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Supprimer cette ligne de statistique ?')" class="bg-slate-100 dark:bg-zinc-800 p-2 rounded-lg text-slate-400 dark:text-zinc-500 hover:text-red-500 transition-all inline-block"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();

        // Graphique Chart.js dynamique basé sur vos stats réelles
        const geoLabels = <?= json_encode(array_column($geo_stats, 'label')) ?>;
        const geoData = <?= json_encode(array_column($geo_stats, 'value')) ?>;
        
        const ctx = document.getElementById('geoChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: geoLabels.length ? geoLabels : ['Aucun'],
                datasets: [{
                    data: geoData.length ? geoData : [0],
                    backgroundColor: '#ef4444',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Gestion du Switch Dark Mode
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
            updateThemeButtonText();
        }

        function updateThemeButtonText() {
            const isDark = document.documentElement.classList.contains('dark');
            document.getElementById('themeBtnText').innerText = isDark ? "Mode Clair" : "Mode Sombre";
        }
        updateThemeButtonText();
    </script>
</body>
</html>
<?php 
endif; 
?>