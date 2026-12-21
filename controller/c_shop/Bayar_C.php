<?php

class Bayar_C extends Controller
{
    public function daftarPembayaran()
    {
        $email = $this->session->userdata('EmailPlg');
        if (!$email) {
            echo "<script>
            alert('Silakan login terlebih dahulu!');
            window.history.back();
        </script>";
            exit;
        }
        $cekdata = $this->load->model('m_shop/Sewa_M');
        $sewa = $this->load->model('m_shop/Bayar_M');
        $dt['dtsewa'] = $sewa->daftarPembayaran($email);
        $dt['dtkeranjang'] = $cekdata->DataKeranjang($this->session->userdata('EmailPlg'));
        $this->load->view('layoutshop/headershop', $dt);
        $this->load->view('layoutshop/menushop');
        $this->load->view('v_master_shop/daftarbayar_view', $dt);
        $this->load->view('layoutshop/footershop');
    }

    public function pembayaran()
{
    // Cek login pelanggan
    $email = $this->session->userdata('EmailPlg');

    if (!$email) {
        echo "<script>
            alert('Silakan login terlebih dahulu!');
            window.history.back();
        </script>";
        exit;
    }

    $cekdata = $this->load->model('m_shop/Sewa_M');
    $sewa = $this->load->model('m_shop/Bayar_M');

    $dt['kdbyr'] = $sewa->buat_kode_bayar();
    $dt['dtbayar'] = $sewa->databyr($email);

    if (empty($dt['dtbayar'])) {
    echo "<script>
        alert('Data sewa tidak ditemukan!');
        window.history.back();
    </script>";
    exit;
}

    $total = 0;

    foreach ($dt['dtbayar'] as $row) {
        $total = $total + ($row['hrg_sewa'] * $row['n_hari']);
    }

    $dt['total_sewa'] = $total;
    $dt['dp'] = $total * (30 / 100);
    $dt['sisa'] = $total - $dt['dp'];

    $dt['dtkeranjang'] = $cekdata->DataKeranjang(
        $this->session->userdata('EmailPlg')
    );

    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop');
    $this->load->view('v_master_shop/bayar_view', $dt);
    $this->load->view('layoutshop/footershop');
}
public function simpanPembayaran()
{
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        echo "Akses tidak valid.";
        exit;
    }

    $kode_bayar = $_POST['kode_bayar'];
    $kode_sewa  = $_POST['kode_sewa'];
    $nominal    = $_POST['nominal'];
    $mtode_byr  = $_POST['mtode_byr'];

    if (!isset($_FILES['ft_byr']) || $_FILES['ft_byr']['error'] != 0) {
        echo "<script>
            alert('Bukti pembayaran gagal diupload!');
            window.history.back();
        </script>";
        exit;
    }

    $file = $_FILES['ft_byr'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png']) || $file['size'] > 2 * 1024 * 1024) {
        echo "<script>
            alert('Format harus JPG, JPEG, PNG dan maksimal 2 MB!');
            window.history.back();
        </script>";
        exit;
    }

    $folder = 'img/';

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $nama_file = $kode_bayar . '.' . $ekstensi;
    $tujuan = $folder . $nama_file;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        echo "<script>
            alert('Gagal menyimpan file bukti pembayaran!');
            window.history.back();
        </script>";
        exit;
    }

    $sewa = $this->load->model('m_shop/Bayar_M');

    $hasil = $sewa->simpanPembayaran(
        $kode_bayar,
        $kode_sewa,
        $nama_file,
        $mtode_byr,
        $nominal
    );

    if ($hasil) {
        echo "<script>
            alert('Bukti pembayaran berhasil dikirim!');
            window.location.href = '" . base_url('Bayar_C/daftarPembayaran') . "';
        </script>";
    } else {
        if (file_exists($tujuan)) {
            unlink($tujuan);
        }

        echo "<script>
            alert('Data pembayaran gagal disimpan!');
            window.history.back();
        </script>";
    }
}
public function simpanPembayaran()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            echo "Akses tidak valid.";
            exit;
        }

        $kode_bayar = $_POST['kode_bayar'];
        $kode_sewa  = $_POST['kode_sewa'];
        $nominal    = $_POST['nominal'];
        $mtode_byr  = $_POST['mtode_byr'];

        if (!isset($_FILES['ft_byr']) || $_FILES['ft_byr']['error'] != 0) {
            echo "<script>
            alert('Bukti pembayaran gagal diupload!');
            window.history.back();
            </script>";
            exit;
        }

        $file = $_FILES['ft_byr'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ekstensi, ['jpg', 'jpeg', 'png']) || $file['size'] > 2 * 1024 * 1024) {
            echo "<script>
            alert('Format harus JPG, JPEG, PNG dan maksimal 2 MB!');
            window.history.back();
            </script>";
            exit;
        }

        $folder = 'img/';

        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $nama_file = $kode_bayar . '.' . $ekstensi;
        $tujuan = $folder . $nama_file;

        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            echo "<script>
            alert('Gagal menyimpan file bukti pembayaran!');
            window.history.back();
            </script>";
            exit;
        }

        $sewa = $this->load->model('m_shop/Bayar_M');

        // Data pembayaran DP
        $data = [
            'kode_bayar'  => $kode_bayar,
            'tgl_wkt_byr' => date('Y-m-d H:i:s'),
            'ft_byr'      => $nama_file,
            'mtode_byr'   => $mtode_byr,
            'jns_byr'     => 'DP',
            'nominal'     => $nominal,
            'sttus_byr'   => 'Menunggu Verifikasi',
            'tgl_wkt_ver' => null,
            'kode_sewa'   => $kode_sewa
        ];

        $hasil = $sewa->simpanPembayaran($data);

        if ($hasil) {
            echo "<script>
            alert('Bukti pembayaran berhasil dikirim!');
            window.location.href = '" . base_url('Bayar_C/daftarPembayaran') . "';
            </script>";
        } else {
            if (file_exists($tujuan)) {
                unlink($tujuan);
            }

            echo "<script>
            alert('Data pembayaran gagal disimpan!');
            window.history.back();
            </script>";
        }
    }

