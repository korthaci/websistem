<?php if (! defined('otoban')) return;
$_SESSION['yorum_gonderildi'] = $_SESSION['yorum_gonderildi'] ?? 0;
if ($_SESSION['yorum_gonderildi'] > 80) {
	echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
	return;
}

if (isset($u_no__) && n0_($u_no__)) {
	$yorum_ham = isset($_POST['yorum']) ? trim(strip_tags((string) $_POST['yorum'])) : '';
	$db_yorum  = trim((string) preg_replace('#(?:https?://|www\.)\S+#i', '', $yorum_ham));
	$ip_       = getIP();
	$tarih     = date("Y-m-d H:i:s");
	$yorum_yayin = 0;

	if (mb_strlen($db_yorum, 'UTF-8') < 6) {
		echo '<h5 class="y0 __0">' . yc("Daha uzun yorum yazmalısınız") . '</h5>';
		return;
	}

	$sql = "SELECT no, fotograf, adi, email FROM {$do_}uyeler WHERE no = :uye_no";
	$stmt = $pdo->prepare($sql);
	$stmt->bindValue(':uye_no', (int) $u_no__, PDO::PARAM_INT);
	$stmt->execute();
	$uye_b = $stmt->fetch(PDO::FETCH_OBJ);

	$adisoyadi   = ($uye_b && !empty($uye_b->adi)) ? (string) $uye_b->adi : (set_dolu('adisoyadi', 'p') ? z($_POST['adisoyadi']) : '');
	$emailadresi = ($uye_b && !empty($uye_b->email)) ? (string) $uye_b->email : (set_dolu('emailadresi', 'p') ? z($_POST['emailadresi']) : '');

	$sql_insert = "INSERT INTO {$do_}yorumlar
		(uye_no, tablo, tablo_no, adi_soyadi, email_adresi, mesaj, ip, tarih, yayin)
		VALUES (:uye_no, '', 0, :adi_soyadi, :email, :mesaj, :ip, :tarih, :yayin)";
	$stmt_insert = $pdo->prepare($sql_insert);
	$stmt_insert->bindValue(':uye_no', (int) $u_no__, PDO::PARAM_INT);
	$stmt_insert->bindParam(':adi_soyadi', $adisoyadi, PDO::PARAM_STR);
	$stmt_insert->bindParam(':email', $emailadresi, PDO::PARAM_STR);
	$stmt_insert->bindParam(':mesaj', $db_yorum, PDO::PARAM_STR);
	$stmt_insert->bindParam(':ip', $ip_, PDO::PARAM_STR);
	$stmt_insert->bindParam(':tarih', $tarih, PDO::PARAM_STR);
	$stmt_insert->bindParam(':yayin', $yorum_yayin, PDO::PARAM_INT);
	$kaydet = $stmt_insert->execute();

	if ($kaydet === true) {
		$_SESSION['yorum_gonderildi']++;
		echo '<h5 class="y0 y_basarili" data-basarili="1">' . yc("Yorum gönderildi") . '</h5>';
	} else {
		echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
	}
} else {
	echo '<h5 class="y0">' . yc("Yorum gönderilemedi") . '</h5>';
}
?>