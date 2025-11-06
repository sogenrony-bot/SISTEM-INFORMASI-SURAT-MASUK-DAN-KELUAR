<?php
// ================== KONEKSI DATABASE ==================
$koneksi = mysqli_connect("localhost", "root", "", "db_simasuk");
if (mysqli_connect_errno()) {
    echo "Koneksi database gagal: " . mysqli_connect_error();
    exit();
}

// ================== AUTO KODE SURAT ==================
$query = mysqli_query($koneksi, "SELECT MAX(KD_SURAT) as kodeTerbesar FROM tbkeluar");
$data = mysqli_fetch_array($query);
$kodeSurat = $data['kodeTerbesar'];
$urutan = 0;
if ($kodeSurat) {
    $urutan = (int) substr($kodeSurat, 2, 3);
}
$urutan++;
$huruf = "SK";
$kodeSuratBaru = $huruf . sprintf("%03s", $urutan);

// ================== PESAN ==================
$pesan = "";
$warna_pesan = "";

// ================== SIMPAN / UPDATE ==================
if (isset($_POST['simpan'])) {
    $kd_surat = $_POST['kd_surat'];
    $no_urut = $_POST['no_urut'];
    $tgl_surat = $_POST['tgl_surat'];
    $nomor_surat = $_POST['nomor_surat'];
    $alamat_penerima = $_POST['alamat_penerima'];
    $perihal = $_POST['perihal'];

    // Ubah ke format MySQL (YYYY-MM-DD)
    $tgl_format = date("Y-m-d", strtotime(str_replace('/', '-', $tgl_surat)));

    $cek = mysqli_query($koneksi, "SELECT * FROM tbkeluar WHERE KD_SURAT='$kd_surat'");
    if (mysqli_num_rows($cek) > 0) {
        mysqli_query($koneksi, "UPDATE tbkeluar SET 
            NO_URUT='$no_urut',
            ALAMAT_PENERIMA='$alamat_penerima',
            TANGGAL_SURAT='$tgl_format',
            PERIHAL='$perihal',
            NO_SURAT='$nomor_surat'
            WHERE KD_SURAT='$kd_surat'");
        $pesan = "♻️ Data berhasil diperbarui!";
        $warna_pesan = "warning";
    } else {
        mysqli_query($koneksi, "INSERT INTO tbkeluar 
            (KD_SURAT, NO_URUT, ALAMAT_PENERIMA, TANGGAL_SURAT, PERIHAL, NO_SURAT)
            VALUES ('$kd_surat','$no_urut','$alamat_penerima','$tgl_format','$perihal','$nomor_surat')");
        $pesan = "✅ Data berhasil disimpan!";
        $warna_pesan = "success";
    }
}

// ================== FILTER DATA ==================
$where = [];
if (!empty($_GET['filter_tanggal'])) {
    $tgl_filter = date("Y-m-d", strtotime(str_replace('/', '-', $_GET['filter_tanggal'])));
    $where[] = "TANGGAL_SURAT='$tgl_filter'";
}
if (!empty($_GET['filter_bulan'])) {
    $bulan_filter = $_GET['filter_bulan'];
    $where[] = "MONTH(TANGGAL_SURAT)='$bulan_filter'";
}
if (!empty($_GET['filter_tahun'])) {
    $tahun_filter = $_GET['filter_tahun'];
    $where[] = "YEAR(TANGGAL_SURAT)='$tahun_filter'";
}

$sql = "SELECT * FROM tbkeluar";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY KD_SURAT ASC";

$data = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Surat Keluar</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- jQuery dan jQuery UI untuk Datepicker -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.3/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/ui/1.13.3/jquery-ui.min.js"></script>

    <script>
    $(function() {
        // Datepicker untuk form surat
        $("#tgl_surat").datepicker({
            dateFormat: "dd-mm-yy",
            changeMonth: true,
            changeYear: true
        }).val(new Date().toLocaleDateString('id-Id').split('/').reverse().join('-'));

        // Datepicker untuk filter
        $("#filter_tanggal").datepicker({
            dateFormat: "dd-mm-yy",
            changeMonth: true,
            changeYear: true
        });
    });

    // Tombol batal (kosongkan form)
    function batalForm() {
        $('input[name="kd_surat"]').val("<?php echo $kodeSuratBaru; ?>");
        $('input[name="no_urut"]').val('');
        $('input[name="tgl_surat"]').val('<?php echo date("d-m-Y"); ?>');
        $('input[name="nomor_surat"]').val('');
        $('input[name="alamat_penerima"]').val('');
        $('input[name="perihal"]').val('');
    }

    // Isi form saat klik tabel
    function isiForm(kd, no, tgl, nomor, alamat, perihal) {
        document.getElementsByName('kd_surat')[0].value = kd;
        document.getElementsByName('no_urut')[0].value = no;
        document.getElementsByName('tgl_surat')[0].value = tgl;
        document.getElementsByName('nomor_surat')[0].value = nomor;
        document.getElementsByName('alamat_penerima')[0].value = alamat;
        document.getElementsByName('perihal')[0].value = perihal;
    }
    </script>
</head>

<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow-lg p-4">
        <h4 class="text-center mb-4">📨 Form Surat Keluar</h4>

        <!-- ✅ Pesan Notifikasi -->
        <?php if ($pesan != ""): ?>
            <div class="alert alert-<?php echo $warna_pesan; ?> alert-dismissible fade show" role="alert">
                <strong><?php echo $pesan; ?></strong>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- ================== FORM INPUT ================== -->
        <form method="POST">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label>Kode Surat</label>
                    <input type="text" name="kd_surat" class="form-control" value="<?php echo $kodeSuratBaru; ?>" readonly>
                </div>
                <div class="col-md-2">
                    <label>No Urut</label>
                    <input type="text" name="no_urut" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Tanggal Surat</label>
                    <input type="text" name="tgl_surat" id="tgl_surat" class="form-control" placeholder="dd-mm-yyyy" required>
                </div>
                <div class="col-md-4">
                    <label>Nomor Surat</label>
                    <input type="text" name="nomor_surat" class="form-control" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label>Alamat Penerima</label>
                    <input type="text" name="alamat_penerima" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label>Perihal</label>
                    <input type="text" name="perihal" class="form-control" required>
                </div>
            </div>

            <div class="text-end mb-3">
                <button type="submit" name="simpan" class="btn btn-primary">💾 Simpan / Update</button>
                <button type="button" class="btn btn-secondary" onclick="batalForm()">❌ Batal</button>
                <a href="index.php" class="btn btn-warning">🔄 Refresh</a>
            </div>
        </form>

        <!-- ================== FILTER PENCARIAN ================== -->
        <hr>
        <h5>🔍 Filter Data Surat Keluar</h5>
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-3">
                <label>Tanggal</label>
                <input type="text" name="filter_tanggal" id="filter_tanggal" class="form-control" placeholder="dd-mm-yyyy">
            </div>
            <div class="col-md-3">
                <label>Bulan</label>
                <select name="filter_bulan" class="form-select">
                    <option value="">-- Semua Bulan --</option>
                    <?php
                    for ($b=1; $b<=12; $b++){
                        $bulan = str_pad($b,2,"0",STR_PAD_LEFT);
                        $nama_bulan = date("F", mktime(0,0,0,$b,1));
                        $selected = (isset($_GET['filter_bulan']) && $_GET['filter_bulan']==$bulan) ? "selected" : "";
                        echo "<option value='$bulan' $selected>$nama_bulan</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <label>Tahun</label>
                <input type="number" name="filter_tahun" class="form-control" placeholder="YYYY" value="<?php echo isset($_GET['filter_tahun']) ? $_GET['filter_tahun'] : ''; ?>">
            </div>
            <div class="col-md-3 align-self-end">
                <button type="submit" class="btn btn-success">🔎 Cari</button>
                <a href="index.php" class="btn btn-secondary">♻️ Reset</a>
            </div>
        </form>

        <!-- ================== TABEL DATA ================== -->
        <hr>
        <h5>📋 Data Surat Keluar</h5>
        <table class="table table-bordered table-striped mt-3 text-center">
            <thead class="table-primary">
                <tr>
                    <th>KD Surat</th>
                    <th>No Urut</th>
                    <th>Alamat Penerima</th>
                    <th>Tanggal Surat</th>
                    <th>Perihal</th>
                    <th>No Surat</th>
                </tr>
            </thead>
            <tbody>
            <?php
            while ($d = mysqli_fetch_array($data)) {
                $tgl = date("d-m-Y", strtotime($d['TANGGAL_SURAT']));
                echo "
                <tr onclick=\"isiForm('$d[KD_SURAT]','$d[NO_URUT]','$tgl','$d[NO_SURAT]','$d[ALAMAT_PENERIMA]','$d[PERIHAL]')\">
                    <td>$d[KD_SURAT]</td>
                    <td>$d[NO_URUT]</td>
                    <td>$d[ALAMAT_PENERIMA]</td>
                    <td>$tgl</td>
                    <td>$d[PERIHAL]</td>
                    <td>$d[NO_SURAT]</td>
                </tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
