<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Peserta Bebras Challenge 2025</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php
session_start();

// Simple security - rate limiting
if (!isset($_SESSION['attempts'])) {
    $_SESSION['attempts'] = 0;
    $_SESSION['first_attempt'] = time();
}

// Reset attempts after 15 minutes
if (time() - $_SESSION['first_attempt'] > 900) {
    $_SESSION['attempts'] = 0;
    $_SESSION['first_attempt'] = time();
}

// Block if too many attempts
if ($_SESSION['attempts'] >= 5) {
    die("Terlalu banyak percobaan. Silakan coba lagi dalam 15 menit.");
}

// Function to load verification codes (secure)
function loadVerificationCodes() {
    $json_file = __DIR__ . '/secure_data/codes.json';
    if (!file_exists($json_file)) {
        return [];
    }
    $json_data = file_get_contents($json_file);
    return json_decode($json_data, true);
}

// Handle verification request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'verify') {
        $school = $_POST['school'] ?? '';
        $pendamping = $_POST['pendamping'] ?? '';
        $code = $_POST['code'] ?? '';

        // Basic validation
        if (empty($school) || empty($pendamping) || empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi.']);
            exit;
        }

        if (!preg_match('/^\d{4}$/', $code)) {
            echo json_encode(['success' => false, 'message' => 'Kode harus 4 digit angka.']);
            exit;
        }

        // Load public data to get PDF file
        $json_file = __DIR__ . '/data_public.json';
        if (!file_exists($json_file)) {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan.']);
            exit;
        }

        $json_data = file_get_contents($json_file);
        $public_data = json_decode($json_data, true);

        // Find PDF file for this school
        $pdf_file = null;
        foreach ($public_data as $item) {
            if ($item['sekolah'] === $school) {
                $pdf_file = $item['pdf_file'];
                break;
            }
        }

        if (!$pdf_file) {
            echo json_encode(['success' => false, 'message' => 'Data sekolah tidak ditemukan.']);
            exit;
        }

        // Verify code from secure data
        $codes = loadVerificationCodes();
        $key = $school . '|' . $pendamping;

        if (isset($codes[$key]) && $codes[$key] === $code) {
            $_SESSION['attempts'] = 0; // Reset on success
            $_SESSION['verified_file'] = $pdf_file;
            $_SESSION['verify_time'] = time();
            echo json_encode(['success' => true, 'message' => 'Verifikasi berhasil']);
            exit;
        } else {
            $_SESSION['attempts']++;
            $remaining = 5 - $_SESSION['attempts'];
            echo json_encode(['success' => false, 'message' => "Kode salah! Sisa percobaan: $remaining"]);
            exit;
        }
    } elseif ($_POST['action'] === 'download') {
        if (isset($_SESSION['verified_file']) && isset($_SESSION['verify_time'])) {
            // Check if verification is still valid (1 hour)
            if (time() - $_SESSION['verify_time'] > 3600) {
                unset($_SESSION['verified_file']);
                unset($_SESSION['verify_time']);
                echo json_encode(['success' => false, 'message' => 'Sesi kadaluarsa.']);
                exit;
            }

            $filename = $_SESSION['verified_file'];
            $filepath = __DIR__ . '/pdf_files/' . $filename;

            // Security check - prevent path traversal
            $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $filename);
            $filepath = __DIR__ . '/pdf_files/' . $filename;

            if (file_exists($filepath)) {
                // Clear session before download
                unset($_SESSION['verified_file']);
                unset($_SESSION['verify_time']);

                echo json_encode([
                    'success' => true,
                    'file' => $filename,
                    'message' => 'File siap diunduh'
                ]);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'File tidak ditemukan.']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Verifikasi diperlukan.']);
            exit;
        }
    }
}

// Load public data for display
$json_file = __DIR__ . '/data_public.json';
if ($json_data === false) {
    die("Error: Tidak dapat membaca file $json_file.");
}
$json_data = file_get_contents($json_file);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error: Format JSON tidak valid di $json_file. " . json_last_error_msg());
}
$data = json_decode($json_data, true);

