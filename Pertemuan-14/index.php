<?php
session_start();
require_once "koneksi.php";
require_once "fungsi.php";

// P11
$sql = "SELECT * FROM tbl_kontak_2622500024";
$hasil = mysqli_query($koneksi, $sql);

if (!$hasil) {
    die("Kueri SELECT gagal dijalankan.");
}

// P11
$dataKontak = [];
while ($baris = mysqli_fetch_assoc($hasil)) {
    $dataKontak[] = $baris;
}
// P13 - B.3 Mode tambah / edit
$mode = "tambah";
$idToEdit = null;
$dataEdit = null;

if (isset($_GET["edit"])) {
    $idToEdit = (int)$_GET["edit"];
    $mode = "edit";
    foreach ($dataKontak as $row) {
        if ((int)$row["id"] === $idToEdit) {
            $dataEdit = $row;
            break;
        }
    }
}

// P12: Mengambil dan memvalidasi data formulir.
$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
// P14: Ambil ID dari POST kalau lagi edit
if (isset($_POST["id"])) {
    $idToEdit = (int)$_POST["id"];
    $mode = "edit";
}
    // Mengambil data teks dari formulir.
    $nama = is_string($_POST["nama"] ?? null)
        ? trim($_POST["nama"]) : "";
    $email = is_string($_POST["email"] ?? null)
        ? trim($_POST["email"]) : "";
    $semesterForm = is_string($_POST["semester"] ?? null)
        ? trim($_POST["semester"]) : "";
    $tanggal = is_string($_POST["tanggal"] ?? null)
        ? trim($_POST["tanggal"]) : "";
    $jenisPesan = is_string($_POST["jenis_pesan"] ?? null)
        ? trim($_POST["jenis_pesan"]) : "";
    $prodi = is_string($_POST["prodi"] ?? null)
        ? trim($_POST["prodi"]) : "";
    $pesan = is_string($_POST["pesan"] ?? null)
        ? trim($_POST["pesan"]) : "";

    // Mengambil data checkbox.
    $minatInput = $_POST["minat"] ?? [];
    $minatValid = [];
    if (is_array($minatInput)) {
        foreach ($minatInput as $pilihan) {
            if (is_string($pilihan) && in_array($pilihan, ["HTML", "CSS"], true)) {
                $minatValid[] = $pilihan;
            }
        }
    }

    // Validasi nama.
    if (strlen($nama) < 3 || strlen($nama) > 50) {
        $errors[] = "Nama harus diisi 3 sampai 50 karakter.";
    }

    // Validasi email.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Alamat email tidak valid.";
    }

    // Validasi semester.
    $semesterValid = filter_var($semesterForm, FILTER_VALIDATE_INT);
    if ($semesterValid === false || $semesterValid < 1 || $semesterValid > 14) {
        $errors[] = "Semester harus berupa angka 1 sampai 14.";
    }

    // Validasi tanggal.
    $tanggalValid = false;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $bagianTanggal = explode("-", $tanggal);
        $tanggalValid = checkdate(
            (int) $bagianTanggal[1],
            (int) $bagianTanggal[2],
            (int) $bagianTanggal[0]
        );
    }
    if (!$tanggalValid) {
        $errors[] = "Tanggal kunjungan tidak valid.";
    }

    // Validasi jenis pesan.
    if (!in_array($jenisPesan, ["pertanyaan", "saran"], true)) {
        $errors[] = "Jenis pesan tidak valid.";
    }

    // Validasi topik yang diminati.
    if (count($minatValid) === 0) {
        $errors[] = "Pilih minimal satu topik yang diminati.";
    }

    // Validasi program studi.
    if (!in_array($prodi, ["SI", "TI"], true)) {
        $errors[] = "Program studi tidak valid.";
    }

    // Validasi pesan.
    if ($pesan === "" || strlen($pesan) > 300) {
        $errors[] = "Pesan harus diisi dan maksimal 300 karakter.";
    }

    // Menyimpan input untuk ditampilkan kembali jika validasi gagal.
    $oldInput = [
        "nama" => $nama,
        "email" => $email,
        "semester" => $semesterForm,
        "tanggal" => $tanggal,
        "jenis_pesan" => $jenisPesan,
        "minat" => $minatValid,
        "prodi" => $prodi,
        "pesan" => $pesan,
    ];

    if (count($errors) > 0) {
        $_SESSION["form_errors"] = $errors;
        $_SESSION["old_input"] = $oldInput;
        unset($_SESSION["status_validasi"]);
    } else {
        // Menggabungkan pilihan minat menjadi satu teks.
        $minat = implode(", ", $minatValid);

        // Menyiapkan kueri INSERT.
         // P14 - G: UPDATE kalau mode edit, INSERT kalau mode tambah
if ($mode === "edit" && $idToEdit !== null) {
    $sqlUpdate = "UPDATE tbl_kontak_nim SET nama=?, email=?, semester=?, tanggal=?, jenis=?, pesan=?, prodi=?, minat=? WHERE id=?";
    $stmt = mysqli_prepare($koneksi, $sqlUpdate);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sissssssi", $nama, $email, $semesterValid, $tanggalValid, $jenisPesan, $pesan, $prodi, $minat, $idToEdit);
    }
} else {
    $sqlInsert = "INSERT INTO tbl_kontak_nim (nama, email, semester, tanggal, jenis, pesan, prodi, minat) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sqlInsert);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sissssss", $nama, $email, $semesterValid, $tanggalValid, $jenisPesan, $pesan, $prodi, $minat);
    }
}
            // Menjalankan kueri INSERT.
            if (mysqli_stmt_execute($stmt)) {
               $_SESSION["status_validasi"] = ($mode === "edit" ? "Data berhasil diupdate!" : "Data berhasil disimpan ke database.");
                unset($_SESSION["form_errors"]);
                unset($_SESSION["old_input"]);
            } else {
                $_SESSION["form_errors"] = ["Data gagal disimpan ke database."];
            }
            $_SESSION["old_input"] = $oldInput;
            unset($_SESSION["status_validasi"]);

            mysqli_stmt_close($stmt);
  

        // Mengarahkan kembali browser ke halaman GET.
        header("Location: index.php#contact");
        exit;
    }
}

