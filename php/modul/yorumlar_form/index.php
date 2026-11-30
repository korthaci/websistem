<?php if (! defined('otoban')) exit('!vad');
/* modül tablo adı dışında tüm parametreleri içeriyor. daha esnek bir yapıda olması için tablo adı içermiyor. kullanıldığı yerde tablo adı data-yorumt parametresine aktarılmalı. <div data-yorumt="urunler" data-yorumtn="n"><form>...</form></div>
*/
/* yorum altı yorumları yap */
if (isset($u_no__) && (int) $u_no__ > 0) {

	$sql = "SELECT adi, email, fotograf FROM {$do_}uyeler WHERE no = :uye_no";
	$stmt = $pdo->prepare($sql);
	$stmt->bindValue(':uye_no', (int) $u_no__, PDO::PARAM_INT);
	$stmt->execute();
	$yorum_uye_b__ = $stmt->fetch(PDO::FETCH_OBJ);
	if ($yorum_uye_b__) {

		$fotoHam = ltrim((string) ($yorum_uye_b__->fotograf ?? ''), '/');
		$uye_foto = ($fotoHam !== '' && is_file(ROOT . '/' . $fotoHam)) ? $yorum_uye_b__->fotograf : IMG . '/fg1.jpg';

		$modul_sablon_yaz = new sablon_yaz;
		$modul_sablon_yaz->dosya_icerik(__DIR__ . '/sablon/yorumlar_form.html');
		$modul_sablon_yaz->vars = [
			'__degisken' => [
				'yorumun' => (int) $u_no__,
				'uye_adi' => hs($yorum_uye_b__->adi ?? ''),
				'uye_email' => hs($yorum_uye_b__->email ?? ''),
				'uye_foto' => $uye_foto,
			]
		];
		echo $modul_sablon_yaz->render();
	
	}
}
?>