public function pelunasan()
{
    // Cek login pelanggan
    $email = $this->session->userdata('EmailPlg');
    if (!$email) {
        echo "<script>
        alert('Silakan login terlebih dahulu!');
        window.history.back();
    </script>";
        exit;
    }
    $cekdata = $this->load->model('m_shop/sewa_M');
    $sewa = $this->load->model('m_shop/Bayar_M');
    $dt['kdbyr'] = $sewa->buat_kode_bayar();
    $dt['dtbayar'] = $sewa->databyr($this->session->userdata('EmailPlg'));
    $total = 0;
    foreach ($dt['dtbayar'] as $row) {
        $total = $total + ($row['hrg_sewa'] * $row['n_hari']);
    }
    $dt['total_sewa'] = $total;
    $dt['dp'] = $total * (30 / 100);
    $dt['sisa'] = $total - $dt['dp'];
    $dt['dtkeranjang'] = $cekdata->DataKeranjang($this->session->userdata('EmailPlg'));
    $this->load->view('layoutshop/headershop', $dt);
    $this->load->view('layoutshop/menushop');
    $this->load->view('v_master_shop/bayarlunas_view', $dt);
    $this->load->view('layoutshop/footershop');
}
public function simpanlunas($kode_sewa)
    {
        $user = $this->session->userdata('EmailPlg');
        if (!$user) {
            echo "<script>alert('Silakan login terlebih dahulu'); 
        window.location.href='" . base_url('Login_C') . "';</script>";
            return;
        }
        $sewa = $this->load->model('m_shop/Bayar_M');
        $file = $_FILES['ft_byr'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
            echo "<script>alert('File harus JPG, JPEG, atau PNG'); 
        window.history.back();</script>";
            return;
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            echo "<script>alert('Ukuran file maksimal 2 MB'); 
        window.history.back();</script>";
            return;
        }
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png'])) {
            echo "<script>alert('File yang diunggah bukan gambar yang valid'); 
        window.history.back();</script>";
            return;
        }
        $nama_file = 'BYR_' . uniqid() . '.' . $ext;
        $folder = 'upload/pembayaran/';



        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $folder . $nama_file)) {
            echo "<script>alert('Gagal mengunggah bukti pembayaran'); 
        window.history.back();</script>";
            return;
        }
        $sisa = str_replace(['Rp', ' ', '.'], '', $_POST['nominal']);
        $data = [
            'kode_bayar'  => $sewa->buat_kode_bayar(),
            'tgl_wkt_byr' => date('Y-m-d H:i:s'),
            'ft_byr'      => $nama_file,
            'mtode_byr'   => 'Transfer Bank',
            'jns_byr'     => 'Pelunasan',
            'nominal'     => $sisa,
            'sttus_byr'   => 'Menunggu Verifikasi',
            'tgl_wkt_ver' => null,
            'kode_sewa'   => $kode_sewa
        ];
        if ($sewa->simpanPembayaran($data)) {
            echo "<script>alert('Bukti pembayaran berhasil dikirim'); window.location.href='" . base_url('Bayar_C/daftarPembayaran') . "';</script>";
        } else {
            unlink($folder . $nama_file);
            echo "<script>alert('Gagal menyimpan pembayaran');window.history.back();</script>";
        }
    }
public function verifikasi_bayar($kode_bayar)
{
    $sewa = $this->load->model('m_shop/Bayar_M');
    $hasil = $sewa->ver_bayar($kode_bayar);
    if ($hasil) {
        echo "<script>
        alert('Status transaksi berhasil diperbarui!');
        window.location.href = '" . base_url('Sewa_C/data_bayar') . "';
    </script>";
    } else {
        echo "<script>
        alert('Gagal memperbarui status transaksi!');
        window.location.href = '" . base_url('Sewa_C/data_bayar') . "';
    </script>";
    }
    exit;
}


}