// P12: Mengambil pesan sementara dari session setelah redirect.
$statusValidasi = $_SESSION["status_validasi"] ?? "";
$errors = $_SESSION["form_errors"] ?? [];
$oldInput = $_SESSION["old_input"] ?? [];

// Menghapus data sementara agar hanya ditampilkan satu kali.
unset($_SESSION["form_errors"]);
unset($_SESSION["status_validasi"]);

// P6
$nim = "2524030902";
$namaMahasiswa = "nur alizah";
$programStudi = "SI";
$tahunAkademik = "2026/2027";
$semester = 4;
$ipk = 3.85;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "satpamal";

// P6
$batasSemester = 8;
$sisaSemester = $batasSemester - $semester;
$semesterValid = $semester >= 1 && $semester <= $batasSemester;
$statusSemester = ($semesterValid && $statusAktif) ? "Sesuai tentang" : "Perlu diperiksa";

if ($semester < 3) {
    $keteranganSemester = "Semester awal";
} elseif ($semester < 6) {
    $keteranganSemester = "Semester menengah";
} else {
    $keteranganSemester = "Semester akhir";
}

$namaProdi = ($programStudi === "SI") ? "Sistem Informasi" : (($programStudi === "TI") ? "Teknik Informatika" : "Lainnya");

switch ($programStudi) {
    case "SI":
        $fokusProgramStudi = "Sistem informasi dan proses bisnis";
        break;
    case "TI":
        $fokusProgramStudi = "Komputasi dan pengembangan perangkat lunak";
        break;
    default:
        $fokusProgramStudi = "Belum ditentukan";
}

// P9
$teknologiWeb = ["HTML", "CSS", "JavaScript", "PHP", "MySQL"];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Profil Mahasiswa</title>
    <link rel="stylesheet" href="style.css" />
