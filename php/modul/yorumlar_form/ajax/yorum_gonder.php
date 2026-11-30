<?php if (! defined('otoban')) return;
$_SESSION['yorum_gonderildi'] = $_SESSION['yorum_gonderildi'] ?? 0;
if ($_SESSION['yorum_gonderildi'] > 80) {
	echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
	return;
}

if (isset($u_no__) && n0_($u_no__)) {
	$tablo_ = isset($_POST['t']) ? z($_POST['t']) : '';
	$tn_ham = isset($_POST['tn']) ? z($_POST['tn']) : '';
	$tablo_no_ = (strlen($tn_ham) > 64) ? (int) substr(substr($tn_ham, 0, -32), 32) : 0;
	if (!preg_match('/^[a-zA-Z0-9_]+$/', $tablo_) || $tablo_no_ <= 0) {
		echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
		return;
	}

	$yorum_ham = isset($_POST['yorum']) ? trim(strip_tags((string) $_POST['yorum'])) : '';
	$db_yorum  = trim((string) preg_replace('#(?:https?://|www\.)\S+#i', '', $yorum_ham));
	$ip_       = getIP();
	$tarih     = date("Y-m-d H:i:s");
	$yorum_yayin = 1;

	if (mb_strlen($db_yorum, 'UTF-8') < 6) {
		echo '<h5 class="y0">' . yc("Daha uzun yorum yazmalısınız") . '</h5>';
		return;
	}

	$sql = "SELECT no, fotograf, adi, email FROM {$do_}uyeler WHERE no = :uye_no";
	$stmt = $pdo->prepare($sql);
	$stmt->bindValue(':uye_no', (int) $u_no__, PDO::PARAM_INT);
	$stmt->execute();
	$uye_b = $stmt->fetch(PDO::FETCH_OBJ);

	$adisoyadi   = ($uye_b && !empty($uye_b->adi)) ? (string) $uye_b->adi : (set_dolu('adisoyadi', 'p') ? z($_POST['adisoyadi']) : '');
	$emailadresi = ($uye_b && !empty($uye_b->email)) ? (string) $uye_b->email : (set_dolu('emailadresi', 'p') ? z($_POST['emailadresi']) : '');
	$fotoHam     = $uye_b ? ltrim((string) ($uye_b->fotograf ?? ''), '/') : '';
	$uye_foto    = ($fotoHam !== '' && is_file(ROOT . '/' . $fotoHam)) ? $uye_b->fotograf : IMG . '/fg1.jpg';
	$mesaj       = nl2br(hs($db_yorum));

	$sql_insert = "INSERT INTO {$do_}yorumlar
		(uye_no, tablo, tablo_no, adi_soyadi, email_adresi, mesaj, ip, tarih, yayin)
		VALUES (:uye_no, :tablo, :tablo_no, :adi_soyadi, :email, :mesaj, :ip, :tarih, :yayin)";
	$stmt_insert = $pdo->prepare($sql_insert);
	$stmt_insert->bindValue(':uye_no', (int) $u_no__, PDO::PARAM_INT);
	$stmt_insert->bindParam(':tablo', $tablo_, PDO::PARAM_STR);
	$stmt_insert->bindParam(':tablo_no', $tablo_no_, PDO::PARAM_INT);
	$stmt_insert->bindParam(':adi_soyadi', $adisoyadi, PDO::PARAM_STR);
	$stmt_insert->bindParam(':email', $emailadresi, PDO::PARAM_STR);
	$stmt_insert->bindParam(':mesaj', $db_yorum, PDO::PARAM_STR);
	$stmt_insert->bindParam(':ip', $ip_, PDO::PARAM_STR);
	$stmt_insert->bindParam(':tarih', $tarih, PDO::PARAM_STR);
	$stmt_insert->bindParam(':yayin', $yorum_yayin, PDO::PARAM_INT);
	$kaydet = $stmt_insert->execute();

	if ($kaydet === true) {
		$_SESSION['yorum_gonderildi']++;
	} else {
		echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
		return;
	}

	$modul_sablon_yaz = new sablon_yaz;
	$modul_sablon_yaz->dosya_icerik(__DIR__ . '/../sablon/yorum_gonder.html');
	$modul_sablon_yaz->vars = [
		'__degisken' => [
			'uye_adi' => hs($adisoyadi),
			'uye_foto' => $uye_foto,
			'tarih' => tarih_dt($tarih),
			'yorum' => $mesaj
		],
		'__if' => [
			'yorum_yazildi' => (int) $kaydet
		]
	];
	echo $modul_sablon_yaz->render();
} else {
	echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
}
?>