<?php if (! defined('otoban')) exit('!vad');

$yorumlar_liste = [];
$sql = "SELECT no, uye_no, tablo, tablo_no, yorum_no, adi_soyadi, email_adresi, mesaj, tarih, ip
        FROM {$do_}yorumlar
        WHERE yayin = 1 AND tablo = '' AND tablo_no = 0
        ORDER BY tarih DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$yorumlar = $stmt->fetchAll(PDO::FETCH_OBJ);

if ($yorumlar && count($yorumlar) > 0) {
	$sql_uye = "SELECT no, fotograf, adi FROM {$do_}uyeler WHERE no = :uye_no";
	$stmt_uye = $pdo->prepare($sql_uye);

	foreach ($yorumlar as $y_) {
		$stmt_uye->execute([':uye_no' => (int) ($y_->uye_no ?? 0)]);
		$uye_b = $stmt_uye->fetch(PDO::FETCH_OBJ);
		$fotoHam = $uye_b ? ltrim((string) ($uye_b->fotograf ?? ''), '/') : '';
		$uye_foto = ($fotoHam !== '' && is_file(ROOT . '/' . $fotoHam)) ? $uye_b->fotograf : IMG . '/fg1.jpg';

		$y_->adi = hs(($uye_b && !empty($uye_b->adi)) ? $uye_b->adi : ($y_->adi_soyadi ?? ''));
		$y_->tarih = tarih_dt($y_->tarih);
		$y_->uye_foto = $uye_foto;
		$y_->mesaj = nl2br(hs(preg_replace('#<br\s*/?>#i', "\n", (string) ($y_->mesaj ?? ''))));

		$yorumlar_liste[] = $y_;
	}
}

$yorum_uye_no = (int) ($u_no__ ?? 0);
$yorum_uye_b__ = null;
if ($yorum_uye_no > 0) {
	$sql_current_user = "SELECT adi, email, fotograf FROM {$do_}uyeler WHERE no = :uye_no";
	$stmt_current_user = $pdo->prepare($sql_current_user);
	$stmt_current_user->bindValue(':uye_no', $yorum_uye_no, PDO::PARAM_INT);
	$stmt_current_user->execute();
	$yorum_uye_b__ = $stmt_current_user->fetch(PDO::FETCH_OBJ);
}

$yeni_yorum_uye_adi = ($yorum_uye_b__) ? (string) ($yorum_uye_b__->adi ?? '') : '';
$yeni_yorum_uye_email_adresi = ($yorum_uye_b__) ? (string) ($yorum_uye_b__->email ?? '') : '';
$yeni_foto_ham = ($yorum_uye_b__) ? ltrim((string) ($yorum_uye_b__->fotograf ?? ''), '/') : '';
$yeni_yorum_uye_foto_var = ($yeni_foto_ham !== '' && is_file(ROOT . '/' . $yeni_foto_ham));
$yeni_yorum_uye_foto = $yeni_yorum_uye_foto_var ? $yorum_uye_b__->fotograf : IMG . '/fg1.jpg';

$modul_sablon_yaz = new sablon_yaz;
$modul_sablon_yaz->dosya_icerik(__DIR__ . '/sablon/yorumlar_genel.html');
$modul_sablon_yaz->vars = [
	'__degisken' => [
		'yorumun' => $yorum_uye_no,
		'uye_adi' => hs($yeni_yorum_uye_adi),
		'uye_email' => hs($yeni_yorum_uye_email_adresi),
		'uye_foto' => $yeni_yorum_uye_foto,
	],
	'__foreach' => [
		'yorumlar_liste' => $yorumlar_liste
	],
	'__if' => [
		'uye_giris' => (int) ($yorum_uye_no > 0),
		'foto_var' => (int) $yeni_yorum_uye_foto_var,
		'yorum_var' => (int) !empty($yorumlar_liste)
	]
];
echo $modul_sablon_yaz->render();

?>