</head>
<body>
    <header>
        <div class="header-top">
            <h1>Profil Mahasiswa</h1>
            <button
                class="nav-toggle"
                id="navToggle"
                type="button"
                aria-label="Buka navigasi"
                aria-controls="navMenu"
                aria-expanded="false"
            >&#9776;</button>
        </div>
        <nav>
            <ul id="navMenu">
                <li><a href="#home">Beranda</a></li>
                <li><a href="#about">Tentang</a></li>
                <li><a href="#contact">Kontak</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section id="home">
            <h2>Selamat Datang</h2>
            <p>Halo, saya <strong><?= bersihkan($namaMahasiswa) ?></strong>. Saya sedang mempelajari matakuliah <strong><?= bersihkan(NAMA_MATA_KULIAH) ?></strong> pada tahun akademik <strong><?= bersihkan($tahunAkademik) ?></strong>.</p>
            <img src="img/foto-profil.jpg" alt="Foto profil Nama Mahasiswa" />
        </section>

        <section id="about">
            <h2>Tentang Saya</h2>
            <h3>Profil Singkat</h3>
            <p>Profil Singkat: <?= bersihkan($namaProdi . " - " . $programStudi) ?></p>
            <p>Program Studi: <?= bersihkan($fokusProgramStudi) ?></p>
            <p>Status mahasiswa: <?= $statusAktif ? "Aktif" : "Tidak aktif" ?></p>
            <p>Semester: <?= bersihkan($semester . " (" . $keteranganSemester . ")") ?></p>
            <p>Sisa semester hingga batas: <?= bersihkan($sisaSemester) ?></p>
            <p>IPK: <?= bersihkan(number_format($ipk, 2)) ?></p>
            <p>Catatan tambahan: <?= $catatanTambahan === null ? "Belum ada" : bersihkan($catatanTambahan) ?></p>

            <h3>Target Belajar (Perulangan for)</h3>
            <?php
            for ($i = 1; $i <= 4; $i++) {
                echo "<p>Target belajar ke-" . $i . " : ";
                switch ($i) {
                    case 1:
                        echo "Memahami sintaks dasar PHP.";
                        break;
                    case 2:
                        echo "Menggunakan variabel dan konstanta.";
                        break;
                    case 3:
                        echo "Menerapkan operator dan percabangan.";
                        break;
                    case 4:
                        echo "Menggunakan perulangan for dan while.";
                        break;
                    default:
                        echo "Belum dipetakan.";
                }
                echo "</p>";
            }
            ?>

            <!-- P9 -->
            <h3>Teknologi Web yang Dipelajari</h3>
            <p>Teknologi pertama yang dipelajari: <?= bersihkan($teknologiWeb[0]) ?></p>
            <p>Daftar teknologi yang dipelajari:</p>
            <ul>
                <?php foreach ($teknologiWeb as $teknologi): ?>
                    <li><?= bersihkan($teknologi) ?></li>
                <?php endforeach; ?>
            </ul>

            <h3>Semester (Perulangan while)</h3>
            <?php
            $nomorSemester = 1;
            while ($nomorSemester <= 3) {
                echo "<p>Semester " . $nomorSemester . "</p>";
                $nomorSemester++;
            }
            ?>
        </section>

        <section id="contact">
            <h2>Kontak</h2>
            <p>Kunjungi
                <a target="_blank" href="https://github.com/<?= bersihkan(PROFIL_GITHUB) ?>">Profil GitHub saya</a>
            </p>

            <?php if (count($errors) > 0): ?>
                <ul class="form-feedback-error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= bersihkan($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif ($statusValidasi !== ""): ?>
                <p class="form-feedback-success"><?= bersihkan($statusValidasi) ?></p>
            <?php endif; ?>

            <form id="contactForm" class="js-contact-form" data-validation="contact" action="index.php" method="post" novalidate>
                <?php if ($mode === "edit"): ?>
  <input type="hidden" name="id" value="<?= $idToEdit ?>">
