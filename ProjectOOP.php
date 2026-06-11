<?php

class User {
    public $nama;
    public $noHP;
    public const STATUS = "Member";

    public function __construct($nama, $noHP)
    {
        $this->nama = $nama;
        $this->noHP = $noHP;

    }

    public function getNama(){
        return ucwords($this->nama);

    }

    public function getnoHP(){
        return $this->noHP;

    }
    public function getStatus(){
        return self::STATUS;
    }
}

class Pelanggan extends User {
    public $poin;

    #[Override]
    public function __construct($nama, $noHP, $poin = 0)
    {
        return parent::__construct($nama, $noHP);
        $this->poin = $poin;
    }

    public function tambahPoin($totalBayar){
        return floor($totalBayar / 10000);
    }
}

class Layanan {
    public $jenis;
    public $tarif;

    public function __construct($jenis)
    {
        $this->jenis = $jenis;
        if ($this->jenis == "GoRide Reguler"){
            $this->tarif = 2500;
        } elseif ($this->jenis == "GoRide Prioritas"){
            $this->tarif = 3000;
        } elseif ($this->jenis == "GoCar"){
            $this->tarif = 4500;
        } elseif ($this->jenis == "GoCar XL"){
            $this->tarif = 6000;
        }elseif ($this->jenis == "GoFood"){
            $this->tarif = 2000;
        }else {
            $this->tarif = 0;
        }
    }

    public function getTarif(){
        return $this->tarif;
    }

    public function getJenisLayanan(){
        return $this->jenis;
    }
}

class Voucher {
    public $kodeVoucher;
    public $diskonPersen = 0;

    public function __construct($kodeVoucher)
    {
        $this->kodeVoucher = $kodeVoucher;
        $this->hitungDiskon();
    }

    public function hitungDiskon(){

        if($this->kodeVoucher == "HEMAT10"){
            $this->diskonPersen = 10;
        }elseif ($this->kodeVoucher == "HEMAT20"){
            $this->diskonPersen = 20;
        }elseif($this->kodeVoucher == "HEMAT30"){
            $this->diskonPersen = 30;
        }
    }
}

abstract class Pembayaran {
    abstract public function getMetode();
    abstract public function getAdmin();
}

class EWallet extends Pembayaran{
    public function getMetode(){
        return "E-Wallet";
    }

    public function getAdmin(){
        return 1000;
    }
}

class TransferBank extends Pembayaran{
    public function getMetode(){
        return "Transfer Bank";
    }

    public function getAdmin(){
        return 2500;
    }
}

class Cash extends Pembayaran{
    public function getMetode(){
        return "Cash";
    }

    public function getAdmin(){
        return 0;
    }
}

class Transaksi{
    public $pelanggan;
    public $layanan;
    public $pembayaran;
    public $voucher;
    public $jarakTempuh;

    public function __construct($pelanggan, $layanan, $bayar, $voucher, $jarak)
    {
        $this->pelanggan = $pelanggan;
        $this->layanan = $layanan;
        $this->pembayaran = $bayar;
        $this->voucher = $voucher;
        $this->jarakTempuh = $jarak;
    }

    public function hitungSubtotal(){
        return $this->jarakTempuh * $this->layanan->getTarif();
    }

    public function hitungDiskonMember(){
        $subtotal = $this->hitungSubtotal();
        if ($subtotal > 50000){
            return $subtotal * 0.05;
        } else {
            return 0;
        }
    }

    public function hitungDiskonVoucher(){
        return $this->hitungSubtotal()* ($this->voucher->diskonPersen / 100);
    }

    public function hitungBiayaAdmin(){
        return $this->pembayaran->getAdmin();
    }

    public function hitungTotal(){
        return $this->hitungSubtotal() - $this->hitungDiskonMember() - $this->hitungDiskonVoucher() + $this->hitungBiayaAdmin();
    }
}

$hasil = null;
$err = "";
if (isset($_POST['order'])){
    if (empty($_POST['nama'])) $err = "Nama wajib diisi";
    elseif (strlen($_POST['noHP'])<10) $err = "no HP minimal 10 digit";
    else if ($_POST['jarak'] <= 0) $err = "Jarak harus > 0";
    else {
        $pelanggan = new Pelanggan ($_POST['nama'], $_POST['noHP']);
        $layanan = new Layanan($_POST['layanan']);
        $voucher = new Voucher ($_POST['voucher']);

        if ($_POST['metode'] == "ewallet") $bayar = new EWallet();
        elseif ($_POST['metode'] == "bank") $bayar = new TransferBank();
        else $bayar = new Cash();

        $transaksi = new Transaksi ($pelanggan, $layanan, $bayar, $voucher, $_POST['jarak']);
        $hasil = $transaksi;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <style>
        body {
        font-family: sans-serif;
    }

    input, select, button {
        width: 100%;
        padding: 10px;
        margin: 8px 0 15px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    </style>
    <title>penjol</title>
</head>
<body>
    <h3>Pemesanan ojek</h3>
    <?php if ($err): ?><?=  $err?></p><?php endif; ?>

        <form method="POST">
            <label>Nama Pelanggan:</label>
            <input type="text" name="nama">

            <label>Nomor HP:</label>
            <input type = "number" name="noHP">

            <label> Layanan: </label>
            <select name = "layanan">
                <option>Goride Reguler</option>
                <option>Goride Prioritas</option>
                <option>Go Car</option>
                <option>Go Car XL</option>
                <option>GoFood</option> 
            </select>

            <label> Jarak (KM):</label>
            <input type="number" name = "jarak">

            <label>Voucher:</label>
            <input type = "text" name="voucher" placeholder="HEMAT10 / 20/ 30">

            <label> Pembayaran:</label>
            <select> name = "metode">
                <option value="cash">Cash</option>
                <option value="ewallet">E-Wallet</option>
                <option value="bank">Transfer Bank</option>
            </select>

            <button type="submit" name="order">PROSES</button>
        </form>

        <?php if ($hasil):
        $total = $hasil->hitungTotal();
        ?>

        TRANSAKSI <br><br>
        Nama  : <?=  $hasil->pelanggan->getNama()?><br>
        no Hp :  <?=  $hasil->pelanggan->getnoHP()?><br>
        Status :  <?=  $hasil->pelanggan->getStatus()?><br>
        Layanan :  <?=  $hasil->layanan->getJenisLayanan()?><br>
        Jarak :  <?=  $hasil->jarakTempuh?> KM <br>
        Metode :  <?=  $hasil->pembayaran->getMetode()?><br><br>
        Subtotal : Rp  <?=  number_format( $hasil->hitungSubtotal())?><br>
        Member : -Rp <?=  number_format( $hasil->hitungDiskonMember())?><br>
        Voucher : Rp <?=  number_format( $hasil->hitungBiayaAdmin())?><br><br>
        TOTAL : Rp <?=  number_format( $total)?><br>
        Poin Baru : +<?= $hasil->pelanggan->tambahPoin($total)?> poin <?php endif;?>



</body>
</html>