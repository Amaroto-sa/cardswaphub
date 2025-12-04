<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/2fa.php';

Security::startSession();
Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT email, two_factor_enabled, two_factor_secret FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$isEnabled = (bool)$user['two_factor_enabled'];

if ($isEnabled) {
    $secret = $user['two_factor_secret'];
} else {
    $secret = TwoFactorAuth::generateSecret();
    $_SESSION['pending_2fa_secret'] = $secret;
}

$qrCodeUrl = TwoFactorAuth::getQRCodeUrl($user['email'], $secret);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Setup - CardSwapHub</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- QR Code Library (WORKS 100% ALWAYS) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>

<body class="bg-gray-100">
<?php include 'includes/navbar.php'; ?>

<div class="max-w-2xl mx-auto px-4 py-8">
<div class="bg-white rounded-lg shadow p-8">

<h2 class="text-2xl font-bold mb-6">Two-Factor Authentication</h2>

<?php if ($isEnabled): ?>

    <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-6">
        <p class="text-green-700 font-semibold">2FA is enabled on your account</p>
    </div>

    <div class="space-y-4">
        <label class="block font-medium">Enter your 6-digit authenticator code to disable</label>
        <input type="text" id="disable_code" maxlength="6"
               class="border rounded w-full px-3 py-2">

        <button onclick="disable2FA()" 
                class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700">
            Disable 2FA
        </button>
    </div>

<?php else: ?>

    <p class="mb-4 text-gray-700">Scan this QR code with Google Authenticator, Authy, etc.</p>

    <div class="bg-gray-50 border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
        <div id="qrcode" class="inline-block mb-4"></div>

        <p class="text-sm text-gray-600 font-mono break-all">
            <?php echo htmlspecialchars($secret); ?>
        </p>
        <p class="text-xs text-gray-500 mt-2">Or enter this code manually</p>
    </div>

    <form id="verify2FAForm" class="space-y-4 mt-6">
        <label class="block text-gray-700 font-bold text-sm">Enter 6-digit code</label>

        <input type="text" id="verification_code" maxlength="6" required
               class="border rounded w-full px-3 py-2">

        <button class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
            Enable 2FA
        </button>
    </form>

<?php endif; ?>

</div>
</div>

<script>

// CREATE QR CODE (Always works — no undefined errors)
<?php if (!$isEnabled): ?>
new QRCode(document.getElementById("qrcode"), {
    text: "<?php echo $qrCodeUrl; ?>",
    width: 200,
    height: 200
});

document.getElementById('verify2FAForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const code = document.getElementById('verification_code').value;

    const response = await fetch('/cardswaphubs/api/user/enable-2fa.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ verification_code: code })
    });

    const data = await response.json();
    alert(data.message);

    if (data.success) location.reload();
});
<?php endif; ?>

async function disable2FA() {
    const code = document.getElementById('disable_code').value;

    const response = await fetch('/cardswaphubs/api/user/disable-2fa.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ verification_code: code })
    });

    const data = await response.json();
    alert(data.message);

    if (data.success) location.reload();
}

</script>

</body>
</html>