<?php endif; ?>
                <div class="form-feedback" data-form-feedback aria-live="polite"></div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label><br />
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap"
                        minlength="3" maxlength="50" required
                       value="<?= htmlspecialchars($oldInput["nama"] ?? $dataEdit["nama"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                </div>

                <div class="form-group">
                    <label for="email">Email</label><br />
                    <input type="email" id="email" name="email" placeholder="nama@email.com" required
                        value="<?= htmlspecialchars($oldInput["email"] ?? $dataEdit["email"] ?? "", ENT_QUOTES, "UTF-8") ?>" />
                </div>

                <div class="form-group">
                    <label for="semester">Semester</label><br />
                    <input type="number" id="semester" name="semester" min="1" max="14" required
                        value="<?= htmlspecialchars($oldInput["semester"] ?? $dataEdit["semester"] ?? "", ENT_QUOTES, "UTF-8") ?>" />
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Kunjungan</label><br />
                    <input type="date" id="tanggal" name="tanggal" required
                        value="<?= htmlspecialchars($oldInput["tanggal"] ?? $dataEdit["tanggal"] ?? "", ENT_QUOTES, "UTF-8") ?>" />
                </div>

                <div class="form-group">
                    <input type="radio" id="pertanyaan" name="jenis_pesan" value="pertanyaan" required
                        <?= ($oldInput["jenis_pesan"] ?? "") === "pertanyaan" ? "checked" : "" ?> />
                    <label for="pertanyaan">Pertanyaan</label>
                    <input type="radio" id="saran" name="jenis_pesan" value="saran"
                        <?= ($oldInput["jenis_pesan"] ?? "") === "saran" ? "checked" : "" ?> />
                    <label for="saran">Saran</label>
                </div>

                <div class="form-group">
                    <p>Topik yang Diminati</p>
                    <input type="checkbox" id="minat-html" name="minat[]" value="HTML"
                        <?= in_array("HTML", $oldInput["minat"] ?? [], true) ? "checked" : "" ?> />
                    <label for="minat-html">HTML</label>
                    <input type="checkbox" id="minat-css" name="minat[]" value="CSS"
                        <?= in_array("CSS", $oldInput["minat"] ?? [], true) ? "checked" : "" ?> />
                    <label for="minat-css">CSS</label>
                </div>

                <div class="form-group">
                    <label for="prodi">Program Studi</label><br />
                    <select id="prodi" name="prodi" required>
                        <option value="">-- Pilih Program Studi --</option>
                        <option value="SI" <?= ($oldInput["prodi"] ?? "") === "SI" ? "selected" : "" ?>>Sistem Informasi</option>
                        <option value="TI" <?= ($oldInput["prodi"] ?? "") === "TI" ? "selected" : "" ?>>Teknik Informatika</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pesan">Pesan</label><br />
                    <textarea id="pesan" name="pesan" maxlength="300" placeholder="Tulis pesan Anda" required><?= htmlspecialchars($oldInput["pesan"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
                </div>

                <button type="submit">Kirim</button>
                <button type="reset">Batal</button>
            </form>

            <article id="hasilKontak" class="submission-result" aria-live="polite">
                <h3>Data Kontak dari Basis Data</h3>
                <?php if (count($dataKontak) > 0): ?>
                    <?php foreach ($dataKontak as $data): ?>
                        <section>
                            <h4>Data kontak ditampilkan di sini.</h4>
                            <p><strong>ID:</strong> <?= bersihkan($data["id"]) ?></p>
                            <p><strong>Nama:</strong> <?= bersihkan($data["nama"]) ?></p>
                            <p><strong>Email:</strong> <?= bersihkan($data["email"]) ?></p>
                            <p><strong>Semester:</strong> <?= bersihkan($data["semester"]) ?></p>
                            <p><strong>Tanggal Kunjungan:</strong> <?= bersihkan($data["tanggal"]) ?></p>
                            <p><strong>Jenis Pesan:</strong> <?= bersihkan($data["jenis_pesan"]) ?></p>
                            <p><strong>Topik yang Diminati:</strong> <?= bersihkan($data["minat"]) ?></p>
                            <p><strong>Program Studi:</strong> <?= bersihkan($data["prodi"]) ?></p>
                            <p><strong>Pesan:</strong> <?= nl2br(bersihkan($data["pesan"])) ?></p>
                            <p><a href="index.php?edit=<?= $data["id"] ?>">Edit</a></p>
                        </section>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum ada data kontak yang tersimpan.</p>
                <?php endif; ?>
            </article>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date("Y") ?> <?= bersihkan($namaMahasiswa) ?> | <?= bersihkan($nim) ?></p>
    </footer>
    <script src="script.js"></script>
</body>
</html>