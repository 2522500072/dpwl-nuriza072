
<?php
class Bayar_M extends Model
{
    public function daftarPembayaran($email)
    {
        $stmt = $this->db->prepare("SELECT *
            FROM bayar, sewa, penyewa
            WHERE bayar.kode_sewa = sewa.kode_sewa
            AND sewa.user_plg = penyewa.user_plg
            AND sewa.user_plg = ?
            ORDER BY bayar.kode_bayar DESC");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $hasil = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $hasil;
    }

    public function buat_kode_bayar()
    {
        $sql = "SELECT MAX(CAST(SUBSTRING(kode_bayar, 3) AS UNSIGNED)) AS nomor
                FROM bayar";

        $hasil = $this->db->query($sql);
        $data = $hasil->fetch_assoc();

        $nomor = ($data['nomor'] ?? 0) + 1;

        return 'BY' . str_pad($nomor, 5, '0', STR_PAD_LEFT);
    }

    public function databyr($email)
    {
        $stmt = $this->db->prepare("SELECT *
            FROM sewa, pilih, penyewa, mobil
            WHERE sewa.kode_sewa = pilih.kode_sewa
            AND sewa.user_plg = penyewa.user_plg
            AND pilih.no_plat = mobil.no_plat
            AND sewa.user_plg = ?
            ORDER BY sewa.kode_sewa DESC");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $hasil = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $hasil;
    }
public function simpanPembayaran($data)
    {
        $stmt = $this->db->prepare("INSERT INTO bayar
        (kode_bayar, tgl_wkt_byr, ft_byr, mtode_byr,
         jns_byr, nominal, sttus_byr, tgl_wkt_ver, kode_sewa)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "sssssdsss",
            $data['kode_bayar'],
            $data['tgl_wkt_byr'],
            $data['ft_byr'],
            $data['mtode_byr'],
            $data['jns_byr'],
            $data['nominal'],
            $data['sttus_byr'],
            $data['tgl_wkt_ver'],
            $data['kode_sewa']
        );

        $hasil = $stmt->execute();

        if (!$hasil) {
            die("Gagal menyimpan pembayaran: " . $stmt->error);
        }

        $stmt->close();

        // Update tabel sewa
        $stmt1 = $this->db->prepare(
            "UPDATE sewa SET status_sewa = ? WHERE kode_sewa = ?"
        );

        $stmt1->bind_param(
            "ss",
            $data['jns_byr'],
            $data['kode_sewa']
        );

        $stmt1->execute();
        $stmt1->close();

        return $hasil;
    }

public function ver_bayar($kode_bayar)
{
    $sql = "UPDATE bayar
            SET sttus_byr = 'Lunas',
                tgl_wkt_ver = NOW()
            WHERE kode_bayar = ?";

    $stmt = $this->db->prepare($sql);

    if (!$stmt) {
        die("Error Prepare: " . $this->db->error);
    }

    $stmt->bind_param("s", $kode_bayar);
    $hasil = $stmt->execute();

    if (!$hasil) {
        die("Error Execute: " . $stmt->error);
    }

    $stmt->close();
    return $hasil;
}
}