// Group data by school
$grouped_data = [];
foreach ($data as $item) {
    $school_name = $item['sekolah'];
    if (!isset($grouped_data[$school_name])) {
        $grouped_data[$school_name] = [
            'pdf_file' => $item['pdf_file'],
            'pendamping_list' => []
        ];
    }

    foreach ($item['pendamping'] as $pendamping_nama) {
        $grouped_data[$school_name]['pendamping_list'][] = $pendamping_nama;
    }
}

// Sort schools alphabetically
ksort($grouped_data);
?>

<h1>Daftar Peserta Bebras Challenge 2025</h1>

<div class="school-list">
    <?php
    foreach ($grouped_data as $school_name => $school_info) {
        $sekolah_nama = htmlspecialchars($school_name);
        $pendamping_list = $school_info['pendamping_list'];

        echo "<div class='school-item'>";
        echo "<h3>$sekolah_nama</h3>";
        echo "<ul class='pendamping-list'>";

        foreach ($pendamping_list as $pendamping) {
            $pendamping_nama = htmlspecialchars($pendamping);
            echo "<li>";
            echo "<strong>Pendamping:</strong> $pendamping_nama ";
            echo "<button class='download-btn' onclick='openModal(\"$sekolah_nama\", \"$pendamping_nama\")'>Download PDF</button>";
            echo "</li>";
        }

        echo "</ul>";
        echo "</div>";
    }
    ?>
</div>

<!-- The Modal -->
<div id="myModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>Verifikasi Unduhan</h3>
        <p id="modal-pendamping-name"></p>
        <p>Masukkan 4 digit terakhir nomor telepon pendamping untuk mengunduh PDF.</p>
        <form id="verificationForm">
            <input type="hidden" id="schoolInput" name="school">
            <input type="hidden" id="pendampingInput" name="pendamping">
            <label for="verificationCode">Kode Verifikasi (4 Digit):</label>
            <input type="text" id="verificationCode" name="code_input" placeholder="XXXX" maxlength="4" required>
            <div id="errorMessage" class="error-message"></div>
            <button type="submit">Verifikasi dan Unduh</button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById("myModal");

    function openModal(school, pendampingName) {
        document.getElementById("schoolInput").value = school;
        document.getElementById("pendampingInput").value = pendampingName;
        document.getElementById("modal-pendamping-name").textContent = "Pendamping: " + pendampingName;
        document.getElementById("verificationCode").value = "";
        document.getElementById("errorMessage").textContent = "";
        modal.style.display = "block";
        document.getElementById("verificationCode").focus();
    }

    function closeModal() {
        modal.style.display = "none";
    }

    // When the user clicks anywhere outside of the modal, close it
    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }

    // Handle form submission (Server-Side Verification)
    document.getElementById("verificationForm").addEventListener("submit", function(event) {
        event.preventDefault();

        const school = document.getElementById("schoolInput").value;
        const pendamping = document.getElementById("pendampingInput").value;
        const code = document.getElementById("verificationCode").value.trim();
        const errorMessageDiv = document.getElementById("errorMessage");

        // Clear previous error
        errorMessageDiv.textContent = "";

        // Send verification request to server
        fetch('index.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                'action': 'verify',
                'school': school,
                'pendamping': pendamping,
                'code': code
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Verification successful, request download
                fetch('index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        'action': 'download'
                    })
                })
                .then(response => response.json())
                .then(downloadData => {
                    if (downloadData.success) {
                        // Create download link
                        const downloadUrl = `pdf_files/${encodeURIComponent(downloadData.file)}`;
                        const downloadLink = document.createElement('a');
                        downloadLink.href = downloadUrl;
                        downloadLink.download = downloadData.file;
                        document.body.appendChild(downloadLink);
                        downloadLink.click();
                        document.body.removeChild(downloadLink);
                        closeModal();
                    } else {
                        errorMessageDiv.textContent = downloadData.message;
                    }
                })
                .catch(error => {
                    console.error('Download error:', error);
                    errorMessageDiv.textContent = 'Terjadi kesalahan saat mengunduh file.';
                });
            } else {
                errorMessageDiv.textContent = data.message;
            }
        })
        .catch(error => {
            console.error('Verification error:', error);
            errorMessageDiv.textContent = 'Terjadi kesalahan. Silakan coba lagi.';
        });
    });
</script>

</body>
</html>